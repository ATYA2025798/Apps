<?php

use App\Actions\Sales\RecordSale;
use App\Models\StockMovement;

beforeEach(fn () => $this->s = store());

it('gives the owner the daily report: sales, profit, payment split, debts, top products, low stock', function () {
    app(RecordSale::class)->handle($this->s['cashier'], salePayload([[$this->s['milk'], 2]]));
    app(RecordSale::class)->handle($this->s['cashier'], salePayload([[$this->s['rice'], '2']], ['payment_method' => 'debt', 'customer_id' => $this->s['customer']->id]));

    $r = $this->actingAs($this->s['owner'], 'sanctum')->getJson('/api/v1/reports/daily')->assertOk();
    expect($r->json('summary.sales_count'))->toBe(2)
        ->and($r->json('summary.revenue_minor'))->toBe(1300 + 1600)
        ->and($r->json('summary.profit_minor'))->toBe((1300 - 1000) + (1600 - 1300))
        ->and($r->json('summary.cash_minor'))->toBe(1300)
        ->and($r->json('summary.debt_minor'))->toBe(1600)
        ->and($r->json('outstanding_debt_minor'))->toBe(1600)
        ->and($r->json('top_products.0.name'))->toBe('أرز')
        ->and(collect($r->json('low_stock'))->pluck('name'))->toContain('صابون');
});

it('keeps profit reports away from cashiers (403)', function () {
    $this->actingAs($this->s['cashier'], 'sanctum')->getJson('/api/v1/reports/daily')->assertForbidden();
});

it('lets the owner adjust stock from the app but not a cashier', function () {
    $this->actingAs($this->s['cashier'], 'sanctum')
        ->postJson("/api/v1/products/{$this->s['milk']->id}/stock-adjustments", ['reason' => 'damage', 'qty' => '1'])->assertForbidden();
    $this->actingAs($this->s['owner'], 'sanctum')
        ->postJson("/api/v1/products/{$this->s['milk']->id}/stock-adjustments", ['reason' => 'damage', 'qty' => '1', 'note' => 'كسر'])
        ->assertCreated()->assertJsonPath('product.stock', '19.000');
    expect(StockMovement::where('reason', 'damage')->count())->toBe(1);
});

it('opens and closes a cash session through the API', function () {
    $this->actingAs($this->s['cashier'], 'sanctum');
    $this->getJson('/api/v1/cash-sessions/current')->assertOk()->assertJsonPath('session', null);
    $this->postJson('/api/v1/cash-sessions/open', ['opening_minor' => 10_000])->assertCreated()->assertJsonPath('session.opening_minor', 10_000);
    $this->postJson('/api/v1/cash-sessions/open', ['opening_minor' => 10_000])->assertStatus(422);
    $this->postJson('/api/v1/sales/batch', ['sales' => [salePayload([[$this->s['milk'], 2]])]]);
    $this->getJson('/api/v1/cash-sessions/current')->assertJsonPath('session.expected_minor', 11_300)->assertJsonPath('session.sales_count', 1);
    $this->postJson('/api/v1/cash-sessions/close', ['counted_minor' => 11_000])->assertOk()
        ->assertJsonPath('session.difference_minor', -300);
});
