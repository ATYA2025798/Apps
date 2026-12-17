<?php

namespace App\Http\Controllers\Web;

use App\Actions\Booking\BookAppointment;
use App\Actions\Booking\CancelAppointment;
use App\Domain\Booking\SlotFinder;
use App\Domain\Queue\QueueSnapshot;
use App\Enums\AppointmentSource;
use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\Doctor;
use App\Support\Clock;
use App\Support\Phone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Booking without an account (spec §5): /book/{clinic} → /b/{code} to follow the turn or cancel. */
class BookingController extends Controller
{
    public function form(Clinic $clinic): View
    {
        return view('public.book', [
            'clinic' => $clinic,
            'doctors' => $clinic->doctors()->active()->orderBy('name')->get(),
            'today' => Clock::today(),
            'maxDate' => Clock::now()->addDays($clinic->booking_days_ahead)->toDateString(),
        ]);
    }

    public function slots(Request $request, Clinic $clinic, SlotFinder $finder): JsonResponse
    {
        $data = $request->validate(['doctor' => ['required', 'integer'], 'date' => ['required', 'date_format:Y-m-d']]);
        $doctor = $clinic->doctors()->active()->findOrFail($data['doctor']);

        return response()->json(['data' => array_values(array_filter($finder->slots($doctor, $data['date']), fn ($s) => $s['available']))]);
    }

    public function store(Request $request, Clinic $clinic, BookAppointment $book): RedirectResponse
    {
        $data = $request->validate([
            'doctor_id' => ['required', 'integer'],
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'phone' => ['required', 'string', 'regex:'.Phone::ANY_REGEX],
            'website' => ['prohibited'], // honeypot
        ]);
        $clinic->doctors()->active()->findOrFail($data['doctor_id']);
        try {
            $a = $book->handle($data, AppointmentSource::Web)['appointment'];
        } catch (BusinessRuleException $e) {
            throw ValidationException::withMessages([$e->field => $e->getMessage()]);
        }

        return redirect('/b/'.$a->code)->with('booked', true);
    }

    public function track(string $code): View
    {
        $a = Appointment::query()->where('code', $code)->with(['doctor.clinic', 'clinic', 'patient', 'ticket'])->firstOrFail();
        $ticketView = null;
        if ($a->ticket && $a->date->toDateString() === Clock::today()) {
            $ticketView = QueueSnapshot::build($a->doctor)->ticketView($a->ticket);
        }

        return view('public.track', ['a' => $a, 'ticket' => $ticketView]);
    }

    public function cancel(string $code, CancelAppointment $cancel): RedirectResponse
    {
        $a = Appointment::query()->where('code', $code)->firstOrFail();
        try {
            $cancel->handle($a, 'web');
        } catch (BusinessRuleException $e) {
            return redirect('/b/'.$code)->withErrors(['appointment' => $e->getMessage()]);
        }

        return redirect('/b/'.$code)->with('cancelled', true);
    }
}
