<?php

namespace App\Models;

use App\Enums\BloodType;
use App\Enums\Component;
use App\Enums\RequestStatus;
use App\Enums\Urgency;
use App\Models\Concerns\Auditable;
use Database\Factories\BloodRequestFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class BloodRequest extends Model
{
    /** @use HasFactory<BloodRequestFactory> */
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = [
        'client_uuid', 'hospital_id', 'created_by', 'blood_type', 'component', 'units_needed', 'units_received',
        'urgency', 'patient_initials', 'department', 'notes', 'expires_at', 'status',
    ];

    /** @var array<string, mixed> */
    protected $attributes = ['units_received' => 0, 'last_batch_no' => 0, 'status' => 'open'];

    protected function casts(): array
    {
        return [
            'blood_type' => BloodType::class,
            'component' => Component::class,
            'urgency' => Urgency::class,
            'status' => RequestStatus::class,
            'units_needed' => 'integer',
            'units_received' => 'integer',
            'expires_at' => 'datetime',
            'fulfilled_at' => 'datetime',
            'closed_at' => 'datetime',
            'last_batch_at' => 'datetime',
            'last_batch_no' => 'integer',
        ];
    }

    /** @return BelongsTo<Hospital, $this> */
    public function hospital(): BelongsTo
    {
        return $this->belongsTo(Hospital::class)->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return HasMany<RequestResponse, $this> */
    public function responses(): HasMany
    {
        return $this->hasMany(RequestResponse::class);
    }

    /** @return HasMany<RequestNotification, $this> */
    public function notifications(): HasMany
    {
        return $this->hasMany(RequestNotification::class);
    }

    /** @return HasMany<Donation, $this> */
    public function donations(): HasMany
    {
        return $this->hasMany(Donation::class);
    }

    public function unitsRemaining(): int
    {
        return max(0, $this->units_needed - $this->units_received);
    }

    public function isOpen(): bool
    {
        return $this->status === RequestStatus::Open && $this->expires_at->isFuture();
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', RequestStatus::Open->value)->where('expires_at', '>', now());
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $user->isAdmin() ? $query : $query->where('hospital_id', $user->hospital_id ?? 0);
    }
}
