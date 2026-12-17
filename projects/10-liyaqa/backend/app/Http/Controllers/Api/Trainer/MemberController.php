<?php

namespace App\Http\Controllers\Api\Trainer;

use App\Actions\Training\RecordMeasurement;
use App\Actions\Training\SaveWorkoutPlan;
use App\Http\Controllers\Controller;
use App\Http\Resources\MeasurementResource;
use App\Http\Resources\SubscriptionResource;
use App\Http\Resources\WorkoutPlanResource;
use App\Models\Measurement;
use App\Models\Member;
use App\Support\Clock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MemberController extends Controller
{
    use CurrentTrainer;

    /** GET /trainer/members — assigned trainees with their latest measurement and subscription state. */
    public function index(Request $request): JsonResponse
    {
        $members = $this->trainer($request)->members()->with(['section', 'subscriptions.plan', 'subscriptions.freezes', 'workoutPlan'])
            ->orderBy('name')->get();
        $latest = Measurement::query()->whereIn('member_id', $members->pluck('id'))->orderBy('measured_on')->get()->keyBy('member_id');

        return response()->json(['data' => $members->map(fn (Member $m) => $this->summary($m, $latest->get($m->id)))->values()]);
    }

    /** GET /trainer/members/{id} — detail: health notes, measurements, plan. */
    public function show(Request $request, Member $member): JsonResponse
    {
        $this->ownMember($request, $member);
        $member->load(['section', 'subscriptions.plan', 'subscriptions.freezes', 'workoutPlan.trainer.user']);
        $measurements = $member->measurements()->with('trainer.user')->orderBy('measured_on')->get();

        return response()->json(['data' => $this->summary($member, $measurements->last()) + [
            'health_notes' => $member->health_notes,
            'birth_date' => $member->birth_date,
            'measurements' => MeasurementResource::collection($measurements),
            'workout_plan' => $member->workoutPlan ? new WorkoutPlanResource($member->workoutPlan) : null,
        ]]);
    }

    /** POST /trainer/members/{id}/measurements — idempotent by client_uuid (201 new / 200 repeat). */
    public function storeMeasurement(Request $request, Member $member, RecordMeasurement $record): JsonResponse
    {
        $this->ownMember($request, $member);
        $data = $request->validate([
            'measured_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.Clock::addDays(Clock::today(), 1)],
            'weight_kg' => ['required', 'numeric', 'between:20,350'],
            'body_fat_pct' => ['nullable', 'numeric', 'between:2,75'],
            'circumferences' => ['nullable', 'array'],
            'circumferences.*' => ['nullable', 'numeric', 'between:10,250'],
            'notes' => ['nullable', 'string', 'max:500'],
            'client_uuid' => ['nullable', 'uuid'],
        ]);
        [$m, $created] = $record->handle($member, $request->user(), $data);

        return (new MeasurementResource($m->load('trainer.user')))->response()->setStatusCode($created ? 201 : 200);
    }

    /** PUT /trainer/members/{id}/workout-plan — replaces the member's plan. */
    public function updatePlan(Request $request, Member $member, SaveWorkoutPlan $save): JsonResponse
    {
        $this->ownMember($request, $member);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'days' => ['required', 'array', 'min:1', 'max:7'],
            'days.*.name' => ['required', 'string', 'max:80'],
            'days.*.exercises' => ['required', 'array', 'min:1', 'max:20'],
            'days.*.exercises.*.name' => ['required', 'string', 'max:80'],
            'days.*.exercises.*.sets' => ['nullable', 'integer', 'between:1,20'],
            'days.*.exercises.*.reps' => ['nullable', 'string', 'max:20'],
            'days.*.exercises.*.rest_sec' => ['nullable', 'integer', 'between:0,900'],
            'days.*.exercises.*.notes' => ['nullable', 'string', 'max:200'],
        ]);

        return (new WorkoutPlanResource($save->handle($member, $request->user(), $data)->load('trainer.user')))->response()->setStatusCode(200);
    }

    /** @return array<string, mixed> */
    private function summary(Member $m, ?Measurement $last): array
    {
        $today = Clock::today();
        $sub = $m->subscriptions->filter(fn ($s) => $s->status->value !== 'cancelled' && $s->start_date <= $today && $s->end_date >= $today)
            ->sortByDesc('end_date')->first();

        return [
            'id' => $m->id,
            'membership_no' => $m->membership_no,
            'name' => $m->name,
            'gender' => $m->gender->value,
            'section' => $m->section?->name,
            'photo_url' => $m->photoUrl(),
            'subscription' => $sub ? new SubscriptionResource($sub) : null,
            'last_measurement' => $last ? new MeasurementResource($last) : null,
            'has_plan' => $m->workoutPlan !== null,
        ];
    }
}
