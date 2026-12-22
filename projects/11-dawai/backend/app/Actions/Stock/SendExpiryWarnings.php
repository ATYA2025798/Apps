<?php

namespace App\Actions\Stock;

use App\Models\Batch;
use App\Models\User;
use App\Notifications\ExpiryWarning;
use App\Support\Clock;

/** Daily: notify each pharmacy's staff of batches with stock that are exactly 90 or 30 days from expiry today. */
class SendExpiryWarnings
{
    /** @return int notifications sent */
    public function handle(): int
    {
        $sent = 0;
        foreach (config('dawai.expiry_warning_days') as $days) {
            $date = Clock::today()->addDays($days)->toDateString();
            $batches = Batch::query()->whereDate('expiry_date', $date)->where('quantity', '>', 0)->with('medicine')->get()->groupBy('pharmacy_id');
            foreach ($batches as $pharmacyId => $rows) {
                $payload = $rows->map(fn (Batch $b) => ['batch_id' => $b->id, 'medicine' => $b->medicine->displayName(), 'batch_no' => $b->batch_no,
                    'expiry_date' => $b->expiry_date->toDateString(), 'quantity' => $b->quantity, 'days' => (int) $days])->values()->all();
                $staff = User::query()->where('pharmacy_id', $pharmacyId)->where('is_active', true)->get()->filter->isStaff();
                foreach ($staff as $user) {
                    $user->notify(new ExpiryWarning((int) $days, $payload));
                    $sent++;
                }
            }
        }

        return $sent;
    }
}
