<?php

namespace App\Models;

use App\Enums\DriverSettlementStatus;
use App\Enums\DriverStatus;
use App\Enums\OrderStatus;
use App\Enums\VehicleType;
use App\Models\Concerns\Auditable;
use Database\Factories\DriverFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Driver extends Model
{
    /** @use HasFactory<DriverFactory> */
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = ['user_id', 'name', 'phone', 'vehicle_type', 'vehicle_plate', 'status', 'commission_percent', 'is_active'];

    /** Location columns are written by RecordDriverLocation only (not mass-assignable, not audited). */
    protected function casts(): array
    {
        return [
            'vehicle_type' => VehicleType::class,
            'status' => DriverStatus::class,
            'commission_percent' => 'integer',
            'last_lat' => 'float',
            'last_lng' => 'float',
            'last_location_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** @return HasMany<Order, $this> */
    public function activeOrders(): HasMany
    {
        return $this->hasMany(Order::class)->whereIn('status', [OrderStatus::Assigned, OrderStatus::PickedUp, OrderStatus::OnTheWay]);
    }

    /** @return HasMany<DriverSettlement, $this> */
    public function settlements(): HasMany
    {
        return $this->hasMany(DriverSettlement::class);
    }

    /** @return HasOne<DriverSettlement, $this> */
    public function openSettlement(): HasOne
    {
        return $this->hasOne(DriverSettlement::class)->where('status', DriverSettlementStatus::Open)->latestOfMany();
    }

    /** @return HasMany<DriverLocation, $this> */
    public function locations(): HasMany
    {
        return $this->hasMany(DriverLocation::class);
    }

    /** First name only — what the customer sees on the tracking page. */
    public function firstName(): string
    {
        return (string) strtok(trim($this->name), ' ');
    }

    public function hasFreshLocation(): bool
    {
        return $this->last_location_at !== null
            && $this->last_lat !== null
            && $this->last_location_at->gt(now()->subMinutes((int) config('wassel.location_fresh_minutes')));
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }
}
