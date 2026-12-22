<?php

use App\Actions\Dispense\RecordDispense;
use App\Actions\Exchange\CreateOffer;
use App\Actions\Exchange\TransferFlow;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\ExpiryReportPage;
use App\Filament\Pages\Settings;
use App\Filament\Pages\UnmetDemandPage;
use App\Filament\Resources;
use App\Filament\Widgets;
use App\Models\Batch;
use App\Models\Dispense;
use App\Models\ExchangeOffer;
use App\Models\Medicine;
use App\Models\Setting;
use App\Models\StockConflict;
use App\Models\User;
use App\Support\Clock;
use Filament\Actions\Testing\TestAction;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

beforeEach(function () {
    $this->n = network();
    $this->bA = receive($this->n['pharmA'], $this->n['panadolish'], 12, 50, ['batch_no' => 'AAA-1']);
    $this->bB = receive($this->n['pharmB'], $this->n['amox'], 12, 200, ['batch_no' => 'BBB-1']);
    app(RecordDispense::class)->handle($this->n['pharmA'], dispensePayload([[$this->n['panadolish'], 2]]));
    app(RecordDispense::class)->handle($this->n['pharmA'], dispensePayload([[$this->n['panadolish'], 20]], ['created_offline' => true]));
    $this->bA->refresh();
});

$pages = [
    Dashboard::class, ExpiryReportPage::class, UnmetDemandPage::class, Settings::class,
    Resources\Pharmacies\Pages\ManagePharmacies::class,
    Resources\Medicines\Pages\ManageMedicines::class,
    Resources\ActiveIngredients\Pages\ManageActiveIngredients::class,
    Resources\Batches\Pages\ListBatches::class,
    Resources\StockMovements\Pages\ListStockMovements::class,
    Resources\Dispenses\Pages\ListDispenses::class,
    Resources\StockConflicts\Pages\ListStockConflicts::class,
    Resources\ExchangeOffers\Pages\ListExchangeOffers::class,
    Resources\Transfers\Pages\ListTransferRequests::class,
    Resources\Users\Pages\ManageUsers::class,
];

it('renders every dashboard page for the network admin', function (string $page) {
    $this->actingAs($this->n['admin']);
    Livewire::test($page)->assertOk();
})->with($pages);

it('renders every dashboard page for a pharmacy owner', function (string $page) {
    $this->actingAs($this->n['ownerA']);
    Livewire::test($page)->assertOk();
})->with($pages);

it('renders the widgets', function () {
    $this->actingAs($this->n['ownerA']);
    Livewire::test(Widgets\ExpiryCalendar::class)->assertOk()->assertSee('data-scene-state', false);
    Livewire::test(Widgets\NetworkStats::class)->assertOk()->assertSee('30.00'); // 2 × 15 ₪ today (online)
    Livewire::test(Widgets\Sales30Chart::class)->assertOk();
    Livewire::test(Widgets\UnmetDemandTable::class)->assertOk();
    Livewire::test(Widgets\ExpiringSoon::class)->assertOk();
    Livewire::test(Widgets\PendingTransfers::class)->assertOk();
});

it('shows an owner only their own pharmacy\'s rows; the admin sees all', function () {
    $this->actingAs($this->n['ownerA']);
    $this->bA->update(['quantity' => 3]); // keep it in the default "in stock" filter
    Livewire::test(Resources\Batches\Pages\ListBatches::class)->assertCanSeeTableRecords([$this->bA])->assertCanNotSeeTableRecords([$this->bB]);
    Livewire::test(Resources\Pharmacies\Pages\ManagePharmacies::class)->assertCanSeeTableRecords([$this->n['a']])->assertCanNotSeeTableRecords([$this->n['b']]);
    Livewire::test(Resources\Users\Pages\ManageUsers::class)->assertCanSeeTableRecords([$this->n['pharmA']])->assertCanNotSeeTableRecords([$this->n['pharmB'], $this->n['ownerA']]);

    $this->actingAs($this->n['admin']);
    Livewire::test(Resources\Batches\Pages\ListBatches::class)->assertCanSeeTableRecords([$this->bA, $this->bB]);
});

it('keeps pharmacists and patients out of the dashboard', function () {
    $this->actingAs($this->n['pharmA'])->get('/admin')->assertForbidden();
    $this->actingAs($this->n['patient'])->get('/admin')->assertForbidden();
});

it('receives goods from the dashboard in shekels (stored in agorot)', function () {
    $this->actingAs($this->n['ownerA']);
    Livewire::test(Resources\Batches\Pages\ListBatches::class)
        ->callAction('receive', data: ['medicine_id' => $this->n['amox']->id, 'batch_no' => 'DASH-1', 'expiry_date' => Clock::today()->addYear()->toDateString(),
            'quantity' => 15, 'purchase_price_minor' => '9.5', 'sale_price_minor' => '12'])
        ->assertHasNoActionErrors();
    $b = Batch::where('batch_no', 'DASH-1')->sole();
    expect($b->pharmacy_id)->toBe($this->n['a']->id)->and($b->quantity)->toBe(15)->and($b->purchase_price_minor)->toBe(950)->and($b->sale_price_minor)->toBe(1200);
});

