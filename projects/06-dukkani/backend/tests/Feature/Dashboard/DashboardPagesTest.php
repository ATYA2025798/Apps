<?php

use App\Actions\Sales\RecordSale;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\Reports;
use App\Filament\Pages\ShopSettings;
use App\Filament\Resources;
use App\Filament\Widgets;
use App\Models\LedgerEntry;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

beforeEach(function () {
    $this->s = store();
    app(RecordSale::class)->handle($this->s['cashier'], salePayload([[$this->s['milk'], 2]], ['payment_method' => 'debt', 'customer_id' => $this->s['customer']->id]));
    $this->actingAs($this->s['owner']);
});

it('renders every dashboard page for the owner', function (string $page) {
    Livewire::test($page)->assertOk();
})->with([
    Dashboard::class,
    Reports::class,
    ShopSettings::class,
    Resources\Products\Pages\ManageProducts::class,
    Resources\Categories\Pages\ManageCategories::class,
    Resources\Suppliers\Pages\ManageSuppliers::class,
    Resources\Purchases\Pages\ListPurchases::class,
    Resources\Purchases\Pages\CreatePurchase::class,
    Resources\Customers\Pages\ListCustomers::class,
    Resources\Sales\Pages\ListSales::class,
    Resources\CashSessions\Pages\ListCashSessions::class,
    Resources\StockMovements\Pages\ListStockMovements::class,
    Resources\ExchangeRates\Pages\ManageExchangeRates::class,
    Resources\Users\Pages\ManageUsers::class,
]);

it('renders the widgets with today\'s numbers', function () {
    Livewire::test(Widgets\TodayStats::class)->assertOk()->assertSee('13.00');
    Livewire::test(Widgets\Sales30Chart::class)->assertOk();
    Livewire::test(Widgets\TopProducts::class)->assertOk()->assertSee('حليب');
    Livewire::test(Widgets\LowStock::class)->assertOk()->assertSee('صابون');
});

it('shows only the owner\'s own shop data in lists', function () {
    $other = store();
    Livewire::test(Resources\Products\Pages\ManageProducts::class)
        ->assertCanSeeTableRecords([$this->s['milk']])->assertCanNotSeeTableRecords([$other['milk']]);
    Livewire::test(Resources\Customers\Pages\ListCustomers::class)
        ->assertCanSeeTableRecords([$this->s['customer']])->assertCanNotSeeTableRecords([$other['customer']]);
});

it('keeps cashiers out of the dashboard', function () {
    $this->actingAs($this->s['cashier'])->get('/admin')->assertForbidden();
});

it('creates a product in agorot/thousandths and logs the opening stock', function () {
    Livewire::test(Resources\Products\Pages\ManageProducts::class)
        ->callAction('create', data: ['name' => 'جبنة', 'barcode' => '2000000000008', 'unit' => 'piece', 'price_minor' => '12.5', 'cost_minor' => '9', 'stock_milli' => '10', 'low_stock_milli' => '2'])
        ->assertHasNoActionErrors();
    $p = Product::where('name', 'جبنة')->first();
    expect($p->shop_id)->toBe($this->s['shop']->id)->and($p->price_minor)->toBe(1250)->and($p->stock_milli)->toBe(10_000)
        ->and($p->movements()->sum('qty_milli'))->toBe(10_000);
});

it('rejects a product with an invalid EAN-13 check digit', function () {
    Livewire::test(Resources\Products\Pages\ManageProducts::class)
        ->callAction('create', data: ['name' => 'خطأ', 'barcode' => '2000000000009', 'unit' => 'piece', 'price_minor' => '1'])
        ->assertHasActionErrors(['barcode']);
});

it('records a purchase from the form and updates average cost', function () {
    Livewire::test(Resources\Purchases\Pages\CreatePurchase::class)
        ->fillForm(['purchased_on' => now()->toDateString(), 'items' => [['product_id' => $this->s['milk']->id, 'qty' => '18', 'unit_cost' => '6']]])
        ->call('create')->assertHasNoFormErrors();
    expect(Purchase::first()->total_minor)->toBe(10_800)
        ->and($this->s['milk']->fresh()->cost_minor)->toBe(550); // (18×5 + 18×6)/36
});

