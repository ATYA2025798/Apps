<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One row per patient availability lookup — feeds the unmet-demand report. */
class SearchLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['medicine_id', 'query', 'district', 'found'];

    protected function casts(): array
    {
        return ['found' => 'boolean'];
    }

    /** @return BelongsTo<Medicine, $this> */
    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class)->withTrashed();
    }
}
