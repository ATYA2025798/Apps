<?php

namespace App\Models;

use App\Casts\DateString;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Measurement extends Model
{
    use Auditable;

    public const CIRCUMFERENCES = ['chest', 'waist', 'hips', 'arm', 'thigh'];

    protected $fillable = ['member_id', 'trainer_id', 'measured_on', 'weight_kg', 'body_fat_pct', 'circumferences', 'notes',
        'client_uuid', 'created_by'];

    protected function casts(): array
    {
        return ['measured_on' => DateString::class, 'weight_kg' => 'decimal:2', 'body_fat_pct' => 'decimal:1', 'circumferences' => 'array'];
    }

    /** @return BelongsTo<Member, $this> */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class)->withTrashed();
    }

    /** @return BelongsTo<Trainer, $this> */
    public function trainer(): BelongsTo
    {
        return $this->belongsTo(Trainer::class)->withTrashed();
    }
}
