<?php

use App\Actions\Deliveries\ReviewDelivery;
use App\Enums\DeliveryStatus;
use App\Enums\OrphanStatus;
use App\Filament\Pages\Auth\Login;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\Settings;
use App\Filament\Resources;
use App\Models\Orphan;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\Sponsor;
use App\Models\Sponsorship;
use App\Queries\DashboardStats;
use App\Services\Messaging\DeliveryMessageComposer;
use App\Services\Messaging\WaMeChannel;
use Livewire\Livewire;

beforeEach(function () {
    $this->scenario = kafalaScenario();
});

it('renders every dashboard page for an officer', function (string $page) {
    $this->actingAs(officer());
    Livewire::test($page)->assertOk();
})->with([
    Dashboard::class,
    Resources\Orphans\Pages\ListOrphans::class,
    Resources\Orphans\Pages\CreateOrphan::class,
    Resources\Guardians\Pages\ManageGuardians::class,
    Resources\Sponsors\Pages\ManageSponsors::class,
    Resources\Sponsorships\Pages\ListSponsorships::class,
    Resources\Sponsorships\Pages\CreateSponsorship::class,
    Resources\Payments\Pages\ListPayments::class,
    Resources\Payments\Pages\CreatePayment::class,
    Resources\Deliveries\Pages\ListDeliveries::class,
    Resources\ExchangeRates\Pages\ManageExchangeRates::class,
    Resources\QuarterlyReports\Pages\ListQuarterlyReports::class,
]);

it('renders record pages', function () {
    $this->actingAs(officer());
    $d = recordDelivery($this->scenario);
    Livewire::test(Resources\Orphans\Pages\ViewOrphan::class, ['record' => $this->scenario['orphan']->getKey()])->assertOk();
    Livewire::test(Resources\Orphans\Pages\EditOrphan::class, ['record' => $this->scenario['orphan']->getKey()])->assertOk();
    Livewire::test(Resources\Sponsorships\Pages\ViewSponsorship::class, ['record' => $this->scenario['sponsorship']->getKey()])->assertOk();
    Livewire::test(Resources\Deliveries\Pages\ViewDelivery::class, ['record' => $d->getKey()])->assertOk()->assertSee('video');
});

it('restricts users and settings to the admin', function () {
    $this->actingAs(officer());
    $this->get(Resources\Users\UserResource::getUrl('index'))->assertForbidden();
    $this->get(Settings::getUrl())->assertForbidden();

    $this->actingAs(admin());
    Livewire::test(Resources\Users\Pages\ManageUsers::class)->assertOk();
    Livewire::test(Settings::class)->assertOk()
        ->fillForm(['org_name' => 'جمعية الاختبار', 'share_link_ttl_days' => 30])
        ->call('save')->assertHasNoFormErrors();
    expect(Setting::get('org_name'))->toBe('جمعية الاختبار');
});

it('approves a delivery from the review page and offers the WhatsApp link', function () {
    $this->actingAs(officer());
    $d = recordDelivery($this->scenario);

    Livewire::test(Resources\Deliveries\Pages\ViewDelivery::class, ['record' => $d->getKey()])
        ->callAction('approve')->assertHasNoActionErrors();

    $d->refresh();
    expect($d->status)->toBe(DeliveryStatus::Approved)->and($d->shareLink)->not->toBeNull();
    Livewire::test(Resources\Deliveries\Pages\ViewDelivery::class, ['record' => $d->getKey()])
        ->assertActionVisible('whatsapp')
        ->assertActionHasUrl('whatsapp', route('admin.deliveries.whatsapp', $d));
    $url = app(WaMeChannel::class)->url($this->scenario['sponsor']->phone, app(DeliveryMessageComposer::class)->compose($d));
    expect($url)->toStartWith('https://wa.me/'.ltrim($this->scenario['sponsor']->phone, '+').'?text=')
        ->and(rawurldecode($url))->toContain($d->shareLink->url());
});

it('rejects a delivery with a reason from the review page', function () {
    $this->actingAs(officer());
    $d = recordDelivery($this->scenario);
    Livewire::test(Resources\Deliveries\Pages\ViewDelivery::class, ['record' => $d->getKey()])
        ->callAction('reject', data: ['reason' => ''])->assertHasActionErrors(['reason' => 'required']);
    Livewire::test(Resources\Deliveries\Pages\ViewDelivery::class, ['record' => $d->getKey()])
        ->callAction('reject', data: ['reason' => 'الصوت غير واضح']);
    expect($d->fresh()->status)->toBe(DeliveryStatus::Rejected)->and($d->fresh()->rejection_reason)->toBe('الصوت غير واضح');
});

