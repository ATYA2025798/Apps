<?php

namespace App\Models;

use App\Enums\FailureReason;
use App\Enums\FeePayer;
use App\Enums\OrderStatus;
use App\Models\Concerns\Auditable;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use Auditable, HasFactory, SoftDeletes;

    /**
     * Status, money outcomes and settlement links change only through the Actions in app/Actions/Orders
     * and app/Actions/Settlements — they are not mass-assignable.
     */
    protected $fillable = [
        'client_uuid', 'merchant_id', 'customer_id', 'address_id', 'zone_id',
        'goods_value', 'cod_amount', 'delivery_fee', 'fee_payer', 'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'fee_payer' => FeePayer::class,
            'failure_reason' => FailureReason::class,
            'goods_value' => 'integer',
            'cod_amount' => 'integer',
            'delivery_fee' => 'integer',
            'collected_amount' => 'integer',
            'return_fee' => 'integer',
            'driver_commission' => 'integer',
            'attempts' => 'integer',
            'assigned_at' => 'datetime',
            'picked_up_at' => 'datetime',
            'on_the_way_at' => 'datetime',
            'delivered_at' => 'datetime',
            'failed_at' => 'datetime',
            'returned_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Order $o) {
            $o->tracking_token ??= Str::random(32);
            $o->status ??= OrderStatus::New;
            $o->currency ??= config('wassel.currency');
            $o->number ??= 'TMP-'.Str::random(12);
        });
        // Human order number from the id: W-000123.
        static::created(function (Order $o) {
            if (str_starts_with($o->number, 'TMP-')) {
                $o->number = sprintf('W-%06d', $o->id);
                $o->saveQuietly();
            }
        });
    }

    // ---- relations ----

    /** @return BelongsTo<Merchant, $this> */
    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class)->withTrashed();
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    /** @return BelongsTo<Address, $this> */
    public function address(): BelongsTo
    {
        return $this->belongsTo(Address::class)->withTrashed();
    }

    /** @return BelongsTo<Zone, $this> */
    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class)->withTrashed();
    }

    /** @return BelongsTo<Driver, $this> */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class)->withTrashed();
    }

    /** @return HasMany<OrderEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(OrderEvent::class)->orderBy('happened_at')->orderBy('id');
    }

    /** @return HasOne<Proof, $this> */
    public function proof(): HasOne
    {
        return $this->hasOne(Proof::class);
    }

    /** @return BelongsTo<DriverSettlement, $this> */
    public function driverSettlement(): BelongsTo
    {
        return $this->belongsTo(DriverSettlement::class);
    }

    /** @return BelongsTo<MerchantSettlement, $this> */
    public function merchantSettlement(): BelongsTo
    {
        return $this->belongsTo(MerchantSettlement::class);
    }

    // ---- money (spec §3; decisions in docs/specs/07-wassel.md "قرارات") ----

    /** Cash the driver must ask the customer for: COD + the fee when the customer pays it. */
    public function amountToCollect(): int
    {
        return $this->cod_amount + ($this->fee_payer === FeePayer::Customer ? $this->delivery_fee : 0);
    }

    /** What the company earns on this order once final: the delivery fee, or the return fee. */
    public function companyCharge(): int
    {
        return match ($this->status) {
            OrderStatus::Delivered => $this->delivery_fee,
            OrderStatus::Returned => $this->return_fee,
            default => 0,
        };
    }

    /**
     * Net owed to the merchant for this order (negative = the merchant owes the company):
     * delivered → COD collected − fee if the merchant pays it; returned → − return fee.
     */
    public function merchantNet(): int
    {
        return match ($this->status) {
            OrderStatus::Delivered => $this->cod_amount - ($this->fee_payer === FeePayer::Merchant ? $this->delivery_fee : 0),
            OrderStatus::Returned => -$this->return_fee,
            default => 0,
        };
    }

    /** When the order became final (delivered / returned). */
    public function finalAt(): ?Carbon
    {
        return $this->delivered_at ?? $this->returned_at;
    }

    public function trackingUrl(): string
    {
        return route('track', $this->tracking_token);
    }

    // ---- scopes ----

    /** Merchants: own orders · drivers: assigned to them · staff: all. */
    public function scopeVisibleTo(Builder $q, User $user): Builder
    {
        if ($user->isStaff()) {
            return $q;
        }
        if ($user->isMerchant()) {
            return $q->where('merchant_id', $user->merchant_id ?? 0);
        }
        if ($user->isDriver()) {
            return $q->where('driver_id', $user->driver?->id ?? 0);
        }

        return $q->whereRaw('1 = 0');
    }

    public function scopeStatus(Builder $q, OrderStatus ...$statuses): Builder
    {
        return $q->whereIn('status', $statuses);
    }
}
