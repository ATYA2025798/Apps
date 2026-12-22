<?php

use App\Actions\CheckIns\SyncCheckIns;
use App\Actions\Payments\RecordPayment;
use App\Actions\Payments\VoidPayment;
use App\Actions\Subscriptions\EndFreeze;
use App\Actions\Subscriptions\FreezeSubscription;
use App\Actions\Subscriptions\RefreshStatuses;
use App\Enums\Currency;
use App\Enums\PaymentMethod;
use App\Enums\SubscriptionStatus;
use App\Exceptions\BusinessRuleException;
use App\Filament\Pages\WeeklySchedule;
use App\Filament\Resources\Members\Pages\CreateMember;
use App\Filament\Resources\Members\Pages\EditMember;
use App\Filament\Resources\Payments\Pages\ManagePayments;
use App\Filament\Resources\Subscriptions\Pages\ManageSubscriptions;
use App\Filament\Resources\Trainers\Pages\ManageTrainers;
use App\Models\Booking;
use App\Models\Member;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Setting;
use App\Models\Subscription;
use App\Queries\GymStats;
use Carbon\CarbonImmutable;
use Filament\Notifications\Livewire\Notifications;
use Filament\Notifications\NotificationMailbox;
use Illuminate\Support\Str;
use Livewire\Livewire;

/** The notifications as the browser gets them (Filament cleans the body, so a link there can lose its address). */
function deskScreen(): string
{
    app(NotificationMailbox::class)->flush();
    ($screen = new Notifications)->mount();
    $screen->pullNotifications();

    return $screen->notifications->map(fn ($n) => $n->toHtml())->implode(' ');
}

/** The password the desk sees after an account is made. */
function shownPassword(): string
{
    return preg_match('/كلمة المرور: ([A-Za-z0-9]{10})\b/u', $screen = deskScreen(), $m) && str_contains($screen, 'https://wa.me/') ? $m[1] : '';
}

/** A working day at the door, at the desk and as a member (live test, 2026-12-22). */
$scan = fn (Member $m, array $o = []) => $o + ['client_uuid' => (string) Str::uuid(), 'qr_token' => $m->qr_token, 'section_id' => $m->section_id,
    'checked_at' => now()->toIso8601String(), 'client_result' => 'allowed'];
$pay = fn (Subscription $s, int $minor, Currency $c = Currency::ILS, ?string $rate = null) => app(RecordPayment::class)
    ->handle($s, $minor, $c, PaymentMethod::Cash, null, $rate);

it('counts a last-day visit that was uploaded the next morning', function () use ($scan) {
    $m = memberUser()->member;
    subscribe($m, null, -29, 0);
    $item = $scan($m);
    travelToLocal('2026-12-20 08:00:00');
    app(RefreshStatuses::class)->handle();
    $today = $scan($m);

    [$yesterday, $now] = app(SyncCheckIns::class)->handle([$item, $today], reception());
    expect($yesterday['result'])->toBe('allowed')->and($yesterday['counted'])->toBeTrue()->and($yesterday['mismatch'])->toBeFalse()
        ->and($now['reason'])->toBe('expired');
});

it('does not refuse the whole upload because somebody showed a menu QR', function () use ($scan) {
    $m = memberUser()->member;
    subscribe($m);
    $menu = $scan($m, ['qr_token' => 'https://menu.example.test/'.str_repeat('x', 200), 'client_result' => 'denied']);
    $this->actingAs(reception())->postJson('/api/v1/reception/check-ins/batch', ['items' => [$scan($m), $menu]])->assertOk()
        ->assertJsonPath('data.0.result', 'allowed')->assertJsonPath('data.1.reason', 'unknown_card');
});

it('sends a member who renewed in the same second as the last pull', function () {
    $m = memberUser()->member;
    subscribe($m);
    $this->actingAs(reception())->getJson('/api/v1/reception/members?updated_since='.urlencode(now()->toIso8601String()))
        ->assertOk()->assertJsonPath('data.0.id', $m->id);
});

