<?php

namespace App\Http\Controllers\Api;

use App\Domain\Queue\QueueSnapshot;
use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\AppointmentResource;
use App\Models\Appointment;
use App\Models\QueueTicket;
use App\Support\Clock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** GET me/queue (spec §4): my ticket(s) today — my number, the current number, people before me, estimated wait. */
class MyQueueController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();
        $today = Clock::today();
        $tickets = QueueTicket::query()->visibleTo($user)->where('date', $today)->with('doctor.clinic')->orderBy('id')->get();

        $snapshots = [];
        $views = $tickets->map(function (QueueTicket $t) use (&$snapshots) {
            $snapshots[$t->doctor_id] ??= QueueSnapshot::build($t->doctor, $t->date->toDateString());

            return $snapshots[$t->doctor_id]->ticketView($t) + [
                'channel' => 'queue.'.$t->doctor_id.'.'.$t->date->toDateString(),
            ];
        })->values();

        // Booked for today but not checked in yet: show "check in at reception".
        $pending = Appointment::query()->visibleTo($user)->where('date', $today)
            ->where('status', AppointmentStatus::Booked)->with(['doctor.exceptions', 'clinic', 'patient', 'ticket'])->orderBy('time')->get();

        return response()->json([
            'date' => $today,
            'tickets' => $views,
            'awaiting_check_in' => AppointmentResource::collection($pending),
            'poll_seconds' => 15,
        ]);
    }
}
