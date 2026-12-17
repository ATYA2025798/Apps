<?php

namespace App\Http\Controllers\Api\Field;

use App\Actions\Field\ReceivePhotoChunk;
use App\Actions\Field\SubmitAssessment;
use App\Enums\AssessmentStatus;
use App\Enums\DamageElement;
use App\Enums\DamageLevel;
use App\Enums\Vulnerability;
use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Resources\AssessmentResource;
use App\Http\Resources\DuplicateFlagResource;
use App\Models\Assessment;
use App\Models\AssessmentPhoto;
use App\Support\Phone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class AssessmentController extends Controller
{
    /**
     * Push assessments from the offline outbox. Each item is validated and processed on its own and gets a result:
     * `created` · `updated` (a returned assessment re-sent with its current version) · `unchanged` (repeat of a
     * client_uuid already received — nothing is duplicated) · `error` (with `errors`). Open duplicate flags of the
     * unit are returned with each result.
     */
    public function batch(Request $request, SubmitAssessment $submit): JsonResponse
    {
        $request->validate(['assessments' => ['required', 'array', 'min:1', 'max:50']]);
        $results = [];
        foreach ($request->input('assessments') as $i => $item) {
            $uuid = is_array($item) ? ($item['client_uuid'] ?? null) : null;
            $v = Validator::make(is_array($item) ? $item : [], self::rules());
            if ($v->fails()) {
                $results[] = ['client_uuid' => $uuid, 'status' => 'error', 'errors' => $v->errors()->toArray()];

                continue;
            }
            try {
                $r = $submit->handle($v->validated(), $request->user());
                $a = $r['assessment']->load(['items', 'photos', 'unit.case']);
                $results[] = [
                    'client_uuid' => $uuid,
                    'status' => $r['status'],
                    'id' => $a->id,
                    'assessment' => new AssessmentResource($a),
                    'file_number' => $a->unit?->case?->file_number,
                    'duplicate_flags' => DuplicateFlagResource::collection($r['flags']),
                ];
            } catch (BusinessRuleException $e) {
                $results[] = ['client_uuid' => $uuid, 'status' => 'error', 'errors' => [$e->field => [$e->getMessage()]]];
            }
        }

        return response()->json(['results' => $results]);
    }

    /** @return array<string, mixed> */
    public static function rules(): array
    {
        return [
            'client_uuid' => ['required', 'uuid'],
            'version' => ['nullable', 'integer', 'min:1'],
            'damage_level' => ['required', Rule::enum(DamageLevel::class)],
            'habitable' => ['required', 'boolean'],
            'occupied' => ['required', 'boolean'],
            'damage_items' => ['nullable', 'array', function (string $attr, mixed $value, \Closure $fail) {
                foreach (array_keys((array) $value) as $key) {
                    if (! DamageElement::tryFrom((string) $key)) {
                        $fail(__('validation.in', ['attribute' => $key]));
                    }
                }
            }],
            'damage_items.*' => [Rule::enum(DamageLevel::class)],
            'notes' => ['nullable', 'string', 'max:5000'],
            'gps' => ['nullable', 'array'],
            'gps.lat' => ['required_with:gps', 'numeric', 'between:-90,90'],
            'gps.lng' => ['required_with:gps', 'numeric', 'between:-180,180'],
            'gps.accuracy' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'captured_at' => ['nullable', 'date', 'before_or_equal:'.now()->addMinutes(10)->toIso8601String()],
            'unit' => ['required', 'array'],
            'unit.client_uuid' => ['nullable', 'uuid'],
            'unit.building_id' => ['required_without:unit.building_client_uuid', 'nullable', 'integer'],
            'unit.building_client_uuid' => ['required_without:unit.building_id', 'nullable', 'uuid'],
            'unit.floor' => ['required', 'integer', 'min:-3', 'max:80'],
            'unit.unit_number' => ['required', 'string', 'max:20'],
            'unit.area_m2' => ['required', 'numeric', 'min:0', 'max:5000'],
            'unit.rooms' => ['nullable', 'integer', 'min:0', 'max:50'],
            'unit.owner_name' => ['required', 'string', 'max:255'],
            'unit.owner_national_id' => ['nullable', 'string', 'max:20', 'regex:/^[\d\s-]{5,20}$/'],
            'unit.owner_phone' => ['nullable', 'string', 'regex:'.Phone::ANY_REGEX],
            'unit.household_size' => ['required', 'integer', 'min:1', 'max:60'],
            'unit.vulnerabilities' => ['nullable', 'array'],
            'unit.vulnerabilities.*' => [Rule::enum(Vulnerability::class)],
            'items' => ['nullable', 'array', 'max:100'],
            'items.*.boq_item_id' => ['required_without:items.*.code', 'nullable', 'integer'],
            'items.*.code' => ['required_without:items.*.boq_item_id', 'nullable', 'string', 'max:20'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:100000'],
        ];
    }

    /** My assessments (status refresh for the app; `updated_since` for incremental sync). */
    public function index(Request $request): AnonymousResourceCollection
    {
        $data = $request->validate(['updated_since' => ['nullable', 'date'], 'status' => ['nullable', Rule::enum(AssessmentStatus::class)]]);
        $q = Assessment::query()->visibleTo($request->user())->where('engineer_id', $request->user()->id)->with(['items', 'photos']);
        if (! empty($data['updated_since'])) {
            $q->where('updated_at', '>', Carbon::parse($data['updated_since'])->utc());
        }
        if (! empty($data['status'])) {
            $q->where('status', $data['status']);
        }

        return AssessmentResource::collection($q->orderByDesc('updated_at')->paginate(100));
    }

    /** Assessments a reviewer returned to me, with the reviewer's note and the unit, to correct and re-send. */
    public function returned(Request $request): AnonymousResourceCollection
    {
        return AssessmentResource::collection(
            Assessment::query()->visibleTo($request->user())->where('engineer_id', $request->user()->id)
                ->where('status', AssessmentStatus::Returned->value)->with(['items', 'photos', 'unit'])->orderBy('reviewed_at')->get()
        );
    }

    /**
     * Resumable photo upload — send one chunk at `offset`.
     * 200 `{received_bytes, complete}` when accepted; 409 with the server's `received_bytes` when the offset does not
     * match (continue from there); a completed photo answers 200 `complete: true` without storing anything again.
     */
    public function uploadPhoto(Request $request, string $uuid, ReceivePhotoChunk $receive): JsonResponse
    {
        $assessment = $this->mine($request, $uuid);
        $max = (int) config('imar.photos.max_bytes');
        $data = $request->validate([
            'photo_uuid' => ['required', 'uuid'],
            'size' => ['required', 'integer', 'min:1', 'max:'.$max],
            'sha256' => ['required', 'string', 'regex:/^[a-fA-F0-9]{64}$/'],
            'offset' => ['required', 'integer', 'min:0'],
            'chunk' => ['required', 'file', 'max:'.intdiv((int) config('imar.photos.max_chunk_bytes'), 1024)],
            'mime' => ['nullable', Rule::in(['image/jpeg', 'image/png', 'image/webp'])],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
            'captured_at' => ['nullable', 'date'],
        ]);
        $r = $receive->handle($assessment, $data, (int) $data['offset'], $request->file('chunk'));

        return response()->json(self::photoState($r['photo']), $r['result'] === ReceivePhotoChunk::OFFSET_MISMATCH ? 409 : 200);
    }

    /** Where to resume: how many bytes of this photo the server holds. */
    public function photoStatus(Request $request, string $uuid, string $photoUuid): JsonResponse
    {
        $assessment = $this->mine($request, $uuid);
        $photo = AssessmentPhoto::query()->where('assessment_id', $assessment->id)->where('client_uuid', $photoUuid)->first();

        return response()->json($photo ? self::photoState($photo) : ['photo_uuid' => $photoUuid, 'received_bytes' => 0, 'complete' => false]);
    }

    private function mine(Request $request, string $uuid): Assessment
    {
        $a = Assessment::query()->where('client_uuid', $uuid)->first();
        abort_if(! $a || $a->engineer_id !== $request->user()->id, 404);

        return $a;
    }

    private static function photoState(AssessmentPhoto $p): array
    {
        return ['photo_uuid' => $p->client_uuid, 'received_bytes' => $p->received_bytes, 'size' => $p->size_bytes, 'complete' => $p->isComplete()];
    }
}