it('adjusts a batch and offers it for exchange from the batch list', function () {
    $this->actingAs($this->n['ownerA']);
    $b = receive($this->n['pharmA'], $this->n['amox'], 10, 120, ['batch_no' => 'OFF-1']);
    Livewire::test(Resources\Batches\Pages\ListBatches::class)
        ->callAction(TestAction::make('adjust')->table($b), data: ['type' => 'adjust', 'delta' => -1, 'reason' => 'تالف'])
        ->assertHasNoActionErrors()
        ->callAction(TestAction::make('offer')->table($b), data: ['quantity' => 5, 'price_minor' => '8', 'reason' => 'surplus'])
        ->assertHasNoActionErrors();
    expect($b->fresh()->quantity)->toBe(9)->and(ExchangeOffer::where('batch_id', $b->id)->sole()->quantity)->toBe(5);
});

it('lets the owner accept a transfer request from the transfers list', function () {
    $offer = app(CreateOffer::class)->handle($this->n['ownerB'], ['batch_id' => $this->bB->id, 'quantity' => 6, 'price_minor' => 500, 'reason' => 'surplus']);
    $t = app(TransferFlow::class)->request($this->n['ownerA'], $offer, 2);
    $this->actingAs($this->n['ownerB']);
    Livewire::test(Resources\Transfers\Pages\ListTransferRequests::class)
        ->assertActionHidden(TestAction::make('receive')->table($t))
        ->callAction(TestAction::make('accept')->table($t))->assertHasNoActionErrors();
    expect($t->fresh()->status->value)->toBe('accepted');
});

it('resolves a stock conflict from the conflicts list', function () {
    $this->actingAs($this->n['ownerA']);
    $c = StockConflict::sole();
    Livewire::test(Resources\StockConflicts\Pages\ListStockConflicts::class)
        ->assertCanSeeTableRecords([$c])
        ->callAction(TestAction::make('resolve')->table($c), data: ['note' => 'جرد يدوي'])->assertHasNoActionErrors();
    expect($c->fresh()->resolved_at)->not->toBeNull();
});

it('imports the catalog from CSV (admin)', function () {
    $this->actingAs($this->n['admin']);
    $csv = "name_ar,name_en,active_ingredient,active_ingredient_ar,strength,form,pack_size,barcode,prescription_only,is_chronic\n"
        ."ميتاكس,Metax,Metformin,ميتفورمين,850 mg,tablet,30 قرص,2000000000123,1,1\n"
        ."سيفاليكس معدل,Sifalex,Paracetamol,,500 mg,tablet,24 قرص,2000000000017,0,0\n"
        ."خطأ,Bad,Something,,1 mg,potion,,,0,0\n";
    $file = UploadedFile::fake()->createWithContent('meds.csv', $csv);
    Livewire::test(Resources\Medicines\Pages\ManageMedicines::class)->callAction('import', data: ['file' => $file])->assertHasNoActionErrors();
    expect(Medicine::where('barcode', '2000000000123')->sole()->is_chronic)->toBeTrue()
        ->and(Medicine::where('barcode', '2000000000017')->sole()->name_ar)->toBe('سيفاليكس معدل')
        ->and(Medicine::where('name_en', 'Bad')->exists())->toBeFalse();
});

it('lets an owner add a pharmacist only to their own pharmacy', function () {
    $this->actingAs($this->n['ownerA']);
    Livewire::test(Resources\Users\Pages\ManageUsers::class)
        ->callAction('create', data: ['name' => 'صيدلي جديد', 'phone' => '0599000111', 'password' => 'secret123', 'is_active' => true])
        ->assertHasNoActionErrors();
    $u = User::where('phone', '0599000111')->sole();
    expect($u->pharmacy_id)->toBe($this->n['a']->id)->and($u->isPharmacist())->toBeTrue()->and($u->isOwner())->toBeFalse();
});

it('saves network settings (admin) and the pharmacy profile (owner)', function () {
    $this->actingAs($this->n['admin']);
    Livewire::test(Settings::class)->fillForm(['network_name' => 'شبكة تجريبية', 'default_radius_km' => 7, 'invoice_footer' => 'سلامتك'])->call('save')->assertHasNoFormErrors();
    expect(Setting::get('default_radius_km'))->toBe('7');

    $this->actingAs($this->n['ownerA']);
    Livewire::test(Settings::class)->fillForm(['public_listing' => false, 'working_hours' => '24 ساعة'])->call('save')->assertHasNoFormErrors();
    expect($this->n['a']->fresh()->public_listing)->toBeFalse();
});

it('downloads an Arabic PDF invoice for own dispenses only', function () {
    $d = Dispense::query()->orderBy('id')->first();
    $res = $this->actingAs($this->n['ownerA'])->get(route('exports.invoice', $d))->assertOk();
    expect($res->headers->get('Content-Type'))->toBe('application/pdf')->and(substr($res->getContent(), 0, 4))->toBe('%PDF');
    $this->actingAs($this->n['ownerB'])->get(route('exports.invoice', $d))->assertForbidden();
});

it('shows the expiry report value for the owner', function () {
    receive($this->n['pharmA'], $this->n['amox'], 5, 60, ['batch_no' => 'AAA-2']);
    receive($this->n['pharmB'], $this->n['amox'], 5, 60, ['batch_no' => 'BBB-2']);
    $this->actingAs($this->n['ownerA']);
    Livewire::test(ExpiryReportPage::class)->assertOk()->assertSee('AAA-2')->assertDontSee('BBB-2');
});