it('ends a freeze early: today is a training day and the unused days come back', function () use ($scan) {
    $m = memberUser()->member;
    $s = subscribe($m, Plan::factory()->create(['max_freeze_days' => 10]));
    $later = subscribe($m, null, 25, 54);
    $end = $s->end_date;
    app(FreezeSubscription::class)->handle($s, d(0), d(9), 'سفر');
    expect($later->refresh()->start_date)->toBe(d(35));

    travelToLocal('2026-12-21 10:00:00');   // two frozen days used
    $this->actingAs(reception());
    Livewire::test(ManageSubscriptions::class)->callTableAction('end_freeze', $s);
    $s->refresh();
    expect($s->status)->toBe(SubscriptionStatus::Active)->and($s->frozen_days_used)->toBe(2)
        ->and($s->end_date)->toBe(CarbonImmutable::parse($end)->addDays(2)->toDateString())
        ->and($s->freezes->sole()->to_date)->toBe('2026-12-20')->and($s->freezes->sole()->days)->toBe(2)
        ->and($later->refresh()->start_date)->toBe(CarbonImmutable::parse($end)->addDays(3)->toDateString())
        ->and(app(SyncCheckIns::class)->handle([$scan($m)], reception())[0]['result'])->toBe('allowed');
});

it('cancels a freeze that has not started', function () {
    $s = subscribe(memberUser()->member, Plan::factory()->create(['max_freeze_days' => 10]));
    $end = $s->end_date;
    app(FreezeSubscription::class)->handle($s, d(3), d(7), 'امتحانات');
    app(EndFreeze::class)->handle($s->refresh());
    expect($s->refresh()->end_date)->toBe($end)->and($s->frozen_days_used)->toBe(0)->and($s->freezes()->count())->toBe(0);
    app(EndFreeze::class)->handle($s->refresh());
})->throws(BusinessRuleException::class, 'لا يوجد تجميد');

it('refuses a payment above what is left, with room for foreign notes', function () use ($pay) {
    Setting::put('usd_to_ils', '3.5');
    $s = subscribe(memberUser()->member, Plan::factory()->create(['price_minor' => 40000, 'currency' => Currency::ILS]));
    expect(fn () => $pay($s, 400000))->toThrow(BusinessRuleException::class, '400 ₪');
    $pay($s, 5000);
    expect(fn () => $pay($s, 40000))->toThrow(BusinessRuleException::class, '350 ₪')
        ->and(fn () => $pay($s, 10200, Currency::USD))->toThrow(BusinessRuleException::class);
    $pay($s, 10050, Currency::USD);
    expect($s->refresh()->balanceMinor())->toBeLessThanOrEqual(0)->and(Payment::count())->toBe(2);
});

it('does not list a member who paid in dollars as unpaid', function () use ($pay) {
    Setting::put('usd_to_ils', '3.5');
    $ils = Plan::factory()->create(['price_minor' => 35000, 'currency' => Currency::ILS]);
    $usd = Plan::factory()->create(['price_minor' => 10000, 'currency' => Currency::USD]);
    [$a, $b, $c] = [subscribe(memberUser()->member, $ils), subscribe(memberUser()->member, $usd), subscribe(memberUser()->member, $ils)];
    $pay($a, 10000, Currency::USD, '3.5');
    $pay($b, 35000);
    $pay($c, 5000, Currency::USD, '3.5');
    expect(Subscription::query()->unpaid()->pluck('id')->all())->toBe([$c->id]);
});

it('lets the manager void a wrong payment, and only him', function () use ($pay) {
    $s = subscribe(memberUser()->member, Plan::factory()->create(['price_minor' => 40000, 'currency' => Currency::ILS]));
    $p = $pay($s, 40000);
    $this->actingAs(reception());
    Livewire::test(ManagePayments::class)->assertTableActionHidden('void', $p);
    $this->actingAs(admin());
    Livewire::test(ManagePayments::class)->callTableAction('void', $p, ['reason' => 'سُجلت على عضو آخر'])->assertHasNoTableActionErrors();
    expect($s->refresh()->balanceMinor())->toBe(40000)->and(GymStats::revenueThisMonth()['ils_minor'])->toBe(0)
        ->and(Payment::withTrashed()->sole()->notes)->toContain('سُجلت على عضو آخر');
    app(VoidPayment::class)->handle(Payment::withTrashed()->sole(), 'مرة ثانية');
})->throws(BusinessRuleException::class);

