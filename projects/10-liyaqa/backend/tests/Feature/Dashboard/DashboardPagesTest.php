<?php

use App\Actions\CheckIns\RecordCheckIn;
use App\Actions\Payments\RecordPayment;
use App\Enums\Currency;
use App\Enums\PaymentMethod;
use App\Enums\SubscriptionStatus;
use App\Filament\Pages;
use App\Filament\Pages\Dashboard;
use App\Filament\Resources;
use App\Filament\Widgets;
use App\Models\GymClass;
use App\Models\Member;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Section;
use App\Models\Setting;
use App\Models\Subscription;
use App\Models\Trainer;
use Livewire\Livewire;

beforeEach(function () {
    $this->section = Section::factory()->create();
    $this->member = Member::factory()->create(['section_id' => $this->section->id, 'name' => 'عضو الاختبار']);
    $this->plan = Plan::factory()->create(['name' => 'باقة الاختبار', 'max_freeze_days' => 10]);
    $this->sub = subscribe($this->member, $this->plan, -25, 3);
});

it('renders every dashboard page for the admin', function (string $page) {
    $this->actingAs(admin());
    Livewire::test($page)->assertOk();
})->with([
    Dashboard::class,
    Resources\Members\Pages\ListMembers::class,
    Resources\Members\Pages\CreateMember::class,
    Resources\Plans\Pages\ManagePlans::class,
    Resources\Subscriptions\Pages\ManageSubscriptions::class,
    Resources\Payments\Pages\ManagePayments::class,
    Resources\CheckIns\Pages\ManageCheckIns::class,
    Resources\Trainers\Pages\ManageTrainers::class,
    Resources\GymClasses\Pages\ManageGymClasses::class,
    Resources\Sections\Pages\ManageSections::class,
    Resources\Users\Pages\ManageUsers::class,
    Pages\WeeklySchedule::class,
    Pages\Reports::class,
    Pages\Settings::class,
]);

it('renders the widgets with today\'s numbers and the expiring list', function () {
    $this->actingAs(reception());
    app(RecordCheckIn::class)->handle($this->section, now(), $this->member->qr_token);
    Livewire::test(Widgets\GymOverview::class)->assertOk()->assertSee(__('admin.widgets.active_members'));
    Livewire::test(Widgets\CheckInsByHourChart::class)->assertOk();
    Livewire::test(Widgets\ExpiringSoon::class)->assertOk()->assertSee('عضو الاختبار')->assertCanSeeTableRecords([$this->sub]);
    Livewire::test(Widgets\TodaySessions::class)->assertOk();
});

it('renders the member edit page with its relation managers', function () {
    $this->actingAs(reception());
    Livewire::test(Resources\Members\Pages\EditMember::class, ['record' => $this->member->getKey()])->assertOk()->assertSet('data.name', 'عضو الاختبار');
    foreach ([Resources\Members\RelationManagers\SubscriptionsRelationManager::class, Resources\Members\RelationManagers\MeasurementsRelationManager::class,
        Resources\Members\RelationManagers\CheckInsRelationManager::class] as $rm) {
        Livewire::test($rm, ['ownerRecord' => $this->member, 'pageClass' => Resources\Members\Pages\EditMember::class])->assertOk();
    }
});

it('creates a member with an app login from the form', function () {
    $this->actingAs(reception());
    Livewire::test(Resources\Members\Pages\CreateMember::class)
        ->fillForm(['name' => 'عضو جديد', 'phone' => '0591234567', 'gender' => 'male', 'section_id' => $this->section->id, 'is_active' => true, 'create_login' => true])
        ->call('create')->assertHasNoFormErrors();
    $m = Member::where('phone', '0591234567')->firstOrFail();
    expect($m->qr_token)->toStartWith('LYQ-')->and($m->membership_no)->not->toBeEmpty()
        ->and($m->user?->hasRole('member'))->toBeTrue();
});

it('subscribes with a first payment, freezes, pays and cancels through table actions', function () {
    $this->actingAs(reception());
    Livewire::test(Resources\Members\Pages\ListMembers::class)
        ->callTableAction('subscribe', $this->member, ['plan_id' => $this->plan->id, 'discount' => 0, 'pay_now' => '100', 'method' => 'cash']);
    $renewal = Subscription::where('member_id', $this->member->id)->latest('id')->first();
    expect($renewal->start_date)->toBe(d(4))->and($renewal->paidMinor())->toBe(10000);

    Livewire::test(Resources\Subscriptions\Pages\ManageSubscriptions::class)
        ->callTableAction('freeze', $this->sub, ['from_date' => d(0), 'to_date' => d(2), 'reason' => 'سفر']);
    expect($this->sub->refresh()->end_date)->toBe(d(6))->and($this->sub->status)->toBe(SubscriptionStatus::Frozen)
        ->and($renewal->refresh()->start_date)->toBe(d(7));

    Livewire::test(Resources\Subscriptions\Pages\ManageSubscriptions::class)
        ->callTableAction('add_payment', $renewal, ['amount' => '50', 'currency' => 'ILS', 'method' => 'wallet']);
    expect($renewal->refresh()->paidMinor())->toBe(15000)->and(Payment::count())->toBe(2);

    Livewire::test(Resources\Subscriptions\Pages\ManageSubscriptions::class)->callTableAction('cancel', $renewal, ['reason' => 'test']);
    expect($renewal->refresh()->status)->toBe(SubscriptionStatus::Cancelled);
});

