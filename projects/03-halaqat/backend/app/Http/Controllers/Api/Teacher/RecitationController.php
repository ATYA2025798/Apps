<?php

namespace App\Http\Controllers\Api\Teacher;

use App\Actions\Recitations\RecordRecitation;
use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\RecitationRequest;
use App\Http\Resources\RecitationResource;
use App\Models\Recitation;
use App\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class RecitationController extends Controller
{
    /** Recitations of the teacher's students (paginated, `updated_since`, optional `student_id`). */
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate(['updated_since' => ['nullable', 'date'], 'student_id' => ['nullable', 'integer'], 'per_page' => ['nullable', 'integer', 'between:1,200']]);
        $q = Recitation::query()->with(['fromSurah', 'toSurah', 'teacher'])
            ->whereIn('student_id', Student::query()->visibleTo($request->user())->select('id'))
            ->when($request->filled('student_id'), fn ($q) => $q->where('student_id', $request->integer('student_id')))
            ->when($request->filled('updated_since'), fn ($q) => $q->where('updated_at', '>', $request->date('updated_since')))
            ->orderByDesc('recited_on')->orderByDesc('id');

        return RecitationResource::collection($q->paginate($request->integer('per_page', 50)));
    }

    /** Record one recitation. Idempotent by client_uuid: 201 when created, 200 with the stored record on repeat. */
    public function store(RecitationRequest $request, RecordRecitation $action): JsonResponse
    {
        $data = $request->validated();
        $student = Student::query()->with('circle')->find($data['student_id']);
        if (! $student || ! $request->user()->can('teach', $student)) {
            return response()->json(['message' => __('halaqat.errors.not_your_student'), 'errors' => ['student_id' => [__('halaqat.errors.not_your_student')]]], 403);
        }
        $r = $action->handle($data, $request->user());

        return (new RecitationResource($r['recitation']->load(['fromSurah', 'toSurah', 'teacher'])))
            ->response()->setStatusCode($r['created'] ? 201 : 200);
    }

    /** Batch sync from the offline outbox. Per item: {client_uuid, status: created|duplicate|error, id, error}. */
    public function batch(Request $request, RecordRecitation $action): JsonResponse
    {
        $request->validate(['items' => ['required', 'array', 'min:1', 'max:100']] + RecitationRequest::itemRules('items.*.'));
        $results = [];
        foreach ($request->input('items') as $item) {
            $student = Student::query()->with('circle')->find($item['student_id']);
            if (! $student || ! $request->user()->can('teach', $student)) {
                $results[] = ['client_uuid' => $item['client_uuid'], 'status' => 'error', 'id' => null, 'error' => __('halaqat.errors.not_your_student')];

                continue;
            }
            try {
                $r = $action->handle($item, $request->user());
                $results[] = ['client_uuid' => $item['client_uuid'], 'status' => $r['created'] ? 'created' : 'duplicate', 'id' => $r['recitation']->id, 'error' => null,
                    'pages' => ['from' => $r['recitation']->from_page, 'to' => $r['recitation']->to_page, 'count' => $r['recitation']->pages_count]];
            } catch (BusinessRuleException $e) {
                $results[] = ['client_uuid' => $item['client_uuid'], 'status' => 'error', 'id' => null, 'error' => $e->getMessage()];
            }
        }

        return response()->json(['results' => $results]);
    }
}
