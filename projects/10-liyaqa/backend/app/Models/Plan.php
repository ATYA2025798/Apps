<?php

namespace App\Models;

use App\Enums\Currency;
use App\Models\Concerns\Auditable;
use Database\Factories\PlanFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Plan extends Model
{
    /** @use HasFactory<PlanFactory> */
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = ['name', 'duration_days', 'price_minor', 'currency', 'class_limit', 'max_freeze_days', 'is_active'];

    protected function casts(): array
    {
        return ['currency' => Currency::class, 'price_minor' => 'integer', 'class_limit' => 'integer',
            'max_freeze_days' => 'integer', 'duration_days' => 'integer', 'is_active' => 'boolean'];
    }

    public function isUnlimitedClasses(): bool
    {
        return $this->class_limit === null;
    }

    /** @return HasMany<Subscription, $this> */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }
}
