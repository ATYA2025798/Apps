<?php

namespace App\Casts;

use Carbon\CarbonInterface;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Calendar dates stored as "Y-m-d" on every driver (SQLite included), so string comparisons such as
 * whereBetween('recited_on', ['2026-12-01', '2026-12-17']) and unique (student_id, date) work everywhere.
 *
 * @implements CastsAttributes<Carbon|null, CarbonInterface|string|null>
 */
class DateOnly implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?Carbon
    {
        return $value === null ? null : Carbon::parse(substr((string) $value, 0, 10))->startOfDay();
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return $value instanceof CarbonInterface ? $value->format('Y-m-d') : Carbon::parse($value)->format('Y-m-d');
    }
}
