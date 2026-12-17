<?php

namespace App\Models;

use App\Enums\MedicineForm;
use App\Models\Concerns\Auditable;
use Database\Factories\MedicineFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Shared network catalog (managed by the admin). Stock lives in batches per pharmacy. */
class Medicine extends Model
{
    /** @use HasFactory<MedicineFactory> */
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = ['name_ar', 'name_en', 'active_ingredient_id', 'strength', 'form', 'pack_size', 'barcode', 'prescription_only', 'is_chronic'];

    protected function casts(): array
    {
        return [
            'form' => MedicineForm::class,
            'prescription_only' => 'boolean',
            'is_chronic' => 'boolean',
        ];
    }

    /** @return BelongsTo<ActiveIngredient, $this> */
    public function activeIngredient(): BelongsTo
    {
        return $this->belongsTo(ActiveIngredient::class);
    }

    /** @return HasMany<Batch, $this> */
    public function batches(): HasMany
    {
        return $this->hasMany(Batch::class);
    }

    /** Name, ingredient name or exact barcode. */
    public function scopeSearch(Builder $q, string $term): Builder
    {
        $term = trim($term);
        $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';

        return $q->where(function (Builder $w) use ($term, $like) {
            $w->where('barcode', $term)
                ->orWhere('name_ar', 'like', $like)
                ->orWhere('name_en', 'like', $like)
                ->orWhereHas('activeIngredient', fn (Builder $i) => $i->where('name', 'like', $like)->orWhere('name_ar', 'like', $like));
        });
    }

    public function displayName(): string
    {
        return "{$this->name_ar} {$this->strength}";
    }
}
