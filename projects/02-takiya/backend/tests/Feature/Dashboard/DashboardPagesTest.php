<?php

use App\Actions\Claims\SyncClaims;
use App\Enums\BatchStatus;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\Settings;
use App\Filament\Resources;
use App\Filament\Widgets;
use App\Models\CookingBatch;
use App\Models\DistributionPoint;
use App\Models\Donor;
use App\Models\InventoryItem;
use App\Models\MealClaim;
use App\Models\PublicReport;
use App\Models\Setting;
use Livewire\Livewire;

beforeEach(function () {
    $this->f = field();
});

it('renders every dashboard page for a kitchen manager', function (string $page) {
    $this->actingAs(kitchen());
    Livewire::test($page)->assertOk();
})->with([
    Dashboard::class,
    Resources\Points\Pages\ManagePoints::class,
    Resources\Households\Pages\ManageHouseholds::class,
    Resources\Batches\Pages\ListCookingBatches::class,
    Resources\Batches\Pages\CreateCookingBatch::class,
    Resources\Inventory\Pages\ManageInventoryItems::class,
    Resources\Movements\Pages\ListInventoryMovements::class,
    Resources\Donors\Pages\ManageDonors::class,
    Resources\Donations\Pages\ManageDonations::class,
    Resources\Conflicts\Pages\ListConflicts::class,
    Resources\Reports\Pages\ManageReports::class,
]);

it('renders the dashboard widgets with today\'s numbers', function () {
    $this->actingAs(kitchen());
    app(SyncClaims::class)->handle($this->f['distributor'], [claimPayload($this->f, $this->f['households'][2])]);

    $n = (int) MealClaim::query()->sum('portions');
    expect($n)->toBeGreaterThan(0);
    Livewire::test(Widgets\ServingLine::class)->assertOk()->assertSee($this->f['point']->name)
        ->assertSee((string) (500 - $n))->assertSee((string) (300 - $n))
        ->assertViewHas('scene', fn ($scene) => $scene['hot'] && $scene['points'] === [[300, 300 - $n]]);
    Livewire::test(Widgets\PendingConflicts::class)->assertOk();
    Livewire::test(Widgets\Portions30Chart::class)->assertOk();
    Livewire::test(Widgets\LowStock::class)->assertOk();
});

it('steps through cooking days only, and an emptied kitchen shows a plain message', function () {
    $this->actingAs(kitchen());
    $old = CookingBatch::factory()->create(['date' => now()->subDays(9)->toDateString(), 'dish' => 'طبق قديم', 'status' => BatchStatus::Closed]);

    Livewire::test(Widgets\ServingLine::class)->assertDontSee('طبق قديم')
        ->call('shift', -1)->assertSee('طبق قديم')->assertSet('day', $old->date->toDateString())
        ->call('shift', -1)->assertSet('day', $old->date->toDateString())
        ->call('shift', 1)->assertSet('day', '')->assertDontSee('طبق قديم');

    CookingBatch::query()->delete();
    Livewire::test(Widgets\ServingLine::class)->assertOk()->assertSee(__('admin.stage.empty'));
});

it('renders batch view and edit pages and the claims relation', function () {
    $this->actingAs(kitchen());
    $id = $this->f['batch']->getKey();
    Livewire::test(Resources\Batches\Pages\ViewCookingBatch::class, ['record' => $id])->assertOk()->assertSee($this->f['point']->name);
    $edit = Livewire::test(Resources\Batches\Pages\EditCookingBatch::class, ['record' => $id])->assertOk();
    expect($edit->get('data.allocations_input'))->toHaveCount(1)->and((float) $edit->get('data.total_cost'))->toBe((float) ($this->f['batch']->total_cost_minor / 100));
    Livewire::test(Resources\Batches\RelationManagers\ClaimsRelationManager::class, [
        'ownerRecord' => $this->f['batch'], 'pageClass' => Resources\Batches\Pages\ViewCookingBatch::class,
    ])->assertOk();
});

it('creates a batch with allocations from the form and converts the cost to agorot', function () {
    $this->actingAs(kitchen());
    $p2 = DistributionPoint::factory()->create();

    Livewire::test(Resources\Batches\Pages\CreateCookingBatch::class)
        ->fillForm([
            'date' => now()->toDateString(), 'dish' => 'طبق اختبار الإنشاء', 'portions_cooked' => 200, 'total_cost' => '850.50',
            'allocations_input' => [['point_id' => $this->f['point']->id, 'portions' => 120], ['point_id' => $p2->id, 'portions' => 80]],
        ])
        ->call('create')->assertHasNoFormErrors();

    $b = CookingBatch::query()->where('dish', 'طبق اختبار الإنشاء')->firstOrFail();
    expect($b->total_cost_minor)->toBe(85050)->and($b->allocations()->sum('portions'))->toBe(200)->and($b->created_by)->not->toBeNull();
});

it('blocks a batch whose allocations exceed the cooked portions', function () {
    $this->actingAs(kitchen());
    Livewire::test(Resources\Batches\Pages\CreateCookingBatch::class)
        ->fillForm(['date' => now()->toDateString(), 'dish' => 'طبق اختبار التجاوز', 'portions_cooked' => 50, 'total_cost' => 0,
            'allocations_input' => [['point_id' => $this->f['point']->id, 'portions' => 80]]])
        ->call('create');

    expect(CookingBatch::query()->where('dish', 'طبق اختبار التجاوز')->exists())->toBeFalse();
});

it('advances and closes a batch from its page', function () {
    $this->actingAs(kitchen());
    Livewire::test(Resources\Batches\Pages\ViewCookingBatch::class, ['record' => $this->f['batch']->getKey()])
        ->callAction('advance');
    expect($this->f['batch']->refresh()->status)->toBe(BatchStatus::Closed)->and($this->f['batch']->cost_per_portion_minor)->not->toBeNull();
});

