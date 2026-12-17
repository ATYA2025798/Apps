<?php

namespace App\Http\Controllers\Api;

use App\Domain\Booking\SlotFinder;
use App\Http\Controllers\Controller;
use App\Http\Resources\ClinicResource;
use App\Http\Resources\DoctorResource;
use App\Models\Clinic;
use App\Models\Doctor;
use App\Support\Clock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Public catalogue for booking (any signed-in user). */
class ClinicController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return ClinicResource::collection(Clinic::query()->orderBy('name')->get());
    }

    /** GET clinics/{clinic}/doctors (spec §4) */
    public function doctors(Clinic $clinic): AnonymousResourceCollection
    {
        return DoctorResource::collection($clinic->doctors()->active()->with('schedules')->orderBy('name')->get());
    }

    /** GET doctors/{doctor}/slots?date= (spec §4) */
    public function slots(Request $request, Doctor $doctor, SlotFinder $finder): JsonResponse
    {
        $data = $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);
        $date = $data['date'] ?? Clock::today();
        abort_unless($doctor->is_active, 404);

        return response()->json([
            'doctor_id' => $doctor->id,
            'date' => $date,
            'data' => $finder->slots($doctor, $date),
        ]);
    }
}