it('shows a rule violation as a notification instead of failing', function () {
    $this->actingAs(reception());
    Livewire::test(Resources\Subscriptions\Pages\ManageSubscriptions::class)
        ->callTableAction('freeze', $this->sub, ['from_date' => d(0), 'to_date' => d(30), 'reason' => 'طويل'])
        ->assertNotified(__('liyaqa.errors.freeze_limit', ['available' => 10, 'requested' => 31]));
    expect($this->sub->refresh()->frozen_days_used)->toBe(0);
});

it('downloads the member card and the receipt PDFs', function () {
    $this->actingAs(reception());
    Livewire::test(Resources\Members\Pages\ListMembers::class)->callTableAction('card', $this->member)->assertFileDownloaded();
    $p = app(RecordPayment::class)->handle($this->sub, 5000, Currency::ILS, PaymentMethod::Cash);
    Livewire::test(Resources\Payments\Pages\ManagePayments::class)->callTableAction('receipt', $p)->assertFileDownloaded('receipt-'.$p->receipt_no.'.pdf');
});

it('edits section hours from text and rejects malformed hours', function () {
    $this->actingAs(admin());
    Livewire::test(Resources\Sections\Pages\ManageSections::class)
        ->callTableAction('edit', $this->section, ['name' => 'رجال', 'kind' => 'men', 'opening_hours' => ['sat' => '06:00-12:00, 16:00-22:00', 'fri' => '']])
        ->assertHasNoTableActionErrors();
    expect($this->section->refresh()->opening_hours['sat'])->toBe([['06:00', '12:00'], ['16:00', '22:00']])->and($this->section->opening_hours['fri'])->toBe([]);
    Livewire::test(Resources\Sections\Pages\ManageSections::class)
        ->callTableAction('edit', $this->section, ['opening_hours' => ['sat' => '22:00-06:00']])->assertHasTableActionErrors();
});

it('creates a trainer with a login and a weekly class with its sessions', function () {
    $this->actingAs(admin());
    Livewire::test(Resources\Trainers\Pages\ManageTrainers::class)
        ->callAction('create', ['name' => 'كابتن جديد', 'phone' => '0597777777', 'specialty' => 'كروس فت', 'is_active' => true, 'members' => [$this->member->id]])
        ->assertHasNoActionErrors();
    $t = Trainer::query()->latest('id')->firstOrFail();
    expect($t->user->hasRole('trainer'))->toBeTrue()->and($t->members()->count())->toBe(1);

    Livewire::test(Resources\GymClasses\Pages\ManageGymClasses::class)
        ->callAction('create', ['name' => 'يوغا', 'trainer_id' => $t->id, 'section_id' => $this->section->id, 'weekday' => 0, 'start_time' => '09:00', 'duration_minutes' => 60, 'capacity' => 10, 'is_active' => true])
        ->assertHasNoActionErrors();
    expect(GymClass::where('name', 'يوغا')->first()->sessions()->count())->toBe(2);
});

it('saves settings (admin only)', function () {
    $this->actingAs(admin());
    Livewire::test(Pages\Settings::class)->fillForm(['gym_name' => 'نادي الاختبار', 'gym_phone' => '0590000000', 'usd_to_ils' => '3.6', 'jod_to_ils' => '5.1', 'reminder_days' => 3, 'cancel_refund_hours' => 2])
        ->call('save')->assertHasNoFormErrors();
    expect(Setting::get('gym_name'))->toBe('نادي الاختبار');
    $this->actingAs(reception());
    expect(Pages\Settings::canAccess())->toBeFalse()->and(Pages\Reports::canAccess())->toBeFalse();
});

it('keeps trainers and members out of the dashboard', function () {
    $this->actingAs(trainerUser())->get('/admin')->assertForbidden();
    $this->actingAs(memberUser())->get('/admin')->assertForbidden();
    $this->actingAs(reception())->get('/admin')->assertOk();
});

it('lists check-ins with the deny reason and cancels a session from the weekly schedule', function () {
    $this->actingAs(reception());
    [$c] = app(RecordCheckIn::class)->handle(Section::factory()->women()->create(), now(), $this->member->qr_token);
    Livewire::test(Resources\CheckIns\Pages\ManageCheckIns::class)->assertCanSeeTableRecords([$c])->assertSee(__('enums.deny_reason.wrong_section'));
    $s = sessionIn($this->section);
    Livewire::test(Pages\WeeklySchedule::class)->call('shiftWeek', 0)->assertSee($s->gymClass->name)->call('toggleCancelled', $s->id);
    expect($s->refresh()->is_cancelled)->toBeTrue();
});
