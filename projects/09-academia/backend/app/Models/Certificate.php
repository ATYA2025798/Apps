<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Certificate extends Model
{
    use Auditable;

    protected $fillable = [
        'enrollment_id', 'serial', 'verify_token', 'attendance_pct', 'grade_pct', 'issued_at', 'issued_by',
        'revoked_at', 'revoke_reason',
    ];

    protected $hidden = ['verify_token'];

    protected function casts(): array
    {
        return [
            'issued_at' => 'datetime',
            'revoked_at' => 'datetime',
            'attendance_pct' => 'float',
            'grade_pct' => 'float',
        ];
    }

    /** @return BelongsTo<Enrollment, $this> */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class)->withTrashed();
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    public function verifyUrl(): string
    {
        return route('certificates.verify', $this->verify_token);
    }

    /** @param Builder<Certificate> $query */
    public function scopeValid(Builder $query): Builder
    {
        return $query->whereNull('revoked_at');
    }
}
