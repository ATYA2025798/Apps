<?php

namespace App\Actions\Cases;

use App\Enums\CaseStage;
use App\Models\CaseEvent;
use App\Models\CaseFile;
use App\Models\HousingUnit;
use App\Models\User;
use App\Support\Money;

/** One case per housing unit, opened at "surveyed" when its first assessment arrives. */
final class OpenCase
{
    public function handle(HousingUnit $unit, int $estimatedCost, ?User $by = null): CaseFile
    {
        $case = CaseFile::query()->firstWhere('housing_unit_id', $unit->id);
        if ($case) {
            $case->update(['estimated_cost' => $estimatedCost]);

            return $case;
        }
        $case = CaseFile::query()->create([
            'housing_unit_id' => $unit->id,
            'file_number' => 'TMP-'.bin2hex(random_bytes(6)),
            'stage' => CaseStage::Surveyed,
            'estimated_cost' => $estimatedCost,
            'currency' => Money::currency(),
            'stage_changed_at' => now(),
        ]);
        $case->update(['file_number' => self::fileNumber($case->id)]);
        CaseEvent::query()->create([
            'case_id' => $case->id, 'from_stage' => null, 'to_stage' => CaseStage::Surveyed, 'user_id' => $by?->id,
            'note' => null, 'at' => now(),
        ]);

        return $case;
    }

    /** IM-2026-000123 */
    public static function fileNumber(int $id): string
    {
        return 'IM-'.now()->format('Y').'-'.str_pad((string) $id, 6, '0', STR_PAD_LEFT);
    }
}
