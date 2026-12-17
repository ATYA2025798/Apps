<?php

namespace App\Filament\Resources\Batches\Pages;

use App\Actions\Batches\SaveAllocations;
use App\Exceptions\BusinessRuleException;
use App\Models\CookingBatch;
use App\Support\Money;
use App\Enums\Currency;
use Filament\Notifications\Notification;
use Filament\Support\Exceptions\Halt;
use Illuminate\Support\Facades\DB;

/** Shared create/edit logic: cost in shekels → agorot, allocations through SaveAllocations (sum ≤ cooked). */
trait Concerns
{
    /** @param array<string, mixed> $data */
    protected function persist(CookingBatch $batch, array $data): CookingBatch
    {
        $allocations = collect($data['allocations_input'] ?? [])->mapWithKeys(fn ($r) => [(int) $r['point_id'] => (int) $r['portions']])->all();
        unset($data['allocations_input']);
        $data['total_cost_minor'] = Money::parse((string) ($data['total_cost'] ?? '0'), Currency::ILS);
        $data['currency'] = 'ILS';
        unset($data['total_cost']);

        try {
            return DB::transaction(function () use ($batch, $data, $allocations) {
                $batch->fill($data)->save();

                return app(SaveAllocations::class)->handle($batch, $allocations);
            });
        } catch (BusinessRuleException $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
            throw new Halt;
        }
    }
}
