<?php

namespace App\Models;

use App\Enums\Currency;
use App\Enums\EnrollmentStatus;
use App\Enums\PaymentPlan;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Enrollment extends Model
{
    use Auditable, SoftDeletes;

    protected $fillable = [
        'student_id', 'group_id', 'list_price_minor', 'discount_minor', 'price_minor', 'currency',
        'payment_plan', 'status', 'enrolled_at', 'dropped_at', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'currency' => Currency::class,
            'payment_plan' => PaymentPlan::class,
            'status' => EnrollmentStatus::class,
            'enrolled_at' => 'datetime',
            'dropped_at' => 'datetime',
            'list_price_minor' => 'integer',
            'discount_minor' => 'integer',
            'price_minor' => 'integer',
        ];
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class)->withTrashed();
    }

    /** @return BelongsTo<Group, $this> */
    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class)->withTrashed();
    }

    /** @return HasMany<Installment, $this> */
    public function installments(): HasMany
    {
        return $this->hasMany(Installment::class)->orderBy('sequence');
    }

    /** @return HasMany<Certificate, $this> */
    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }

    /** The current (not revoked) certificate, if any. @return HasOne<Certificate, $this> */
    public function activeCertificate(): HasOne
    {
        return $this->hasOne(Certificate::class)->ofMany(['id' => 'max'], fn ($query) => $query->whereNull('revoked_at'));
    }

    public function paidMinor(): int
    {
        return (int) $this->installments()->whereNotNull('paid_at')->sum('amount_minor');
    }

    public function balanceMinor(): int
    {
        return max(0, $this->price_minor - $this->paidMinor());
    }

    public function isFullyPaid(): bool
    {
        return $this->installments()->whereNull('paid_at')->doesntExist() && $this->balanceMinor() === 0;
    }

    /** @param Builder<Enrollment> $query */
    public function scopeAttending(Builder $query): Builder
    {
        return $query->whereIn('status', array_map(fn ($s) => $s->value, EnrollmentStatus::attending()));
    }
}
