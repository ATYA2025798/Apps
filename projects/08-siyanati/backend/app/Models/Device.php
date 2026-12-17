<?php

namespace App\Models;

use App\Enums\DeviceType;
use App\Models\Concerns\Auditable;
use Database\Factories\DeviceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Device extends Model
{
    /** @use HasFactory<DeviceFactory> */
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = ['customer_id', 'type', 'brand', 'model', 'imei', 'serial', 'color'];

    protected function casts(): array
    {
        return ['type' => DeviceType::class];
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return HasMany<Ticket, $this> */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    /** @return HasMany<Warranty, $this> */
    public function warranties(): HasMany
    {
        return $this->hasMany(Warranty::class);
    }

    public function title(): string
    {
        return trim($this->brand.' '.$this->model);
    }
}
