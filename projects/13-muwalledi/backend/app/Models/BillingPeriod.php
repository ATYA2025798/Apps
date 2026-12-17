<?php

namespace App\Models;

use App\Enums\PeriodStatus;
use App\Enums\PeriodType;
use App\Models\Concerns\Auditable;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BillingPeriod extends Model
{
    use Auditable;

    protected $fillable = ['starts_on', 'ends_on', 'type', 'status', 'issued_at', 'issued_by', 'issue_report', 'closed_at'];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'type' => PeriodType::class,
            'status' => PeriodStatus::class,
            'issued_at' => 'datetime',
            'closed_at' => 'datetime',
            'issue_report' => 'array',
        ];
    }

    /** @return HasMany<Bill, $this> */
    public function bills(): HasMany
    {
        return $this->hasMany(Bill::class);
    }

    /** @return BelongsTo<User, $this> */
    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function label(): string
    {
        return $this->type->label().' '.$this->starts_on->format('Y-m-d').' — '.$this->ends_on->format('Y-m-d');
    }

    /** UTC instant bounds of the period in Gaza local time (start of first day — end of last day). */
    public function startsAtUtc(): CarbonImmutable
    {
        return $this->starts_on->toImmutable()->shiftTimezone(config('muwalledi.display_timezone'))->startOfDay()->utc();
    }

    public function endsAtUtc(): CarbonImmutable
    {
        return $this->ends_on->toImmutable()->shiftTimezone(config('muwalledi.display_timezone'))->endOfDay()->utc();
    }
}