it('records a payment and an adjustment from the customer page and reverses an entry', function () {
    $c = $this->s['customer'];
    Livewire::test(Resources\Customers\Pages\ViewCustomer::class, ['record' => $c->id])
        ->callAction('payment', data: ['currency' => 'ILS', 'amount' => '5'])->assertHasNoActionErrors()
        ->callAction('adjustment', data: ['direction' => 'sub', 'amount' => '1', 'note' => 'خصم'])->assertHasNoActionErrors();
    expect($c->balanceMinor())->toBe(1300 - 500 - 100);

    $entry = LedgerEntry::where('type', 'adjustment')->first();
    Livewire::test(Resources\Customers\RelationManagers\LedgerEntriesRelationManager::class, [
        'ownerRecord' => $c, 'pageClass' => Resources\Customers\Pages\ViewCustomer::class,
    ])->assertOk()->callAction(TestAction::make('reverse')->table($entry), data: ['reason' => 'خطأ'])->assertHasNoActionErrors();
    expect($c->balanceMinor())->toBe(800);
});

it('lets the owner review an offline over-limit sale', function () {
    $this->s['customer']->update(['credit_limit_minor' => 100]);
    $sale = app(RecordSale::class)->handle($this->s['cashier'], salePayload([[$this->s['milk'], 1]], ['payment_method' => 'debt', 'customer_id' => $this->s['customer']->id, 'created_offline' => true]))['sale'];
    Livewire::test(Widgets\NeedsReview::class)->assertOk()->assertSee($sale->number);
    Livewire::test(Resources\Sales\Pages\ViewSale::class, ['record' => $sale->id])->assertOk()->assertActionVisible('review')->callAction('review')->assertHasNoActionErrors();
    expect(Sale::needsReview()->count())->toBe(0)->and($sale->fresh()->reviewed_by)->toBe($this->s['owner']->id);
});

it('saves shop settings and a new owner PIN', function () {
    Livewire::test(ShopSettings::class)->fillForm(['name' => 'بقالة جديدة', 'pin' => '4321'])->call('save')->assertHasNoFormErrors();
    $shop = $this->s['shop']->fresh();
    expect($shop->name)->toBe('بقالة جديدة')->and($shop->checkOwnerPin('4321'))->toBeTrue()->and($shop->checkOwnerPin('1234'))->toBeFalse();
});

it('shows report figures for the chosen period', function () {
    Livewire::test(Reports::class)->assertSee('13.00')->call('thisMonth')->assertOk()->call('lastMonth')->assertOk();
});

it('labels the purchase items "add" button in Arabic (no raw field name)', function () {
    $html = $this->get('/admin/purchases/create')->assertOk()->getContent();
    expect($html)->toContain('إضافة صنف')->not->toContain('إضافة إلى items');
});

it('labels the purchase items repeater itself in Arabic (validation messages, no "items")', function () {
    $page = Livewire::test(Resources\Purchases\Pages\CreatePurchase::class)
        ->fillForm(['items' => []])->call('create')
        ->assertHasFormErrors(['items']);
    $message = $page->errors()->first('data.items');
    expect($message)->toContain('الأصناف')->not->toContain('items');
});

it('shows an Arabic empty state on the customer statement (no class-name fallback)', function () {
    $fresh = customer($this->s['shop'], ['name' => 'زبون بلا قيود']);
    Livewire::test(Resources\Customers\RelationManagers\LedgerEntriesRelationManager::class, [
        'ownerRecord' => $fresh, 'pageClass' => Resources\Customers\Pages\ViewCustomer::class,
    ])->assertOk()
        ->assertSee('لا توجد قيود في كشف الحساب بعد')
        ->assertDontSee('ledger entries');
});
