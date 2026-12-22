<?php

namespace App\Actions\Sales;

use App\Actions\Cash\CorrectClosedSession;
use App\Actions\Cash\CurrentSession;
use App\Actions\Ledger\AppendEntry;
use App\Enums\Currency;
use App\Enums\LedgerType;
use App\Enums\LimitOverride;
use App\Enums\PaymentMethod;
use App\Enums\StockReason;
use App\Exceptions\BusinessRuleException;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Models\User;
use App\Support\Money;
use App\Support\Qty;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Records one receipt (from the app, online or synced later). Business rules:
 * - idempotent on client_uuid (a re-sent sale returns the stored one, never a second copy);
 * - totals are recomputed server-side from the lines the cashier charged; cost is the product's
 *   average purchase cost at recording time (profit = Σ (price − cost) × qty);
 * - debt goes to the customer's ledger as a `debt` entry linked to the sale;
 * - debt that takes the balance over the customer's credit limit needs the owner: the owner himself,
 *   or a cashier with the owner's PIN. Online without a valid PIN → rejected (422). Offline sales are
 *   accepted (the goods already left the shop) but flagged `unverified` for the owner's review.
 */
class RecordSale
{
    public function __construct(private AppendEntry $ledger, private CurrentSession $session, private CorrectClosedSession $correct) {}

    /**
     * @param  array<string, mixed>  $data  validated payload (see SaleRequestRules)
     * @return array{sale: Sale, duplicate: bool}
     */
    public function handle(User $cashier, array $data): array
    {
        $existing = Sale::query()->where('client_uuid', $data['client_uuid'])->first();
        if ($existing) {
            if ($existing->shop_id !== $cashier->shop_id) {
                throw new BusinessRuleException(__('dukkani.errors.uuid_conflict'), 'client_uuid');
            }

            return ['sale' => $existing, 'duplicate' => true];
        }

        return DB::transaction(fn () => ['sale' => $this->create($cashier, $data), 'duplicate' => false]);
    }

