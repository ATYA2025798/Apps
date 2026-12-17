<?php

namespace App\Models;

use App\Enums\DocumentType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrphanDocument extends Model
{
    protected $fillable = ['orphan_id', 'type', 'file_path', 'original_name'];

    protected function casts(): array
    {
        return ['type' => DocumentType::class];
    }

    /** @return BelongsTo<Orphan, $this> */
    public function orphan(): BelongsTo
    {
        return $this->belongsTo(Orphan::class);
    }
}
