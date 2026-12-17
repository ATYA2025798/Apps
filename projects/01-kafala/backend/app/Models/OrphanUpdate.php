<?php

namespace App\Models;

use App\Enums\UpdateType;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class OrphanUpdate extends Model
{
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = ['client_uuid', 'orphan_id', 'author_id', 'type', 'body', 'photos', 'visible_to_sponsor'];

    protected function casts(): array
    {
        return [
            'type' => UpdateType::class,
            'photos' => 'array',
            'visible_to_sponsor' => 'boolean',
        ];
    }

    /** @return BelongsTo<Orphan, $this> */
    public function orphan(): BelongsTo
    {
        return $this->belongsTo(Orphan::class);
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }
}
