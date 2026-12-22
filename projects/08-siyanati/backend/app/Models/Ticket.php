<?php

namespace App\Models;

use App\Enums\LockType;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Concerns\Auditable;
use Database\Factories\TicketFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;

/**
 * A repair job. `lock_code` is stored with Laravel's `encrypted` cast (AES-256 with APP_KEY), is hidden from
 * every array/JSON form, is only readable through RevealLockCode (assigned technician, logged) and is wiped on delivery.
 */
class Ticket extends Model
{
    /** @use HasFactory<TicketFactory> */
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = [
        'number', 'customer_id', 'device_id', 'problem', 'intake_check', 'accessories', 'intake_notes',
        'lock_type', 'lock_code', 'signature_path', 'estimate', 'deposit', 'currency', 'technician_id', 'received_by',
        'priority', 'due_at', 'tracking_token', 'status', 'warranty_claim_of', 'ready_at', 'delivered_at',
    ];

    protected $hidden = ['lock_code'];

    protected function casts(): array
    {
        return [
            'intake_check' => 'array',
            'accessories' => 'array',
            'lock_type' => LockType::class,
            'lock_code' => 'encrypted',
            'estimate' => 'integer',
            'deposit' => 'integer',
            'priority' => TicketPriority::class,
            'status' => TicketStatus::class,
            'due_at' => 'datetime',
            'ready_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    /** Never write the lock code (even encrypted) into the activity log. */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['status', 'technician_id', 'priority', 'due_at', 'estimate', 'deposit', 'lock_type'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    /** @return BelongsTo<Device, $this> */
    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class)->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'technician_id');
    }

    /** @return BelongsTo<User, $this> */
    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    /** @return HasMany<TicketEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(TicketEvent::class)->orderBy('created_at')->orderBy('id');
    }

    /** @return HasMany<TicketPhoto, $this> */
    public function photos(): HasMany
    {
        return $this->hasMany(TicketPhoto::class);
    }

    /** @return HasMany<Quote, $this> */
    public function quotes(): HasMany
    {
        return $this->hasMany(Quote::class);
    }

    /** @return HasOne<Quote, $this> */
    public function latestQuote(): HasOne
    {
        return $this->hasOne(Quote::class)->latestOfMany();
    }

    /** @return HasMany<TicketPart, $this> */
    public function parts(): HasMany
    {
        return $this->hasMany(TicketPart::class);
    }

    /** @return HasOne<Invoice, $this> */
    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class);
    }

    /** @return HasOne<Warranty, $this> */
    public function warranty(): HasOne
    {
        return $this->hasOne(Warranty::class);
    }

    /** The earlier warranty this visit falls under ("تحت الضمان"). @return BelongsTo<Warranty, $this> */
    public function warrantyClaim(): BelongsTo
    {
        return $this->belongsTo(Warranty::class, 'warranty_claim_of');
    }

    public function hasLockCode(): bool
    {
        return $this->lock_type !== LockType::None && $this->getRawOriginal('lock_code') !== null;
    }

    public function partsTotal(): int
    {
        return (int) $this->parts()->selectRaw('COALESCE(SUM(quantity * unit_price), 0) as t')->value('t');
    }

    public function trackingUrl(): string
    {
        return route('track', $this->tracking_token);
    }

    public function isOverdue(): bool
    {
        return $this->status->isOpen() && ! $this->status->awaitsPickup() && $this->due_at !== null && $this->due_at->isPast();
    }

    /** Since when the finished (or unrepaired) device has been waiting for its owner. */
    public function pickupSince(): ?\DateTimeInterface
    {
        return $this->status === TicketStatus::Ready ? $this->ready_at : $this->events->last(fn (TicketEvent $e) => $e->from_status !== $e->status)?->created_at;
    }

    public function scopeOpen(Builder $q): Builder
    {
        return $q->where('status', '!=', TicketStatus::Delivered->value);
    }

    /** Highest priority first, then the nearest due date, then oldest. */
    public function scopeByPriority(Builder $q): Builder
    {
        return $q->orderByRaw("CASE priority WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 WHEN 'normal' THEN 2 ELSE 3 END")
            ->orderByRaw('due_at IS NULL')->orderBy('due_at')->orderBy('id');
    }

    /** Front desk sees every ticket; a technician only the tickets assigned to him. */
    public function scopeVisibleTo(Builder $q, User $user): Builder
    {
        if ($user->isFrontDesk()) {
            return $q;
        }
        if ($user->isTechnician()) {
            return $q->where($this->qualifyColumn('technician_id'), $user->id);
        }

        return $q->whereRaw('1 = 0');
    }
}
