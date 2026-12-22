<?php

use App\Actions\Collection\CloseSession;
use App\Actions\Ledger\RecordPayment;
use App\Enums\BillingType;
use App\Enums\PaymentMethod;
use App\Enums\PeriodStatus;
use App\Enums\ReadingFlag;
use App\Enums\ServiceOrderStatus;
use App\Filament\Pages\Reports;
use App\Filament\Pages\Settings;
use App\Filament\Resources;
use App\Filament\Widgets;
use App\Filament\Widgets\WeeklyBillingChart;
use App\Models\Bill;
use App\Models\BillingPeriod;
use App\Models\Payment;
use App\Models\ServiceOrder;
use App\Models\Setting;
use App\Models\Subscriber;
use App\Models\Tariff;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Pages\Dashboard;
use Livewire\Livewire;

beforeEach(function () {
    $this->admin = admin();
    $this->collector = collector();
    $this->line = line($this->collector);
    tariff(BillingType::Metered, 2500);
    $this->sub = subscriber($this->line);
    reading($this->sub, 1020, daysAgo(10));
    reading($this->sub, 1200, daysAgo(3)); // anomaly_high (180 > 3×20)
    $this->period = period(7);
    issue($this->period);
    app(RecordPayment::class)->handle($this->sub, 1000, PaymentMethod::Cash, $this->collector);
    $this->actingAs($this->admin);
});

it('renders every dashboard page for the owner', function (string $page) {
    Livewire::test($page)->assertOk();
})->with([
    Dashboard::class,
    Reports::class,
    Settings::class,
    Resources\PowerSources\Pages\ManagePowerSources::class,
    Resources\Lines\Pages\ManageLines::class,
    Resources\Subscribers\Pages\ListSubscribers::class,
    Resources\Subscribers\Pages\CreateSubscriber::class,
    Resources\Meters\Pages\ListMeters::class,
    Resources\Tariffs\Pages\ManageTariffs::class,
    Resources\MeterReadings\Pages\ListMeterReadings::class,
    Resources\BillingPeriods\Pages\ManageBillingPeriods::class,
    Resources\Bills\Pages\ListBills::class,
    Resources\Payments\Pages\ListPayments::class,
    Resources\ServiceOrders\Pages\ListServiceOrders::class,
    Resources\CollectionSessions\Pages\ListCollectionSessions::class,
    Resources\FuelLogs\Pages\ManageFuelLogs::class,
    Resources\Expenses\Pages\ManageExpenses::class,
    Resources\Schedules\Pages\ManageSchedules::class,
    Resources\Announcements\Pages\ManageAnnouncements::class,
    Resources\Users\Pages\ManageUsers::class,
]);

it('renders the subscriber view and edit pages with relation managers', function () {
    Livewire::test(Resources\Subscribers\Pages\ViewSubscriber::class, ['record' => $this->sub->id])->assertOk()->assertSee($this->sub->account_no);
    Livewire::test(Resources\Subscribers\Pages\EditSubscriber::class, ['record' => $this->sub->id])->assertOk();
    Livewire::test(Resources\Subscribers\RelationManagers\LedgerEntriesRelationManager::class, ['ownerRecord' => $this->sub, 'pageClass' => Resources\Subscribers\Pages\ViewSubscriber::class])->assertOk();
    Livewire::test(Resources\Subscribers\RelationManagers\BillsRelationManager::class, ['ownerRecord' => $this->sub, 'pageClass' => Resources\Subscribers\Pages\ViewSubscriber::class])->assertOk();
    Livewire::test(Resources\Subscribers\RelationManagers\ReadingsRelationManager::class, ['ownerRecord' => $this->sub, 'pageClass' => Resources\Subscribers\Pages\ViewSubscriber::class])->assertOk();
});

it('renders the widgets with the spec §5 numbers', function () {
    Livewire::test(Widgets\KpiStats::class)->assertOk()->assertSee('4,490.00'); // outstanding: 180 kWh × 25 ₪ − 10 ₪ paid
    Livewire::test(Widgets\AnomaliesToReview::class)->assertOk()->assertSee($this->sub->name);
    Livewire::test(Widgets\DisconnectSuggestions::class)->assertOk();
    Livewire::test(WeeklyBillingChart::class)->assertOk();
});

it('lets the accountant in but keeps collectors and subscribers out of the dashboard', function () {
    $this->actingAs(accountant())->get('/admin')->assertOk();
    $this->actingAs($this->collector)->get('/admin')->assertForbidden();
    $this->actingAs(subscriberUser($this->sub))->get('/admin')->assertForbidden();
});

it('hides owner-only pages and actions from the accountant', function () {
    $this->actingAs(accountant());
    expect(Settings::canAccess())->toBeFalse()
        ->and(Resources\Users\UserResource::canViewAny())->toBeFalse()
        ->and(Resources\Tariffs\TariffResource::canCreate())->toBeFalse()
        ->and(Resources\BillingPeriods\BillingPeriodResource::canCreate())->toBeTrue()
        ->and(Resources\Expenses\ExpenseResource::canCreate())->toBeTrue();
    $this->get(Settings::getUrl())->assertForbidden();
});

it('creates a metered subscriber together with its meter', function () {
    Livewire::test(Resources\Subscribers\Pages\CreateSubscriber::class)
        ->fillForm(['account_no' => 'S9001', 'name' => 'مشترك جديد', 'line_id' => $this->line->id, 'category' => 'residential',
            'billing_type' => 'metered', 'status' => 'active', 'meter_serial' => 'MTR-NEW-1', 'meter_start' => 350])
        ->call('create')->assertHasNoFormErrors();

    $s = Subscriber::where('account_no', 'S9001')->first();
    expect($s->activeMeter->serial)->toBe('MTR-NEW-1')->and($s->activeMeter->start_reading)->toBe(350);
});