    /** @param array<string, mixed> $data */
    private function create(User $cashier, array $data): Sale
    {
        $shopId = $cashier->shop_id;
        $offline = (bool) ($data['created_offline'] ?? false);
        $method = PaymentMethod::from($data['payment_method']);

        // ---- lines ----
        $productIds = collect($data['items'])->pluck('product_id')->unique();
        $products = Product::withTrashed()->where('shop_id', $shopId)->whereIn('id', $productIds)->get()->keyBy('id');
        $lines = [];
        $subtotal = 0;
        $cost = 0;
        foreach ($data['items'] as $i => $item) {
            $product = $products->get($item['product_id']);
            if (! $product) {
                throw new BusinessRuleException(__('dukkani.errors.unknown_product'), "items.$i.product_id");
            }
            $qty = Qty::toMilli((string) $item['qty']);
            if ($qty <= 0) {
                throw new BusinessRuleException(__('dukkani.errors.qty_positive'), "items.$i.qty");
            }
            if (! $product->sold_by_weight && $qty % 1000 !== 0) {
                throw new BusinessRuleException(__('dukkani.errors.qty_whole'), "items.$i.qty");
            }
            $price = (int) $item['unit_price_minor'];
            $lineTotal = Money::lineTotal($qty, $price);
            $lineCost = Money::lineTotal($qty, $product->cost_minor);
            $subtotal += $lineTotal;
            $cost += $lineCost;
            $lines[] = [
                'product' => $product, 'qty' => $qty, 'price' => $price, 'unit_cost' => $product->cost_minor,
                'total' => $lineTotal, 'cost' => $lineCost,
            ];
        }

        $discount = (int) ($data['discount_minor'] ?? 0);
        if ($discount < 0 || $discount > $subtotal) {
            throw new BusinessRuleException(__('dukkani.errors.bad_discount'), 'discount_minor');
        }
        $total = $subtotal - $discount;

        // ---- payment split ----
        [$cash, $app, $debt] = match ($method) {
            PaymentMethod::Cash => [$total, 0, 0],
            PaymentMethod::App => [0, $total, 0],
            PaymentMethod::Debt => [0, 0, $total],
            PaymentMethod::Mixed => $this->mixed($total, (int) ($data['paid_cash_minor'] ?? 0), (int) ($data['paid_app_minor'] ?? 0)),
        };

        $currency = Currency::from($data['currency'] ?? 'ILS');
        $rate = $currency === Currency::ILS ? '1' : (string) ($data['exchange_rate'] ?? '');
        if ($currency !== Currency::ILS && ($rate === '' || Money::decimalToMicro($rate) <= 0)) {
            throw new BusinessRuleException(__('dukkani.errors.rate_required'), 'exchange_rate');
        }

        // ---- customer + credit limit ----
        $customer = $this->customer($shopId, $data);
        if ($debt > 0 && ! $customer) {
            throw new BusinessRuleException(__('dukkani.errors.debt_needs_customer'), 'customer_id');
        }
        $override = LimitOverride::None;
        if ($debt > 0 && $customer->credit_limit_minor !== null) {
            $after = $customer->balanceMinor() + $debt;
            if ($after > $customer->credit_limit_minor) {
                $override = match (true) {
                    $cashier->isOwner() => LimitOverride::Owner,
                    $cashier->shop->checkOwnerPin($data['owner_pin'] ?? null) => LimitOverride::Pin,
                    $offline => LimitOverride::Unverified,
                    default => throw new BusinessRuleException(__('dukkani.errors.over_limit', [
                        'limit' => Money::format($customer->credit_limit_minor),
                        'after' => Money::format($after),
                    ]), 'owner_pin'),
                };
            }
        }

        $soldAt = isset($data['sold_at']) ? Carbon::parse($data['sold_at'])->utc() : now();
        if ($soldAt->isAfter(now()->addMinutes(10))) {
            $soldAt = now(); // device clock ahead: never store a sale in the future
        }
        $session = $this->session->at($cashier, $soldAt);

        $sale = Sale::query()->create([
            'shop_id' => $shopId,
            'cashier_id' => $cashier->id,
            'customer_id' => $customer?->id,
            'cash_session_id' => $session?->id,
            'subtotal_minor' => $subtotal,
            'discount_minor' => $discount,
            'total_minor' => $total,
            'cost_minor' => $cost,
            'payment_method' => $method,
            'paid_cash_minor' => $cash,
            'paid_app_minor' => $app,
            'debt_minor' => $debt,
            'currency' => $currency,
            'exchange_rate' => $rate,
            'cash_foreign_minor' => $currency === Currency::ILS ? null : ($data['cash_foreign_minor'] ?? null),
            'limit_override' => $override,
            'client_uuid' => $data['client_uuid'],
            'created_offline' => $offline,
            'sold_at' => $soldAt,
        ]);
        $sale->update(['number' => 'S'.str_pad((string) $sale->id, 6, '0', STR_PAD_LEFT)]);

        foreach ($lines as $l) {
            $sale->items()->create([
                'product_id' => $l['product']->id,
                'name' => $l['product']->name,
                'qty_milli' => $l['qty'],
                'unit_price_minor' => $l['price'],
                'unit_cost_minor' => $l['unit_cost'],
                'line_total_minor' => $l['total'],
                'line_cost_minor' => $l['cost'],
            ]);
            Product::withTrashed()->whereKey($l['product']->id)->decrement('stock_milli', $l['qty']);
            StockMovement::query()->create([
                'shop_id' => $shopId, 'product_id' => $l['product']->id, 'qty_milli' => -$l['qty'],
                'reason' => StockReason::Sale, 'sale_id' => $sale->id, 'user_id' => $cashier->id,
            ]);
        }

        if ($debt > 0) {
            $this->ledger->handle($customer, LedgerType::Debt, $debt, $cashier, [
                'sale_id' => $sale->id,
                'occurred_at' => $soldAt,
                'note' => $sale->number,
            ]);
        }

        $this->correct->handle($session);

        return $sale->refresh();
    }

    /** @return array{0: int, 1: int, 2: int} */
    private function mixed(int $total, int $cash, int $app): array
    {
        if ($cash < 0 || $app < 0 || $cash + $app > $total) {
            throw new BusinessRuleException(__('dukkani.errors.bad_split'), 'paid_cash_minor');
        }

        return [$cash, $app, $total - $cash - $app];
    }

    /** @param array<string, mixed> $data */
    private function customer(int $shopId, array $data): ?Customer
    {
        $q = Customer::withTrashed()->where('shop_id', $shopId);
        if (! empty($data['customer_id'])) {
            $c = $q->whereKey($data['customer_id'])->first();
        } elseif (! empty($data['customer_client_uuid'])) {
            $c = $q->where('client_uuid', $data['customer_client_uuid'])->first();
        } else {
            return null;
        }
        if (! $c) {
            throw new BusinessRuleException(__('dukkani.errors.unknown_customer'), 'customer_id');
        }

        return $c;
    }
}
