<?php

namespace App\Models;

use App\Enums\DeliveryStatus;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Delivery extends Model
{
    use Auditable, HasFactory, SoftDeletes;

    /** Statuses that count as "this payment has been (or is being) delivered". */
    public const BLOCKING_STATUSES = ['pending_upload', 'uploaded', 'approved'];

    protected $fillable = [
        'client_uuid', 'session_id', 'sponsorship_id', 'payment_id', 'period_month', 'amount_ils_minor', 'video_id',
        'photo_path', 'signature_path', 'lat', 'lng', 'delivered_at', 'status', 'rejection_reason', 'reviewed_by', 'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'amount_ils_minor' => 'integer',
            'lat' => 'decimal:7',
            'lng' => 'decimal:7',
            'delivered_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'status' => DeliveryStatus::class,
        ];
    }

    /** @return BelongsTo<DeliverySession, $this> */
    public function session(): BelongsTo
    {
        return $this->belongsTo(DeliverySession::class, 'session_id');
    }

    /** @return BelongsTo<Sponsorship, $this> */
    public function sponsorship(): BelongsTo
    {
        return $this->belongsTo(Sponsorship::class);
    }

    /** @return BelongsTo<Payment, $this> */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    /** @return BelongsTo<Video, $this> */
    public function video(): BelongsTo
    {
        return $this->belongsTo(Video::class);
    }

    /** @return BelongsTo<User, $this> */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /** @return HasOne<ShareLink, $this> */
    public function shareLink(): HasOne
    {
        return $this->hasOne(ShareLink::class)->latestOfMany();
    }
}
