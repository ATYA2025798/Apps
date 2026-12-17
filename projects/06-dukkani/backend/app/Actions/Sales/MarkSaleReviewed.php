<?php

namespace App\Actions\Sales;

use App\Models\Sale;
use App\Models\User;

class MarkSaleReviewed
{
    public function handle(Sale $sale, User $owner): Sale
    {
        $sale->forceFill(['reviewed_at' => now(), 'reviewed_by' => $owner->id])->save();

        return $sale;
    }
}
