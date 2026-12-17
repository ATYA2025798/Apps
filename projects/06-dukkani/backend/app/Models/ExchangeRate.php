<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToShop;
use Illuminate\Database\Eloquent\Model;

/** USD→ILS rate the owner enters for a day (ILS per 1 USD). */
class ExchangeRate extends Model
{
    use Auditable, BelongsToShop;

    protected $fillable = ['shop_id', 'date', 'currency', 'rate'];

    protected function casts(): array
    {
        return ['date' => 'date'];
    }

    /** Rate in force on a date (latest entered on or before it), or null. */
    public static function rateOn(int $shopId, string $date, string $currency = 'USD'): ?string
    {
        $row = self::query()->where('shop_id', $shopId)->where('currency', $currency)
            ->whereDate('date', '<=', $date)->orderByDesc('date')->first();

        return $row ? rtrim(rtrim((string) $row->rate, '0'), '.') : null;
    }
}