it('consumes stock for a batch from its page', function () {
    $this->actingAs(kitchen());
    $item = InventoryItem::factory()->create(['quantity' => '50.000']);
    Livewire::test(Resources\Batches\Pages\ViewCookingBatch::class, ['record' => $this->f['batch']->getKey()])
        ->callAction('consume', ['item_id' => $item->id, 'quantity' => '12.5']);
    expect($item->refresh()->quantity)->toBe('37.500');
});

it('prints QR cards for selected households as a PDF download', function () {
    $this->actingAs(kitchen());
    Livewire::test(Resources\Households\Pages\ManageHouseholds::class)
        ->callTableBulkAction('cards', $this->f['households'])
        ->assertFileDownloaded();
});

it('reissues a household QR token', function () {
    $this->actingAs(kitchen());
    $h = $this->f['households'][0];
    $old = $h->qr_token;
    Livewire::test(Resources\Households\Pages\ManageHouseholds::class)->callTableAction('reissue', $h);
    expect($h->refresh()->qr_token)->not->toBe($old)->toStartWith('TK-');
});

it('records an in-kind donation from the dashboard into stock', function () {
    $this->actingAs(kitchen());
    $item = InventoryItem::factory()->create(['quantity' => '0']);
    $donor = Donor::factory()->create();
    Livewire::test(Resources\Donations\Pages\ManageDonations::class)
        ->callAction('create', ['donor_id' => $donor->id, 'type' => 'in_kind', 'item_id' => $item->id, 'quantity' => 30, 'received_at' => now()->toDateString()])
        ->assertHasNoActionErrors();
    expect($item->refresh()->quantity)->toBe('30.000');
});

it('records a cash donation with the ILS snapshot', function () {
    $this->actingAs(kitchen());
    $donor = Donor::factory()->create();
    Livewire::test(Resources\Donations\Pages\ManageDonations::class)
        ->callAction('create', ['donor_id' => $donor->id, 'type' => 'cash', 'amount' => '100', 'currency' => 'USD', 'rate_to_ils' => '3.7', 'received_at' => now()->toDateString()])
        ->assertHasNoActionErrors();
    expect($donor->donations()->first()->amount_ils_minor)->toBe(37000);
});

it('adds a stock purchase through the item movement action', function () {
    $this->actingAs(kitchen());
    $item = InventoryItem::factory()->create(['quantity' => '1.000']);
    Livewire::test(Resources\Inventory\Pages\ManageInventoryItems::class)
        ->callTableAction('movement', $item, ['source' => 'purchase', 'quantity' => 9, 'unit_cost' => '4.5']);
    expect($item->refresh()->quantity)->toBe('10.000')->and($item->movements()->first()->unit_cost_minor)->toBe(450);
});

it('voids a conflict from the Conflicts page with a required note', function () {
    $this->actingAs(kitchen());
    $h = $this->f['households'][0];
    app(SyncClaims::class)->handle($this->f['distributor'], [claimPayload($this->f, $h)]);
    app(SyncClaims::class)->handle($this->f['distributor'], [claimPayload($this->f, $h)]);
    $conflict = MealClaim::query()->where('conflict_flag', true)->first();

    Livewire::test(Resources\Conflicts\Pages\ListConflicts::class)
        ->callTableAction('voided', $conflict, ['note' => ''])->assertHasTableActionErrors(['note']);
    Livewire::test(Resources\Conflicts\Pages\ListConflicts::class)
        ->callTableAction('voided', $conflict, ['note' => 'تسجيل مكرر']);
    expect($conflict->refresh()->conflict_status->value)->toBe('voided');
});

it('restricts users and settings to the admin and validates the portion rule', function () {
    $this->actingAs(kitchen());
    $this->get(Resources\Users\UserResource::getUrl('index'))->assertForbidden();
    $this->get(Settings::getUrl())->assertForbidden();

    $this->actingAs(admin());
    Livewire::test(Resources\Users\Pages\ManageUsers::class)->assertOk();
    Livewire::test(Settings::class)->assertOk()
        ->fillForm(['portion_rules' => '6:2,3:1'])->call('save')->assertHasFormErrors(['portion_rules']);
    Livewire::test(Settings::class)
        ->fillForm(['org_name' => 'تكية الاختبار', 'portion_rules' => '2:1,*:2'])->call('save')->assertHasNoFormErrors();
    expect(Setting::get('portion_rules'))->toBe('2:1,*:2');
});

it('keeps distributors and donors out of the dashboard', function () {
    $this->actingAs($this->f['distributor']);
    $this->get('/admin')->assertForbidden();
});

it('renders the dashboard login page by phone', function () {
    $this->get('/admin/login')->assertOk();
});

it('E2E regression: creates a published public report from the dashboard (no 500) and records its author', function () {
    $this->actingAs($user = kitchen());
    Livewire::test(Resources\Reports\Pages\ManageReports::class)
        ->callAction('create', ['title' => 'تقرير اليوم', 'period_from' => now()->toDateString(), 'period_to' => now()->toDateString(), 'is_published' => true])
        ->assertHasNoActionErrors();

    $report = PublicReport::query()->where('title', 'تقرير اليوم')->firstOrFail();
    expect($report->created_by)->toBe($user->id)->and($report->is_published)->toBeTrue()->and($report->token)->not->toBeEmpty();
});

it('E2E regression: the void-conflict action is not labelled like the modal cancel button', function () {
    app()->setLocale('ar');
    expect(__('admin.actions.conflict_voided'))->not->toBe(__('filament-actions::modal.actions.cancel.label'));
});
