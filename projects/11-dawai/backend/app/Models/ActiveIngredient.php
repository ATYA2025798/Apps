<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\ActiveIngredientFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ActiveIngredient extends Model
{
    /** @use HasFactory<ActiveIngredientFactory> */
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = ['name', 'name_ar'];

    /** @return HasMany<Medicine, $this> */
    public function medicines(): HasMany
    {
        return $this->hasMany(Medicine::class);
    }

    public function displayName(): string
    {
        return app()->getLocale() === 'ar' && $this->name_ar ? $this->name_ar : $this->name;
    }
}
