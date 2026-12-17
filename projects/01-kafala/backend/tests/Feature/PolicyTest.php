<?php

use App\Actions\Deliveries\ReviewDelivery;
use App\Enums\Role;
use App\Models\Delivery;
use App\Models\ExchangeRate;
use App\Models\Guardian;
use App\Models\Orphan;
use App\Models\Payment;
use App\Models\Sponsor;
use App\Models\Sponsorship;
use App\Models\User;

it('lets admins and officers manage core records, admins only delete', function () {
    $admin = admin();
    $officer = officer();
    $orphan = Orphan::factory()->create();

    foreach ([Orphan::class, Guardian::class, Sponsor::class, Sponsorship::class, Payment::class] as $model) {
        expect($admin->can('viewAny', $model))->toBeTrue()
            ->and($officer->can('viewAny', $model))->toBeTrue()
            ->and($officer->can('create', $model))->toBeTrue();
    }
    expect($officer->can('delete', $orphan))->toBeFalse()->and($admin->can('delete', $orphan))->toBeTrue();
});

it('keeps exchange rates, users and settings in admin hands', function () {
    $rate = ExchangeRate::factory()->create();
    expect(officer()->can('create', ExchangeRate::class))->toBeFalse()
        ->and(officer()->can('update', $rate))->toBeFalse()
        ->and(admin()->can('create', ExchangeRate::class))->toBeTrue()
        ->and(officer()->can('viewAny', User::class))->toBeFalse()
        ->and(admin()->can('viewAny', User::class))->toBeTrue();
});

it('never allows editing a recorded payment', function () {
    $s = kafalaScenario();
    expect(admin()->can('update', $s['payment']))->toBeFalse();
});

it('gives agents and sponsors no dashboard access', function (Role $role, bool $panel) {
    $user = userWithRole($role);
    expect($user->canAccessPanel(filament()->getPanel('admin')))->toBe($panel)
        ->and($user->can('viewAny', Orphan::class))->toBe($panel);
})->with([[Role::Admin, true], [Role::Officer, true], [Role::Agent, false], [Role::Sponsor, false]]);

it('blocks disabled staff from the dashboard', function () {
    $u = userWithRole(Role::Officer, ['is_active' => false]);
    expect($u->canAccessPanel(filament()->getPanel('admin')))->toBeFalse();
});

it('lets the agent see only his own deliveries and the sponsor only approved ones of his sponsorships', function () {
    $s = kafalaScenario();
    $d = recordDelivery($s);
    $otherAgent = agent();

    expect($s['agent']->can('view', $d))->toBeTrue()
        ->and($otherAgent->can('view', $d))->toBeFalse()
        ->and($s['sponsorUser']->can('view', $d))->toBeFalse(); // not approved yet

    app(ReviewDelivery::class)->approve($d, officer());
    expect($s['sponsorUser']->fresh()->can('view', $d->fresh()))->toBeTrue()
        ->and(kafalaScenario()['sponsorUser']->can('view', $d->fresh()))->toBeFalse();
});

it('only lets staff review uploaded deliveries', function () {
    $s = kafalaScenario();
    $d = recordDelivery($s);
    expect(officer()->can('review', $d))->toBeTrue()
        ->and($s['agent']->can('review', $d))->toBeFalse()
        ->and($s['sponsorUser']->can('review', $d))->toBeFalse();
    expect(Delivery::count())->toBe(1);
});
