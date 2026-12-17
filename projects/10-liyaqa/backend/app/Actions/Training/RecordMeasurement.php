<?php

namespace App\Actions\Training;

use App\Models\Measurement;
use App\Models\Member;
use App\Models\User;

/** Trainer adds a body measurement. Idempotent by client_uuid (offline-friendly). @return array{0: Measurement, 1: bool} */
class RecordMeasurement
{
    /** @param array{measured_on: string, weight_kg: float|string, body_fat_pct?: float|string|null, circumferences?: array<string, float>|null, notes?: string|null, client_uuid?: string|null} $data */
    public function handle(Member $member, User $by, array $data): array
    {
        if (! empty($data['client_uuid']) && ($m = Measurement::query()->where('client_uuid', $data['client_uuid'])->first())) {
            return [$m, false];
        }

        $circ = array_intersect_key(array_filter((array) ($data['circumferences'] ?? []), fn ($v) => $v !== null && $v !== ''),
            array_flip(Measurement::CIRCUMFERENCES));

        return [Measurement::create([
            'member_id' => $member->id,
            'trainer_id' => $by->trainer?->id,
            'measured_on' => $data['measured_on'],
            'weight_kg' => $data['weight_kg'],
            'body_fat_pct' => $data['body_fat_pct'] ?? null,
            'circumferences' => $circ ?: null,
            'notes' => $data['notes'] ?? null,
            'client_uuid' => $data['client_uuid'] ?? null,
            'created_by' => $by->id,
        ]), true];
    }
}
