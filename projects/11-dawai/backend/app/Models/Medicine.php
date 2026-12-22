<?php

namespace App\Models;

use App\Enums\MedicineForm;
use App\Models\Concerns\Auditable;
use App\Support\Arabic;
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
        $folded = Arabic::fold($like);
        $nameAr = Arabic::sql('name_ar').' like ?';

        return $q->where(function (Builder $w) use ($term, $like, $folded, $nameAr) {
            $w->where('barcode', $term)
                ->orWhereRaw($nameAr, [$folded])
                ->orWhere('name_en', 'like', $like)
                ->orWhereHas('activeIngredient', fn (Builder $i) => $i->where(fn (Builder $n) => $n->where('name', 'like', $like)->orWhereRaw($nameAr, [$folded])));
        });
    }

    public function displayName(): string
    {
        return "{$this->name_ar} {$this->strength}";
    }
}
