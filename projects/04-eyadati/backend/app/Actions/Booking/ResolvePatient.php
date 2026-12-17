<?php

namespace App\Actions\Booking;

use App\Models\Clinic;
use App\Models\Patient;
use App\Models\User;

/** One patient row per (clinic, phone): reuse it, fill a missing name, link the app account. */
class ResolvePatient
{
    public function handle(Clinic $clinic, string $name, string $phone, ?int $birthYear = null, ?User $user = null): Patient
    {
        $patient = Patient::withTrashed()->firstOrNew(['clinic_id' => $clinic->id, 'phone' => $phone]);
        if ($patient->trashed()) {
            $patient->restore();
        }
        $name = trim($name);
        if (! $patient->exists || ($name !== '' && $patient->name === '')) {
            $patient->name = $name !== '' ? $name : __('eyadati.unnamed_patient');
        }
        if ($birthYear && ! $patient->birth_year) {
            $patient->birth_year = $birthYear;
        }
        if ($user && ! $patient->user_id) {
            $patient->user_id = $user->id;
        }
        $patient->save();

        return $patient;
    }
}
