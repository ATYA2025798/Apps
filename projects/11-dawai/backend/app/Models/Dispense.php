<?php

namespace App\Models;

use App\Enums\Currency;
use App\Enums\PaymentMethod;
use App\Models\Concerns\BelongsToPharmacy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Dispense extends Model
{
    use BelongsToPharmacy, SoftDeletes;

    protected $fillable = ['pharmacy_id', 'pharmacist_id', 'number', 'total_minor', 'currency', 'payment_method',
        'with_prescription', 'prescription_path', 'client_uuid', 'created_offline', 'has_conflict', 'dispensed_at'];

    protected function casts(): array
    {
        return [
            'total_minor' => 'integer',
            'currency' => Currency::class,
            'payment_method' => PaymentMethod::class,
            'with_prescription' => 'boolean',
            'created_offline' => 'boolean',
            'has_conflict' => 'boolean',
            'dispensed_at' => 'datetime',
        ];
    }

    /** @return HasMany<DispenseItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(DispenseItem::class);
    }

    /** @return HasMany<StockConflict, $this> */
    public function conflicts(): HasMany
    {
        return $this->hasMany(StockConflict::class);
    }

    /** @return BelongsTo<User, $this> */
    public function pharmacist(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pharmacist_id');
    }
}
