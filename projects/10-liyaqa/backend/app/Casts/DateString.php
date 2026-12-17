<?php

namespace App\Casts;

use Carbon\CarbonInterface;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Calendar dates (gym-local) kept as "Y-m-d" strings on every driver, so string comparison
 * (start_date <= today <= end_date) behaves the same in PHP, SQLite, MySQL and Dart.
 *
 * @implements CastsAttributes<string|null, CarbonInterface|string|null>
 */
class DateString implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value === null ? null : substr((string) $value, 0, 10);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return $value instanceof CarbonInterface ? $value->format('Y-m-d') : Carbon::parse($value)->format('Y-m-d');
    }
}