it('requires amperes for an ampere subscriber', function () {
    Livewire::test(Resources\Subscribers\Pages\CreateSubscriber::class)
        ->fillForm(['account_no' => 'S9002', 'name' => 'أمبير', 'line_id' => $this->line->id, 'category' => 'residential', 'billing_type' => 'ampere', 'status' => 'active'])
        ->call('create')->assertHasFormErrors(['contracted_amperes']);
});

it('records a payment from the subscriber page in major units', function () {
    Livewire::test(Resources\Subscribers\Pages\ViewSubscriber::class, ['record' => $this->sub->id])
        ->callAction('payment', data: ['currency' => 'ILS', 'amount' => '25.5', 'method' => 'cash'])
        ->assertHasNoActionErrors();

    expect(Payment::query()->latest('id')->first()->amount_minor)->toBe(2550)->and($this->sub->balance())->toBe(450_000 - 1000 - 2550);
});

it('adds a rollover reading and requests a disconnection from the subscriber page (owner)', function () {
    Livewire::test(Resources\Subscribers\Pages\ViewSubscriber::class, ['record' => $this->sub->id])
        ->callAction('reading', data: ['value' => 5, 'read_at' => now()->subMinute()->toDateTimeString(), 'rollover' => true])
        ->callAction('disconnect', data: ['reason' => 'دين متراكم']);

    expect($this->sub->readings()->latest('id')->first()->flag)->toBe(ReadingFlag::Rollover)
        ->and(ServiceOrder::query()->first()->status)->toBe(ServiceOrderStatus::Pending);
});

it('issues a billing period from the dashboard', function () {
    $p = BillingPeriod::query()->create(['starts_on' => now()->subDays(30)->toDateString(), 'ends_on' => now()->subDays(24)->toDateString(), 'type' => 'weekly', 'status' => 'open']);
    Livewire::test(Resources\BillingPeriods\Pages\ManageBillingPeriods::class)
        ->callAction(TestAction::make('issue')->table($p))->assertNotified();
    expect($p->fresh()->status)->toBe(PeriodStatus::Issued);
});

it('refuses an overlapping billing period', function () {
    Livewire::test(Resources\BillingPeriods\Pages\ManageBillingPeriods::class)
        ->callAction('create', data: ['type' => 'weekly', 'starts_on' => now()->subDays(5)->toDateString(), 'ends_on' => now()->addDay()->toDateString()])
        ->assertHasActionErrors(['ends_on']);
});

it('saves a tariff above the cap and shows the warning in the list', function () {
    Setting::set('official_cap_per_kwh', 2900);
    Livewire::test(Resources\Tariffs\Pages\ManageTariffs::class)
        ->callAction('create', data: ['billing_type' => 'metered', 'category' => 'commercial', 'price_minor' => '31', 'effective_from' => now()->toDateString()])
        ->assertHasNoActionErrors()
        ->assertSee(__('admin.cap.above_short'));
    expect(Tariff::query()->latest('id')->first()->price_minor)->toBe(3100);
});

it('confirms a collector session and marks an anomaly reviewed', function () {
    $session = app(CloseSession::class)->handle($this->collector, now('Asia/Gaza')->toDateString(), 500);
    Livewire::test(Resources\CollectionSessions\Pages\ListCollectionSessions::class)
        ->assertSee('-5.00')
        ->callAction(TestAction::make('confirm')->table($session));
    expect($session->fresh()->confirmed_at)->not->toBeNull();

    $anomaly = $this->sub->readings()->where('flag', 'anomaly_high')->first();
    Livewire::test(Resources\MeterReadings\Pages\ListMeterReadings::class)->callAction(TestAction::make('review')->table($anomaly));
    expect($anomaly->fresh()->reviewed_at)->not->toBeNull();
});

it('creates staff users with a role and saves settings', function () {
    Livewire::test(Resources\Users\Pages\ManageUsers::class)
        ->callAction('create', data: ['name' => 'محصّل جديد', 'phone' => '0597777777', 'role' => 'collector', 'password' => 'secret123', 'locale' => 'ar', 'is_active' => true])
        ->assertHasNoActionErrors();
    expect(User::where('phone', '0597777777')->first()->isCollector())->toBeTrue();

    Livewire::test(Settings::class)->fillForm(['official_cap_per_kwh' => '30', 'reconnect_fee' => '15', 'disconnect_balance_threshold' => '250',
        'disconnect_overdue_days' => 10, 'due_days' => 2, 'anomaly_factor' => 4, 'anomaly_window' => 4, 'business_name' => 'مولّد اختبار',
        'base_currency' => 'ILS', 'usd_rate' => '3.6'])->call('save')->assertHasNoFormErrors();
    expect(Setting::int('official_cap_per_kwh'))->toBe(3000)->and(Setting::int('reconnect_fee'))->toBe(1500)->and(Setting::get('business_name'))->toBe('مولّد اختبار');
});

it('serves the PDFs to staff (bill, receipt, statement, profit report)', function () {
    $bill = Bill::query()->first();
    $payment = Payment::query()->first();
    $this->get(route('docs.bill', $bill))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    $this->get(route('docs.payment', $payment))->assertOk();
    $this->get(route('docs.statement', $this->sub))->assertOk();
    $this->get(route('docs.profit'))->assertOk();
    $this->actingAs($this->collector)->get(route('docs.profit'))->assertForbidden();
});

it('keeps the chart options valid inside their HTML attribute', function () {
    $options = (new ReflectionMethod(WeeklyBillingChart::class, 'getOptions'))->invoke(new WeeklyBillingChart);

    expect((string) $options->toHtml())->not->toContain('"');
});
