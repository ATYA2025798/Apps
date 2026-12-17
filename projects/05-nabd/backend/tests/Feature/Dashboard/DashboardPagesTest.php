<?php

use App\Actions\Requests\RespondToRequest;
use App\Enums\BloodType;
use App\Enums\RequestStatus;
use App\Enums\ResponseStatus;
use App\Filament\Pages\Settings;
use App\Filament\Resources;
use App\Filament\Widgets;
use App\Models\BloodRequest;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\Hospital;
use App\Support\Settings as NabdSettings;
use Filament\Actions\Testing\TestAction;
use Filament\Pages\Dashboard;
use Livewire\Livewire;

beforeEach(function () {
    $this->admin = admin();
    $this->h = hospitalSetup();
    $this->request = bloodRequest($this->h['hospital'], BloodType::OPos, ['units_needed' => 1]);
    $this->donor = donor();
    $this->response = app(RespondToRequest::class)->handle($this->donor, $this->request, 'accept');
});

it('renders every dashboard page for the admin', function (string $page) {
    $this->actingAs($this->admin);
    Livewire::test($page)->assertOk();
})->with([
    Dashboard::class,
    Settings::class,
    Resources\BloodRequests\Pages\ListBloodRequests::class,
    Resources\BloodRequests\Pages\CreateBloodRequestPage::class,
    Resources\Donors\Pages\ManageDonors::class,
    Resources\Hospitals\Pages\ManageHospitals::class,
    Resources\Donations\Pages\ManageDonations::class,
    Resources\Users\Pages\ManageUsers::class,
    Widgets\NabdStats::class,
    Widgets\OpenRequestsByTypeChart::class,
    Widgets\EligibleDonorsByTypeChart::class,
]);

it('renders the live follow-up page with the responses board', function () {
    $this->actingAs($this->h['staff']);
    Livewire::test(Resources\BloodRequests\Pages\ViewBloodRequest::class, ['record' => $this->request->id])->assertOk();
    Livewire::test(Resources\BloodRequests\RelationManagers\ResponsesRelationManager::class, [
        'ownerRecord' => $this->request, 'pageClass' => Resources\BloodRequests\Pages\ViewBloodRequest::class,
    ])->assertOk()->assertCanSeeTableRecords([$this->response])->assertSee($this->donor->phone);
});

it('confirms a donation from the responses board and fulfils the request', function () {
    $this->actingAs($this->h['staff']);
    Livewire::test(Resources\BloodRequests\RelationManagers\ResponsesRelationManager::class, [
        'ownerRecord' => $this->request, 'pageClass' => Resources\BloodRequests\Pages\ViewBloodRequest::class,
    ])->callAction(TestAction::make('confirm')->table($this->response), ['donated_on' => '2026-12-17'])->assertHasNoActionErrors();

    expect($this->response->refresh()->status)->toBe(ResponseStatus::Donated)
        ->and($this->request->refresh()->status)->toBe(RequestStatus::Fulfilled);
});

it('creates a request from the dashboard form', function () {
    donor(BloodType::ONeg);
    $this->actingAs($this->h['staff']);
    Livewire::test(Resources\BloodRequests\Pages\CreateBloodRequestPage::class)
        ->fillForm(['blood_type' => 'B+', 'component' => 'whole', 'units_needed' => 3, 'urgency' => 'critical',
            'expires_in_hours' => 6, 'patient_initials' => 'ع.ح', 'department' => 'الجراحة'])
        ->call('create')->assertHasNoFormErrors();

    $r = BloodRequest::query()->latest('id')->first();
    expect($r->blood_type)->toBe(BloodType::BPos)->and($r->hospital_id)->toBe($this->h['hospital']->id)
        ->and($r->notifications()->count())->toBe(2); // O+ helper donor + O- donor
});

it('keeps the create page away from staff of an unverified hospital', function () {
    $pending = hospitalSetup(verified: false);
    $this->actingAs($pending['staff']);
    $this->get(Resources\BloodRequests\BloodRequestResource::getUrl('create'))->assertForbidden();
});

it('cancels a request from the follow-up page', function () {
    $this->actingAs($this->h['staff']);
    Livewire::test(Resources\BloodRequests\Pages\ViewBloodRequest::class, ['record' => $this->request->id])
        ->callAction('cancel')->assertHasNoActionErrors();
    expect($this->request->refresh()->status)->toBe(RequestStatus::Cancelled);
});

it('lets the admin verify a hospital', function () {
    $pending = Hospital::factory()->create();
    $this->actingAs($this->admin);
    Livewire::test(Resources\Hospitals\Pages\ManageHospitals::class)
        ->callAction(TestAction::make('verify')->table($pending))->assertHasNoActionErrors();
    expect($pending->refresh()->isVerified())->toBeTrue();
});

