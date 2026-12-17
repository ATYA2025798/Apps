<?php

namespace App\Models;

use App\Enums\SourceType;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PowerSource extends Model
{
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = ['name', 'type', 'capacity_kva', 'location', 'is_active'];

    protected function casts(): array
    {
        return ['type' => SourceType::class, 'is_active' => 'boolean', 'capacity_kva' => 'integer'];
    }

    /** @return HasMany<Line, $this> */
    public function lines(): HasMany
    {
        return $this->hasMany(Line::class);
    }

    /** @return HasMany<FuelLog, $this> */
    public function fuelLogs(): HasMany
    {
        return $this->hasMany(FuelLog::class);
    }

    /** @return HasMany<Expense, $this> */
    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    /** @return HasMany<Schedule, $this> */
    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class);
    }
}
