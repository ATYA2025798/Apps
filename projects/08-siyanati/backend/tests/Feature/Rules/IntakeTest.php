<?php

use App\Enums\LockType;
use App\Enums\TicketStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Customer;
use App\Models\Device;
use App\Models\Warranty;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => $this->s = shop());

it('creates customer, device and a numbered ticket with a secret tracking token', function () {
    $t = intake(['customer_phone' => '0599111222', 'customer_name' => 'سامي التجريبي'], $this->s['reception']);

    expect($t->number)->toBe('S-2026-00001')
        ->and($t->status)->toBe(TicketStatus::Received)
        ->and($t->tracking_token)->toHaveLength(32)
        ->and($t->received_by)->toBe($this->s['reception']->id)
        ->and($t->customer->phone)->toBe('0599111222')
        ->and($t->device->imei)->toBe('356789012345678')
        ->and($t->events)->toHaveCount(1)
        ->and($t->due_at->greaterThan(now()))->toBeTrue();

    expect(intake()->number)->toBe('S-2026-00002');
});

it('restarts numbering every year (shop time)', function () {
    intake();
    Date::setTestNow(CarbonImmutable::parse('2027-01-01 00:30', 'Asia/Gaza'));
    expect(intake()->number)->toBe('S-2027-00001');
});

it('reuses the customer by phone and the device by IMEI', function () {
    $a = intake(['customer_phone' => '0599000111']);
    $a->update(['status' => TicketStatus::Delivered]);   // he took it home, and comes back
    $b = intake(['customer_phone' => '0599000111', 'customer_name' => 'اسم مختلف', 'imei' => '35 6789-012345678']);

    expect(Customer::count())->toBe(1)->and(Device::count())->toBe(1)
        ->and($b->device_id)->toBe($a->device_id);
});

it('refuses a device that belongs to another customer', function () {
    $other = Device::factory()->create();
    $c = Customer::factory()->create();
    intake(['customer_id' => $c->id, 'device_id' => $other->id]);
})->throws(BusinessRuleException::class);

it('keeps only known inspection items and results', function () {
    $t = intake(['intake_check' => ['screen' => 'damaged', 'camera' => 'ok', 'hack' => 'ok', 'back' => 'broken']]);
    expect($t->intake_check)->toHaveCount(8)
        ->and($t->intake_check['screen'])->toBe('damaged')
        ->and($t->intake_check['camera'])->toBe('ok')
        ->and($t->intake_check['back'])->toBe('not_checked')
        ->and($t->intake_check)->not->toHaveKey('hack');
});

it('stores the lock code encrypted (acceptance criterion)', function () {
    $t = intake(['lock_type' => 'pin', 'lock_code' => '246810']);
    $raw = DB::table('tickets')->where('id', $t->id)->value('lock_code');

    expect($raw)->not->toContain('246810')
        ->and(decrypt($raw, false))->toBe('246810')
        ->and($t->fresh()->lock_code)->toBe('246810')
        ->and($t->fresh()->toArray())->not->toHaveKey('lock_code')
        ->and($t->hasLockCode())->toBeTrue();
});

it('requires a code when a lock type is chosen and drops it for "no lock"', function () {
    expect(fn () => intake(['lock_type' => 'pattern', 'lock_code' => ' ']))->toThrow(BusinessRuleException::class);
    $t = intake(['lock_type' => 'none', 'lock_code' => '1234']);
    expect($t->lock_type)->toBe(LockType::None)->and(DB::table('tickets')->where('id', $t->id)->value('lock_code'))->toBeNull();
});

it('only assigns active technicians', function () {
    intake(['technician_id' => $this->s['reception']->id]);
})->throws(BusinessRuleException::class);

it('flags a device that comes back during an earlier warranty on the same IMEI — even for another customer', function () {
    $first = intake(['imei' => '351111111111111', 'customer_phone' => '0599000001']);
    $w = Warranty::create(['ticket_id' => $first->id, 'device_id' => $first->device_id, 'days' => 30, 'covers' => 'الشاشة', 'starts_at' => now()->subDays(5), 'ends_at' => now()->addDays(25)]);

    $again = intake(['imei' => '351111111111111', 'customer_phone' => '0599000002']);
    expect($again->warranty_claim_of)->toBe($w->id)
        ->and($again->events->first()->note)->toContain($first->number);

    $other = intake(['imei' => '352222222222222']);
    expect($other->warranty_claim_of)->toBeNull();
});

it('does not flag an expired warranty', function () {
    $first = intake(['imei' => '351111111111111']);
    Warranty::create(['ticket_id' => $first->id, 'device_id' => $first->device_id, 'days' => 30, 'covers' => 'x', 'starts_at' => now()->subDays(40), 'ends_at' => now()->subDays(10)]);
    expect(intake(['imei' => '351111111111111'])->warranty_claim_of)->toBeNull();
});

it('matches warranties by serial number for laptops', function () {
    $first = intake(['type' => 'laptop', 'brand' => 'HP', 'model' => 'ProBook 450', 'imei' => null, 'serial' => 'SN-ABC-1']);
    Warranty::create(['ticket_id' => $first->id, 'device_id' => $first->device_id, 'days' => 30, 'covers' => 'x', 'starts_at' => now(), 'ends_at' => now()->addDays(30)]);
    expect(intake(['type' => 'laptop', 'brand' => 'HP', 'model' => 'ProBook 450', 'imei' => null, 'serial' => 'SN-ABC-1'])->warranty_claim_of)->not->toBeNull();
});

it('saves the customer signature as a private PNG and intake photos', function () {
    Storage::fake('local');
    $png = 'data:image/png;base64,'.base64_encode(base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
    $t = intake(['signature' => $png, 'photos' => ['tickets/intake/a.jpg', 'tickets/intake/b.jpg']]);

    expect($t->signature_path)->toStartWith('signatures/S-2026-00001')
        ->and($t->photos()->where('stage', 'intake')->count())->toBe(2);
    Storage::disk('local')->assertExists($t->signature_path);

    expect(intake(['signature' => 'data:image/png;base64,bm90IGEgcG5n'])->signature_path)->toBeNull();
});