it('saves the waiting periods from the settings page', function () {
    $this->actingAs($this->admin);
    Livewire::test(Settings::class)
        ->fillForm(['waiting_days_whole' => 84, 'waiting_days_platelets' => 7, 'waiting_days_plasma' => 28,
            'batch_size' => 20, 'batch_interval_minutes' => 15, 'lives_per_donation' => 3])
        ->call('save')->assertHasNoFormErrors();
    expect(NabdSettings::get('waiting_days_whole'))->toBe(84);
});

it('scopes staff pages and blocks admin-only ones', function () {
    $other = hospitalSetup();
    $foreign = bloodRequest($other['hospital']);
    $this->actingAs($this->h['staff']);

    $this->get('/admin')->assertOk();
    $this->get(Resources\BloodRequests\BloodRequestResource::getUrl('index'))->assertOk();
    $this->get(Resources\BloodRequests\BloodRequestResource::getUrl('view', ['record' => $foreign]))->assertNotFound();
    $this->get(Resources\Users\UserResource::getUrl('index'))->assertForbidden();
    $this->get(Settings::getUrl())->assertForbidden();
    Livewire::test(Resources\BloodRequests\Pages\ListBloodRequests::class)
        ->assertCanSeeTableRecords([$this->request])->assertCanNotSeeTableRecords([$foreign]);
});

it('keeps donors out of the dashboard', function () {
    $this->actingAs($this->donor->user);
    $this->get('/admin')->assertForbidden();
});

it('lets the admin delete a donor on request and disables the sign-in', function () {
    $this->actingAs($this->admin);
    $d = donor();
    Livewire::test(Resources\Donors\Pages\ManageDonors::class)
        ->callAction(TestAction::make('delete')->table($d))->assertHasNoActionErrors();
    expect(Donor::query()->find($d->id))->toBeNull()
        ->and($d->user->refresh()->is_active)->toBeFalse();
});

it('does not let hospital staff delete donors', function () {
    $this->actingAs($this->h['staff']);
    Livewire::test(Resources\Donors\Pages\ManageDonors::class)
        ->assertActionHidden(TestAction::make('delete')->table($this->donor));
});

it('records a walk-in donation by exact phone only', function () {
    $this->actingAs($this->h['staff']);
    $d = donor();
    Livewire::test(Resources\Donations\Pages\ManageDonations::class)
        ->callAction('create', ['donor_phone' => substr($d->phone, 0, 6), 'component' => 'whole', 'donated_on' => '2026-12-17'])
        ->assertHasActionErrors(['donor_phone']);
    Livewire::test(Resources\Donations\Pages\ManageDonations::class)
        ->callAction('create', ['donor_phone' => '0599999999', 'component' => 'whole', 'donated_on' => '2026-12-17']);
    expect(Donation::query()->count())->toBe(0);

    Livewire::test(Resources\Donations\Pages\ManageDonations::class)
        ->callAction('create', ['donor_phone' => $d->phone, 'component' => 'whole', 'donated_on' => '2026-12-17'])
        ->assertHasNoActionErrors();
    expect($d->confirmedDonations()->count())->toBe(1)->and($d->refresh()->last_donation_at->toDateString())->toBe('2026-12-17');
});

it('shows an Arabic empty state on the responses board (no class-name fallback)', function () {
    $this->actingAs($this->h['staff']);
    $empty = bloodRequest($this->h['hospital'], BloodType::ANeg);
    Livewire::test(Resources\BloodRequests\RelationManagers\ResponsesRelationManager::class, [
        'ownerRecord' => $empty, 'pageClass' => Resources\BloodRequests\Pages\ViewBloodRequest::class,
    ])->assertOk()
        ->assertSee('لا توجد ردود من المتبرعين بعد')
        ->assertDontSee('request responses')
        ->assertDontSee('request response');
});

it('shows Arabic empty-state headings on resource tables', function () {
    $this->actingAs($this->admin);
    Livewire::test(Resources\Donations\Pages\ManageDonations::class)
        ->assertSee('لا توجد تبرعات مسجّلة');
});

it('isolates blood groups in chart labels so an RTL canvas keeps "O+"', function (string $widget) {
    $this->actingAs($this->admin);
    $data = (fn () => $this->getData())->call(new $widget);
    expect($data['labels'])->toContain("\u{2066}O+\u{2069}")->not->toContain('O+');
})->with(['open requests' => [Widgets\OpenRequestsByTypeChart::class], 'eligible donors' => [Widgets\EligibleDonorsByTypeChart::class]]);
