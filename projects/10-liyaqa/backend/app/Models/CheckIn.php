<?php

namespace App\Models;

use App\Enums\CheckInResult;
use App\Enums\DenyReason;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Every scan attempt is logged (allowed or denied). Not audited: high volume, immutable. */
class CheckIn extends Model
{
    protected $fillable = ['member_id', 'scanned_token', 'section_id', 'checked_at', 'result', 'reason', 'counted',
        'client_result', 'device_id', 'client_uuid', 'checked_by'];

    protected function casts(): array
    {
        return ['checked_at' => 'datetime', 'result' => CheckInResult::class, 'reason' => DenyReason::class,
            'counted' => 'boolean', 'client_result' => CheckInResult::class];
    }

    /** @return BelongsTo<Member, $this> */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class)->withTrashed();
    }

    /** @return BelongsTo<Section, $this> */
    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    /** @return BelongsTo<User, $this> */
    public function checker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_by');
    }
}
