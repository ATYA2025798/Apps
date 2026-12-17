<?php

namespace App\Models;

use App\Enums\AppealStatus;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A home owner's objection to their case (one open appeal per case at a time). */
class Appeal extends Model
{
    use Auditable;

    protected $fillable = ['client_uuid', 'case_id', 'text', 'photos', 'status', 'response', 'responded_by', 'responded_at'];

    protected function casts(): array
    {
        return ['status' => AppealStatus::class, 'photos' => 'array', 'responded_at' => 'datetime'];
    }

    /** @return BelongsTo<CaseFile, $this> */
    public function case(): BelongsTo
    {
        return $this->belongsTo(CaseFile::class, 'case_id');
    }

    /** @return BelongsTo<User, $this> */
    public function responder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responded_by');
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $user->isAdmin() ? $query : $query->whereHas('case', fn ($c) => $c->visibleTo($user));
    }
}
