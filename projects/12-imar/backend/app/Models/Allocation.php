<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Allocation extends Model
{
    use Auditable, SoftDeletes;

    protected $fillable = ['partner_id', 'case_id', 'amount', 'currency', 'allocated_on', 'created_by'];

    protected function casts(): array
    {
        return ['amount' => 'integer', 'allocated_on' => 'date'];
    }

    /** @return BelongsTo<Partner, $this> */
    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class)->withTrashed();
    }

    /** @return BelongsTo<CaseFile, $this> */
    public function case(): BelongsTo
    {
        return $this->belongsTo(CaseFile::class, 'case_id');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return match (true) {
            $user->isAdmin() => $query,
            $user->isPartner() => $query->where('allocations.partner_id', $user->partner_id),
            default => $query->whereHas('case', fn ($c) => $c->visibleTo($user)),
        };
    }
}
