<?php

namespace App\Http\Controllers\Api\Owner;

use App\Actions\Appeals\SubmitAppeal;
use App\Http\Controllers\Controller;
use App\Http\Resources\OwnerCaseResource;
use App\Models\CaseFile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/** Home owner portal (spec §4): sign in with file number + access code, see the file, appeal. */
class OwnerController extends Controller
{
    /** @unauthenticated */
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'file_number' => ['required', 'string', 'max:20'],
            'access_code' => ['required', 'string', 'max:12'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);
        $case = CaseFile::withTrashed()->where('file_number', strtoupper(trim($data['file_number'])))->first();
        if (! $case || ! $case->owner_access_code || ! Hash::check(trim($data['access_code']), $case->owner_access_code)) {
            throw ValidationException::withMessages(['file_number' => [__('imar.errors.owner_invalid')]]);
        }
        if ($case->trashed()) {
            $kept = CaseFile::query()->firstWhere('housing_unit_id', $case->unit?->merged_into_id);
            throw ValidationException::withMessages(['file_number' => [
                $kept ? __('imar.errors.owner_file_merged', ['file' => $kept->file_number]) : __('imar.errors.owner_invalid'),
            ]]);
        }
        $token = $case->createToken($data['device_name'] ?? 'owner', ['owner']);

        return response()->json(['token' => $token->plainTextToken, 'case' => new OwnerCaseResource($this->load($case))]);
    }

    /** My file: stage, the visible stage path, timeline and my appeals. Nothing about other units. */
    public function show(Request $request): OwnerCaseResource
    {
        return new OwnerCaseResource($this->load($request->user()));
    }

    /** One open appeal at a time; photos optional (up to 3). Idempotent by client_uuid. */
    public function appeal(Request $request, SubmitAppeal $submit): JsonResponse
    {
        $data = $request->validate([
            'client_uuid' => ['nullable', 'uuid'],
            'text' => ['required', 'string', 'min:10', 'max:3000'],
            'photos' => ['nullable', 'array', 'max:3'],
            'photos.*' => ['image', 'max:6144'],
        ]);
        /** @var CaseFile $case */
        $case = $request->user();
        $appeal = $submit->handle($case, $data['text'], $request->file('photos', []), $data['client_uuid'] ?? null);

        return response()->json([
            'appeal' => ['id' => $appeal->id, 'status' => $appeal->status->value, 'text' => $appeal->text, 'created_at' => $appeal->created_at?->toIso8601String()],
            'case' => new OwnerCaseResource($this->load($case->refresh())),
        ], $appeal->wasRecentlyCreated ? 201 : 200);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'ok']);
    }

    private function load(CaseFile $case): CaseFile
    {
        return $case->load(['unit.building.area', 'events', 'appeals' => fn ($q) => $q->latest(), 'unit.latestAssessment']);
    }
}
