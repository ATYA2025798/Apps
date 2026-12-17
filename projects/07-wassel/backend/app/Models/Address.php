<?php

namespace App\Models;

use Database\Factories\AddressFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** A saved, descriptive address ("قرب مسجد …") with an optional pin. */
class Address extends Model
{
    /** @use HasFactory<AddressFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = ['customer_id', 'zone_id', 'description', 'lat', 'lng', 'uses_count', 'last_used_at'];

    protected function casts(): array
    {
        return ['lat' => 'float', 'lng' => 'float', 'uses_count' => 'integer', 'last_used_at' => 'datetime'];
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return BelongsTo<Zone, $this> */
    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class)->withTrashed();
    }

    public function hasPin(): bool
    {
        return $this->lat !== null && $this->lng !== null;
    }

    public function mapsUrl(): ?string
    {
        return $this->hasPin() ? 'https://www.google.com/maps/search/?api=1&query='.$this->lat.','.$this->lng : null;
    }

    public function label(): string
    {
        return ($this->zone?->name ? $this->zone->name.' — ' : '').$this->description;
    }
}
