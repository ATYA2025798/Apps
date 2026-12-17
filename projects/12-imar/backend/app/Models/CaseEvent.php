<?php

namespace App\Models;

use App\Enums\CaseStage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** Immutable timeline entry of a case (spec §2: case_events cannot be edited). */
class CaseEvent extends Model
{
    public $timestamps = false;

    protected $fillable = ['case_id', 'from_stage', 'to_stage', 'user_id', 'note', 'at'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('case_events are append-only.'));
        static::deleting(fn () => throw new LogicException('case_events are append-only.'));
    }

    protected function casts(): array
    {
        return ['from_stage' => CaseStage::class, 'to_stage' => CaseStage::class, 'at' => 'datetime'];
    }

    /** @return BelongsTo<CaseFile, $this> */
    public function case(): BelongsTo
    {
        return $this->belongsTo(CaseFile::class, 'case_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