it('creates a sponsorship through the dashboard form using the business rules', function () {
    $this->actingAs(officer());
    $orphan = Orphan::factory()->create();
    $sponsor = Sponsor::factory()->create();

    Livewire::test(Resources\Sponsorships\Pages\CreateSponsorship::class)
        ->fillForm(['orphan_id' => $orphan->id, 'sponsor_id' => $sponsor->id, 'amount' => '75.5', 'currency' => 'USD',
            'frequency' => 'monthly', 'share_percent' => 100, 'start_date' => now()->toDateString()])
        ->call('create')->assertHasNoFormErrors();

    expect(Sponsorship::where('orphan_id', $orphan->id)->value('amount_minor'))->toBe(7550)
        ->and($orphan->fresh()->status)->toBe(OrphanStatus::Sponsored);

    // over 100% → shown as a form error, nothing saved
    Livewire::test(Resources\Sponsorships\Pages\CreateSponsorship::class)
        ->fillForm(['orphan_id' => $orphan->id, 'sponsor_id' => Sponsor::factory()->create()->id, 'amount' => '10', 'currency' => 'USD',
            'frequency' => 'monthly', 'share_percent' => 20, 'start_date' => now()->toDateString()])
        ->call('create')->assertHasFormErrors(['share_percent']);
});

it('records a payment through the dashboard form with automatic ILS conversion', function () {
    $this->actingAs(officer());
    Livewire::test(Resources\Payments\Pages\CreatePayment::class)
        ->fillForm(['sponsorship_id' => $this->scenario['sponsorship']->id, 'period_month' => now()->subMonth()->format('Y-m'),
            'amount' => '50', 'currency' => 'USD', 'paid_at' => now()->toDateString(), 'method' => 'cash'])
        ->call('create')->assertHasNoFormErrors();
    expect(Payment::latest('id')->first()->amount_ils_minor)->toBe(18500);

    Livewire::test(Resources\Payments\Pages\CreatePayment::class)
        ->fillForm(['sponsorship_id' => $this->scenario['sponsorship']->id, 'period_month' => $this->scenario['month'],
            'amount' => '50', 'currency' => 'USD', 'paid_at' => now()->toDateString(), 'method' => 'cash'])
        ->call('create')->assertHasFormErrors(['period_month']);
});

it('marks orphan documents as reviewed from the table', function () {
    $this->actingAs(officer());
    $o = Orphan::factory()->unreviewed()->create();
    $o->documents()->create(['type' => 'death_certificate', 'file_path' => 'orphan-documents/d.pdf', 'original_name' => 'd.pdf']);
    Livewire::test(Resources\Orphans\Pages\ListOrphans::class)->callTableAction('markReviewed', $o);
    expect($o->fresh()->documents_reviewed_at)->not->toBeNull();
});

it('serves receipts and signatures to staff only', function () {
    $d = recordDelivery($this->scenario);
    $this->actingAs(officer())->get(route('admin.media.receipt', $this->scenario['payment']))->assertOk();
    $this->actingAs(officer())->get(route('admin.media.signature', $d))->assertOk();
    $this->actingAs(kafalaScenario()['sponsorUser'])->get(route('admin.media.receipt', $this->scenario['payment']))->assertForbidden();
});

it('logs in to the dashboard with a phone number', function () {
    officer()->update(['phone' => '0590000777']);
    Livewire::test(Login::class)
        ->fillForm(['phone' => '0590000777', 'password' => 'password'])
        ->call('authenticate')->assertHasNoFormErrors();
    $this->assertAuthenticated();
});

it('keeps approved-but-unviewed and pending numbers on the dashboard stats', function () {
    $d = app(ReviewDelivery::class)->approve(recordDelivery($this->scenario), officer());
    $stats = app(DashboardStats::class)->get($this->scenario['month']);
    expect($stats['month_done'])->toBe(1)->and($stats['month_left'])->toBe(0)->and($stats['not_viewed'])->toBe(1)->and($stats['active'])->toBe(1);
});