it('remembers that the reminder was opened', function () {
    $s = subscribe(memberUser()->member, null, -25, 3);
    $this->get(route('remind', $s))->assertForbidden();
    $this->actingAs(reception())->get(route('remind', $s))->assertRedirectContains('https://wa.me/');
    expect($s->refresh()->reminded_at)->not->toBeNull();
});

it('gives the desk the names to call when a class is cancelled', function () {
    $m = memberUser()->member;
    $sub = subscribe($m);
    $session = sessionIn($m->section);
    Booking::create(['class_session_id' => $session->id, 'member_id' => $m->id, 'subscription_id' => $sub->id, 'client_uuid' => (string) Str::uuid(), 'status' => 'booked']);
    $this->actingAs(admin());
    Livewire::test(WeeklySchedule::class)->call('toggleCancelled', $session->id);
    expect(deskScreen())->toContain($m->phone)->toContain('https://wa.me/');
});

it('moves the sign-in number with the member number, and says when it cannot', function () {
    $m = memberUser()->member;
    $m->user->update(['phone' => $m->phone]);
    $this->actingAs(reception());
    Livewire::test(EditMember::class, ['record' => $m->id])->fillForm(['phone' => '0599777111'])->call('save')->assertHasNoFormErrors();
    expect($m->user->refresh()->phone)->toBe('0599777111');

    // his son uses the same number: no second account, and the desk is told
    Livewire::test(CreateMember::class)->fillForm(['name' => 'الابن', 'phone' => '0599777111', 'gender' => 'male', 'section_id' => $m->section_id, 'create_login' => true])
        ->call('create')->assertHasNoFormErrors()->assertNotified(__('admin.messages.login_taken', ['phone' => '0599777111']));
});

it('gives every new member a password of his own, shown once to the desk', function () {
    app()->setLocale('ar');
    $section = memberUser()->member->section_id;
    $this->actingAs(reception());
    $made = [];
    foreach (['0599111001', '0599111002'] as $phone) {
        Livewire::test(CreateMember::class)->fillForm(['name' => 'عضو جديد', 'phone' => $phone, 'gender' => 'male', 'section_id' => $section, 'create_login' => true])
            ->call('create')->assertHasNoFormErrors();
        $made[$phone] = shownPassword();
    }
    expect(array_filter($made))->toHaveCount(2)->and($made['0599111001'])->not->toBe($made['0599111002']);
    app('auth')->forgetGuards();
    foreach ($made as $phone => $password) {
        $this->postJson('/api/v1/auth/login', ['phone' => $phone, 'password' => 'password'])->assertStatus(422);
        $this->postJson('/api/v1/auth/login', ['phone' => $phone, 'password' => $password])->assertOk();
    }
});

it('gives a new trainer a password of his own', function () {
    app()->setLocale('ar');
    $this->actingAs(admin());
    Livewire::test(ManageTrainers::class)->callAction('create', ['name' => 'مدرب جديد', 'phone' => '0599111003', 'is_active' => true])->assertHasNoFormErrors();
    $password = shownPassword();
    app('auth')->forgetGuards();
    $this->postJson('/api/v1/auth/login', ['phone' => '0599111003', 'password' => 'password'])->assertStatus(422);
    $this->postJson('/api/v1/auth/login', ['phone' => '0599111003', 'password' => $password])->assertOk();
});

it('signs the account out everywhere when the desk gives a new password', function () {
    app()->setLocale('ar');
    $user = memberUser();
    $user->createToken('lost phone');
    $this->actingAs(reception());
    Livewire::test(EditMember::class, ['record' => $user->member->id])->callAction('newPassword');
    $password = shownPassword();
    expect($user->tokens()->count())->toBe(0);
    app('auth')->forgetGuards();
    $this->postJson('/api/v1/auth/login', ['phone' => $user->phone, 'password' => 'password'])->assertStatus(422);
    $this->postJson('/api/v1/auth/login', ['phone' => $user->phone, 'password' => $password])->assertOk();
});

it('never lets the desk take over the admin account through a member card', function () {
    $boss = admin();
    memberUser()->member->update(['user_id' => $boss->id]);
    $this->actingAs(reception());
    Livewire::test(EditMember::class, ['record' => $boss->member->id])->assertActionHidden('newPassword');
    $this->actingAs($boss);
    Livewire::test(EditMember::class, ['record' => $boss->member->id])->assertActionVisible('newPassword');
});
