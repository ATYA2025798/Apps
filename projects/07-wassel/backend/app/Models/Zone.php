<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\ZoneFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Zone extends Model
{
    /** @use HasFactory<ZoneFactory> */
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = ['name', 'delivery_fee', 'polygon', 'center_lat', 'center_lng', 'is_active'];

    protected function casts(): array
    {
        return ['delivery_fee' => 'integer', 'polygon' => 'array', 'center_lat' => 'float', 'center_lng' => 'float', 'is_active' => 'boolean'];
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    /** Point-in-polygon (ray casting) for the optional zone polygon [[lat,lng],…]. */
    public function contains(float $lat, float $lng): bool
    {
        $poly = $this->polygon ?? [];
        $n = count($poly);
        if ($n < 3) {
            return false;
        }
        $inside = false;
        for ($i = 0, $j = $n - 1; $i < $n; $j = $i++) {
            [$yi, $xi] = $poly[$i];
            [$yj, $xj] = $poly[$j];
            if ((($yi > $lat) !== ($yj > $lat)) && ($lng < ($xj - $xi) * ($lat - $yi) / (($yj - $yi) ?: 1e-12) + $xi)) {
                $inside = ! $inside;
            }
        }

        return $inside;
    }
}
