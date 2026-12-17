<?php

namespace App\Actions\Requests;

use App\Enums\RequestStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\BloodRequest;
use App\Models\Hospital;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CreateBloodRequest
{
    public function __construct(private NotifyNextBatch $notify) {}

    /**
     * @param  array<string, mixed>  $data  validated: blood_type, component, units_needed, urgency, patient_initials,
     *                                      department?, notes?, expires_in_hours, client_uuid?, hospital_id? (admin)
     * @return array{request: BloodRequest, created: bool}
     */
    public function handle(array $data, User $by): array
    {
        if (! empty($data['client_uuid'])) {
            $existing = BloodRequest::query()->where('client_uuid', $data['client_uuid'])->first();
            if ($existing) {
                if ($existing->hospital_id !== ($by->isAdmin() ? $existing->hospital_id : $by->hospital_id)) {
                    throw new BusinessRuleException(__('nabd.errors.uuid_taken'), 'client_uuid');
                }

                return ['request' => $existing, 'created' => false];
            }
        }

        $hospitalId = $by->isAdmin() ? ($data['hospital_id'] ?? null) : $by->hospital_id;
        $hospital = $hospitalId ? Hospital::query()->find($hospitalId) : null;
        if (! $hospital) {
            throw new BusinessRuleException(__('nabd.errors.no_hospital'), 'hospital_id');
        }
        // Acceptance criterion §8.3: only verified hospitals can create requests.
        if (! $hospital->isVerified()) {
            throw new BusinessRuleException(__('nabd.errors.hospital_not_verified'), 'hospital_id');
        }

        $request = DB::transaction(fn () => BloodRequest::query()->create([
            'client_uuid' => $data['client_uuid'] ?? null,
            'hospital_id' => $hospital->id,
            'created_by' => $by->id,
            'blood_type' => $data['blood_type'],
            'component' => $data['component'],
            'units_needed' => (int) $data['units_needed'],
            'units_received' => 0,
            'urgency' => $data['urgency'],
            'patient_initials' => mb_strtoupper(trim((string) $data['patient_initials'])),
            'department' => $data['department'] ?? null,
            'notes' => $data['notes'] ?? null,
            'expires_at' => now()->addHours((int) ($data['expires_in_hours'] ?? 24)),
            'status' => RequestStatus::Open,
        ]));

        $this->notify->handle($request);

        return ['request' => $request->refresh(), 'created' => true];
    }
}
