<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A location ping recorded only while the driver has an order on_the_way (deleted after N days). */
class DriverLocation extends Model
{
    protected $fillable = ['driver_id', 'order_id', 'lat', 'lng', 'accuracy', 'recorded_at'];

    protected function casts(): array
    {
        return ['lat' => 'float', 'lng' => 'float', 'accuracy' => 'integer', 'recorded_at' => 'datetime'];
    }

    /** @return BelongsTo<Driver, $this> */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }
}
