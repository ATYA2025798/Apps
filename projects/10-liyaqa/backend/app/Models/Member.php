<?php

namespace App\Models;

use App\Casts\DateString;
use App\Enums\Gender;
use App\Enums\SubscriptionStatus;
use App\Models\Concerns\Auditable;
use App\Support\Clock;
use Database\Factories\MemberFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Member extends Model
{
    /** @use HasFactory<MemberFactory> */
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = ['membership_no', 'name', 'phone', 'gender', 'birth_date', 'section_id', 'qr_token',
        'photo_path', 'health_notes', 'user_id', 'is_active'];

    protected $hidden = ['qr_token'];

    protected function casts(): array
    {
        return ['gender' => Gender::class, 'birth_date' => DateString::class, 'is_active' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::creating(function (Member $m) {
            $m->qr_token ??= self::newQrToken();
            $m->membership_no ??= self::nextMembershipNo();
        });
    }

    /** Opaque, unguessable token printed in the QR (never the numeric id). */
    public static function newQrToken(): string
    {
        return 'LYQ-'.Str::random(32);
    }

    public static function nextMembershipNo(): string
    {
        $last = (int) static::withTrashed()->max('id');

        return sprintf('%05d', $last + 1001);
    }

    public function photoUrl(): ?string
    {
        return $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null;
    }

    /** @return BelongsTo<Section, $this> */
    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<Subscription, $this> */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    /** @return HasMany<CheckIn, $this> */
    public function checkIns(): HasMany
    {
        return $this->hasMany(CheckIn::class);
    }

    /** @return HasMany<Booking, $this> */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /** @return HasMany<Measurement, $this> */
    public function measurements(): HasMany
    {
        return $this->hasMany(Measurement::class);
    }

    /** @return HasOne<WorkoutPlan, $this> */
    public function workoutPlan(): HasOne
    {
        return $this->hasOne(WorkoutPlan::class);
    }

    /** @return BelongsToMany<Trainer, $this> */
    public function trainers(): BelongsToMany
    {
        return $this->belongsToMany(Trainer::class)->withTimestamps();
    }

    /** The non-cancelled subscription covering $date (latest end wins), if any. */
    public function subscriptionOn(?string $date = null): ?Subscription
    {
        $date ??= Clock::today();

        return $this->subscriptions()
            ->where('status', '!=', SubscriptionStatus::Cancelled->value)
            ->where('start_date', '<=', $date)->where('end_date', '>=', $date)
            ->orderByDesc('end_date')->first();
    }

    /** Latest non-cancelled subscription (for display), current or not. */
    public function latestSubscription(): ?Subscription
    {
        return $this->subscriptions()->where('status', '!=', SubscriptionStatus::Cancelled->value)
            ->orderByDesc('end_date')->first();
    }

    /** @return list<array{id: int, status: string, start_date: string, end_date: string, freezes: list<array{0: string, 1: string}>}> */
    public function subscriptionSnapshots(): array
    {
        $subs = $this->relationLoaded('subscriptions') ? $this->subscriptions : $this->subscriptions()->with('freezes')->get();

        return $subs->map(fn (Subscription $s) => $s->snapshot())->values()->all();
    }

    /** @return array{id: int, is_active: bool, section_id: int} */
    public function accessSnapshot(): array
    {
        return ['id' => $this->id, 'is_active' => $this->is_active && ! $this->trashed(), 'section_id' => $this->section_id];
    }

    /** @param Builder<Member> $q */
    public function scopeSearch(Builder $q, ?string $term): void
    {
        if ($term) {
            $q->where(fn ($w) => $w->where('name', 'like', "%$term%")->orWhere('phone', 'like', "%$term%")->orWhere('membership_no', $term));
        }
    }
}
