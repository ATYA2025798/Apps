<?php

namespace App\Models;

use App\Enums\BoqUnit;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Bill-of-quantities catalogue: unit prices used to estimate repair cost. */
class BoqItem extends Model
{
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = ['code', 'category', 'description_ar', 'description_en', 'unit', 'unit_price', 'currency', 'is_active'];

    protected function casts(): array
    {
        return ['unit' => BoqUnit::class, 'unit_price' => 'integer', 'is_active' => 'boolean'];
    }

    public function description(?string $locale = null): string
    {
        return ($locale ?? app()->getLocale()) === 'en' ? $this->description_en : $this->description_ar;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public static function rebuild(): ?self
    {
        return self::query()->where('code', config('imar.rebuild_item_code'))->first();
    }
}
