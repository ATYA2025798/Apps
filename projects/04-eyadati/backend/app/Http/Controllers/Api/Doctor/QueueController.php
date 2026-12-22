<?php

namespace App\Http\Controllers\Api\Doctor;

use App\Actions\Queue\CallNext;
use App\Actions\Queue\FinishVisit;
use App\Actions\Queue\TicketTransition;
use App\Domain\Queue\QueueSnapshot;
use App\Enums\TicketStatus;
use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Models\Doctor;
use App\Models\QueueTicket;
use App\Support\Clock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The doctor's screen: one big "Next" button + start / no-show / recall for the called patient. */
class QueueController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        return response()->json($this->state($this->doctor($request)));
    }

    /** POST doctor/queue/next (spec §4) */
    public function next(Request $request, CallNext $action): JsonResponse
    {
        $doctor = $this->doctor($request);
        $result = $action->handle($doctor);

        return response()->json($this->state($doctor) + [
            'finished_number' => $result['finished']?->number,
            'called_number' => $result['called']?->number,
        ]);
    }

    public function start(Request $request, QueueTicket $ticket, TicketTransition $t): JsonResponse
    {
        return $this->transition($request, $ticket, fn () => $t->start($ticket));
    }

    public function skip(Request $request, QueueTicket $ticket, TicketTransition $t): JsonResponse
    {
        return $this->transition($request, $ticket, fn () => $t->skip($ticket));
    }

    public function recall(Request $request, QueueTicket $ticket, TicketTransition $t): JsonResponse
    {
        return $this->transition($request, $ticket, fn () => $t->recall($ticket));
    }

    /** Bring back a skipped patient: first in line again. */
    public function restore(Request $request, QueueTicket $ticket, TicketTransition $t): JsonResponse
    {
        return $this->transition($request, $ticket, fn () => $t->restore($ticket));
    }

    public function finish(Request $request, QueueTicket $ticket, FinishVisit $finish): JsonResponse
    {
        return $this->transition($request, $ticket, fn () => $finish->handle($ticket));
    }

    private function transition(Request $request, QueueTicket $ticket, callable $fn): JsonResponse
    {
        $doctor = $this->doctor($request);
        abort_unless($ticket->doctor_id === $doctor->id, 404);
        $this->authorize('operate', $ticket);
        $fn();

        return response()->json($this->state($doctor));
    }

    private function doctor(Request $request): Doctor
    {
        $doctor = $request->user()->doctor;
        if (! $doctor) {
            throw new BusinessRuleException(__('eyadati.errors.no_doctor_profile'), 'doctor');
        }

        return $doctor->loadMissing('clinic');
    }

    private function state(Doctor $doctor): array
    {
        $s = QueueSnapshot::build($doctor, Clock::today());
        $c = $s->current;

        return $s->toPublicArray() + [
            'current_ticket' => $c ? [
                'id' => $c->id, 'number' => $c->number, 'status' => $c->status->value, 'kind' => $c->kind->value,
                'patient_name' => $c->personName(), 'appointment_time' => $c->appointment?->time,
                'called_at' => $c->called_at?->toIso8601String(), 'served_at' => $c->served_at?->toIso8601String(),
            ] : null,
            'waiting' => array_map(fn (QueueTicket $t) => [
                'id' => $t->id, 'number' => $t->number, 'kind' => $t->kind->value,
                'patient_name' => $t->personName(), 'appointment_time' => $t->appointment?->time,
            ], $s->waiting),
            // Skipped by hand or by the timer (it also fires when the doctor forgot to press "patient is in").
            'skipped' => $s->tickets->where('status', TicketStatus::Skipped)->map(fn (QueueTicket $t) => [
                'id' => $t->id, 'number' => $t->number, 'kind' => $t->kind->value,
                'patient_name' => $t->personName(), 'appointment_time' => $t->appointment?->time,
            ])->values()->all(),
            'channel' => 'queue.'.$doctor->id.'.'.$s->date,
            'poll_seconds' => 15,
        ];
    }
}
