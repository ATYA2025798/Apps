<?php

namespace App\Actions\Settlements;

use App\Enums\DriverSettlementStatus;
use App\Enums\MerchantSettlementStatus;
use App\Enums\OrderStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Merchant;
use App\Models\MerchantSettlement;
use App\Models\Order;
use App\Models\User;
use App\Support\Clock;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * What the company owes a merchant for a period (spec §2 merchant_settlements):
 * Σ COD of delivered orders − Σ fees the merchant pays − Σ return fees.
 * Only orders whose cash is already with the company (their driver settlement is closed) and that are not in
 * another merchant settlement are included. An order finished before the period whose cash arrived during it is
 * included too: its own period was settled before the driver handed the cash over, so no other period would pay it.
 */
class CreateMerchantSettlement
{
    public function handle(Merchant $merchant, string $from, string $to, ?User $actor = null): MerchantSettlement
    {
        if ($from > $to) {
            throw new BusinessRuleException(__('wassel.errors.period_invalid'), 'period_from');
        }

        return DB::transaction(function () use ($merchant, $from, $to, $actor) {
            $orders = self::eligible($merchant, $from, $to)->lockForUpdate()->get();
            if ($orders->isEmpty()) {
                throw new BusinessRuleException(__('wassel.errors.nothing_to_settle'), 'period_from');
            }
            $t = self::totals($orders->all());

            $s = new MerchantSettlement(['merchant_id' => $merchant->id, 'period_from' => $from, 'period_to' => $to]);
            $s->forceFill([
                'status' => MerchantSettlementStatus::Pending,
                'orders_count' => $t['orders'],
                'cod_collected' => $t['cod'],
                'fees_deducted' => $t['fees'],
                'return_fees' => $t['return_fees'],
                'payable' => $t['payable'],
                'created_by' => $actor?->id,
            ])->save();
            Order::query()->whereKey($orders->modelKeys())->update(['merchant_settlement_id' => $s->id]);

            return $s;
        });
    }

    /** @return Builder<Order> */
    public static function eligible(Merchant $merchant, string $from, string $to): Builder
    {
        $start = Clock::at($from, '00:00');
        $end = Clock::at($to, '00:00')->addDay();

        return self::unsettledBefore($merchant, $end)
            ->where(fn (Builder $q) => $q
                ->where(fn (Builder $d) => $d->where('status', OrderStatus::Delivered)->where('delivered_at', '>=', $start))
                ->orWhere(fn (Builder $r) => $r->where('status', OrderStatus::Returned)->where('returned_at', '>=', $start))
                ->orWhereHas('driverSettlement', fn (Builder $s) => $s->where('closed_at', '>=', $start)));
    }

    /**
     * Orders older than the period that no settlement ever paid (the chosen dates skipped them).
     *
     * @return Builder<Order>
     */
    public static function leftBehind(Merchant $merchant, string $from): Builder
    {
        return self::unsettledBefore($merchant, Clock::at($from, '00:00'));
    }

    /** @return Builder<Order> finished before $end, cash with the company, not in a merchant settlement */
    private static function unsettledBefore(Merchant $merchant, CarbonImmutable $end): Builder
    {
        return Order::query()
            ->where('merchant_id', $merchant->id)
            ->whereNull('merchant_settlement_id')
            ->where(fn (Builder $q) => $q
                ->where(fn (Builder $d) => $d->where('status', OrderStatus::Delivered)->where('delivered_at', '<', $end))
                ->orWhere(fn (Builder $r) => $r->where('status', OrderStatus::Returned)->where('returned_at', '<', $end)))
            ->whereHas('driverSettlement', fn (Builder $s) => $s->where('status', DriverSettlementStatus::Closed));
    }

    /**
     * @param  list<Order>  $orders
     * @return array{orders: int, cod: int, fees: int, return_fees: int, payable: int}
     */
    public static function totals(array $orders): array
    {
        $t = ['orders' => 0, 'cod' => 0, 'fees' => 0, 'return_fees' => 0, 'payable' => 0];
        foreach ($orders as $o) {
            if ($o->status === OrderStatus::Delivered) {
                $t['cod'] += $o->cod_amount;
                $t['fees'] += $o->fee_payer->value === 'merchant' ? $o->delivery_fee : 0;
            } elseif ($o->status === OrderStatus::Returned) {
                $t['return_fees'] += $o->return_fee;
            } else {
                continue;
            }
            $t['orders']++;
            $t['payable'] += $o->merchantNet();
        }

        return $t;
    }
}
