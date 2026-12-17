<?php

namespace App\Http\Controllers\Api\Trainer;

use App\Actions\Bookings\MarkAttendance;
use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Http\Resources\SessionResource;
use App\Models\ClassSession;
use App\Support\Clock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SessionController extends Controller
{
    use CurrentTrainer;

    /** GET /trainer/sessions?date=Y-m-d — the trainer's sessions that day with their bookings. */
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);
        $trainer = $this->trainer($request);
        $sessions = ClassSession::query()
            ->with(['gymClass.trainer.user', 'gymClass.section', 'bookings' => fn ($q) => $q->where('status', '!=', BookingStatus::Cancelled->value)->with('member')])
            ->withCount(['bookings as booked_count' => fn ($q) => $q->where('status', '!=', BookingStatus::Cancelled->value)])
            ->whereHas('gymClass', fn ($q) => $q->where('trainer_id', $trainer->id))
            ->whereBetween('starts_at', Clock::dayRange($data['date'] ?? Clock::today()))
            ->orderBy('starts_at')->get();

        return response()->json(['data' => $sessions->map(fn (ClassSession $s) => (new SessionResource($s))->resolve($request) + [
            'bookings' => BookingResource::collection($s->bookings)->resolve($request),
        ])->values()]);
    }

    /** POST /trainer/sessions/{id}/attendance {marks: [{booking_id, attended}]} */
    public function attendance(Request $request, ClassSession $session, MarkAttendance $mark): JsonResponse
    {
        $data = $request->validate([
            'marks' => ['required', 'array', 'min:1', 'max:200'],
            'marks.*.booking_id' => ['required', 'integer'],
            'marks.*.attended' => ['required', 'boolean'],
        ]);
        abort_unless($session->gymClass?->trainer_id === $this->trainer($request)->id, 404);
        $bookings = $mark->handle($session, $request->user(), $data['marks']);

        return response()->json(['data' => BookingResource::collection(collect($bookings)->each->load('member'))->resolve($request)]);
    }
}
