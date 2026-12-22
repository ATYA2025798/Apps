<?php

namespace App\Http\Controllers\Api;

use App\Actions\Booking\BookAppointment;
use App\Actions\Booking\CancelAppointment;
use App\Enums\AppointmentSource;
use App\Http\Controllers\Controller;
use App\Http\Requests\BookAppointmentRequest;
use App\Http\Resources\AppointmentResource;
use App\Models\Appointment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** The patient's own appointments. */
class AppointmentController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate(['updated_since' => ['nullable', 'date'], 'scope' => ['nullable', 'in:upcoming,past,all']]);
        $q = Appointment::query()->visibleTo($request->user())->with(['doctor.exceptions', 'clinic', 'patient', 'ticket']);
        if ($request->filled('updated_since')) {
            $q->where('updated_at', '>', $request->date('updated_since'));
        }
        match ($request->input('scope', 'all')) {
            'upcoming' => $q->where('date', '>=', now('Asia/Gaza')->toDateString())->orderBy('date')->orderBy('time'),
            'past' => $q->where('date', '<', now('Asia/Gaza')->toDateString())->orderByDesc('date')->orderByDesc('time'),
            default => $q->orderByDesc('date')->orderByDesc('time'),
        };

        return AppointmentResource::collection($q->paginate(min(100, $request->integer('per_page', 30))));
    }

    /** POST appointments (spec §4). Idempotent by client_uuid: 201 first time, 200 on repeat. */
    public function store(BookAppointmentRequest $request, BookAppointment $book): JsonResponse
    {
        $user = $request->user();
        $data = $request->validated() + ['phone' => $user->phone];
        $data['phone'] = $user->phone; // patients always book for their own phone
        $data['name'] ??= $user->name;

        $result = $book->handle($data, AppointmentSource::App, $user, $user);

        return (new AppointmentResource($result['appointment']->load(['doctor.exceptions', 'clinic', 'patient', 'ticket'])))
            ->response()->setStatusCode($result['created'] ? 201 : 200);
    }

    public function show(Request $request, Appointment $appointment): AppointmentResource
    {
        $this->authorize('view', $appointment);

        return new AppointmentResource($appointment->load(['doctor.exceptions', 'clinic', 'patient', 'ticket']));
    }

    /** DELETE appointments/{id} (spec §4) — cancels (keeps history). */
    public function destroy(Request $request, Appointment $appointment, CancelAppointment $cancel): AppointmentResource
    {
        abort_unless($request->user()->can('view', $appointment), 404);
        $this->authorize('cancel', $appointment);
        $cancel->handle($appointment, $request->input('reason'));

        return new AppointmentResource($appointment->refresh()->load(['doctor.exceptions', 'clinic', 'patient', 'ticket']));
    }
}
