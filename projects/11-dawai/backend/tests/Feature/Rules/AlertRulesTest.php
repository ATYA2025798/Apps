<?php

use App\Actions\Patient\NotifyAvailability;
use App\Models\AvailabilityAlert;
use App\Notifications\MedicineAvailable;
use App\Queries\PublicAvailability;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
    $this->n = network();
});

function alertFor($user, array $attrs): AvailabilityAlert
{
    return AvailabilityAlert::query()->create(['user_id' => $user->id] + $attrs);
}

it('notifies once when the medicine arrives in a pharmacy inside the alert district, then closes the alert', function () {
    $alert = alertFor($this->n['patient'], ['medicine_id' => $this->n['amox']->id, 'district' => 'حي الندى']);

    receive($this->n['pharmA'], $this->n['amox'], 10);
    receive($this->n['pharmA'], $this->n['amox'], 10); // second arrival: no second notification

    Notification::assertSentToTimes($this->n['patient'], MedicineAvailable::class, 1);
    expect($alert->fresh()->notified_at)->not->toBeNull()->and($alert->fresh()->notified_pharmacy_id)->toBe($this->n['a']->id);
});

it('ignores arrivals outside the district or radius', function () {
    alertFor($this->n['patient'], ['medicine_id' => $this->n['amox']->id, 'district' => 'حي النخيل']);
    alertFor($p2 = patient(), ['medicine_id' => $this->n['amox']->id, 'lat' => 31.40, 'lng' => 34.30, 'radius_km' => 3]);

    receive($this->n['pharmA'], $this->n['amox'], 10);

    Notification::assertNothingSent();
});

it('matches radius alerts by distance', function () {
    alertFor($this->n['patient'], ['medicine_id' => $this->n['amox']->id, 'lat' => 31.5200, 'lng' => 34.4440, 'radius_km' => 2]);
    receive($this->n['pharmB'], $this->n['amox'], 10); // ~1.6 km away
    Notification::assertSentTo($this->n['patient'], MedicineAvailable::class);
});

it('matches alerts by active ingredient (any brand)', function () {
    alertFor($this->n['patient'], ['active_ingredient_id' => $this->n['generic']->active_ingredient_id]);
    receive($this->n['pharmB'], $this->n['generic'], 3);
    Notification::assertSentTo($this->n['patient'], MedicineAvailable::class, fn ($n) => $n->medicine->id === $this->n['generic']->id);
});

it('never notifies from a pharmacy hidden from public search', function () {
    alertFor($this->n['patient'], ['medicine_id' => $this->n['amox']->id]);
    receive($this->n['ownerC'], $this->n['amox'], 10);
    Notification::assertNothingSent();
    expect(AvailabilityAlert::sole()->notified_at)->toBeNull();
});

it('lists alternatives with the same ingredient and strength, same form first', function () {
    $alts = app(PublicAvailability::class)->alternatives($this->n['panadolish']);
    expect($alts->pluck('id')->all())->toBe([$this->n['generic']->id, $this->n['syrup']->id])
        ->and($alts->first()->same_form)->toBeTrue()
        ->and($alts->last()->same_form)->toBeFalse(); // "500mg" syrup = same strength, other form
});

it('returns 0 when the stock is not sellable', function () {
    expiredBatch($this->n['a'], $this->n['amox'], 9);
    expect(app(NotifyAvailability::class)->handle($this->n['a'], $this->n['amox']))->toBe(0);
});
