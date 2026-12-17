<?php

use App\Actions\Drivers\RecordDriverLocation;
use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Models\Merchant;
use Illuminate\Support\Facades\Storage;

// Acceptance criterion: "صفحة التتبع لا تكشف هاتف الزبون أو عنوانه الكامل".

beforeEach(function () {
    $this->withHeader('Accept-Language', 'ar');
    $this->w = wassel();
    $this->order = makeOrder($this->w, 5000, [
        'customer_phone' => '0597555123', 'customer_name' => 'هالة الزين',
        'address_description' => 'شارع الوحدة، عمارة الأمل، الطابق الرابع، شقة 12',
    ]);
});

it('shows status, merchant and zone without the customer phone, name or full address', function () {
    $html = $this->get('/t/'.$this->order->tracking_token)->assertOk()
        ->assertSee($this->order->number)->assertSee($this->w['merchant']->name)->assertSee('الرمال')
        ->getContent();

    expect($html)->not->toContain('0597555123')
        ->and($html)->not->toContain('597555123')
        ->and($html)->not->toContain('هالة')
        ->and($html)->not->toContain('عمارة الأمل')
        ->and($html)->not->toContain('شقة 12');
});

it('the JSON feed exposes only whitelisted fields', function () {
    $o = advance($this->w, $this->order, OrderStatus::OnTheWay);
    app(RecordDriverLocation::class)->handle($this->w['driver']->refresh(), 31.512345, 34.456789);

    $json = $this->getJson('/api/v1/track/'.$o->tracking_token)->assertOk()->json('data');
    expect(array_keys($json))->toEqualCanonicalizing(['number', 'status', 'status_label', 'merchant', 'zone', 'steps', 'driver', 'location', 'amount_to_pay', 'amount_to_pay_label', 'message', 'updated_at', 'updated_at_label'])
        ->and($json['driver'])->toBe(['first_name' => 'سامر', 'vehicle' => 'دراجة نارية', 'phone' => $this->w['driver']->phone])
        ->and($json['location'])->toMatchArray(['lat' => 31.5123, 'lng' => 34.4568]);
    $raw = json_encode($json, JSON_UNESCAPED_UNICODE);
    expect($raw)->not->toContain('0597555123')->not->toContain('عمارة الأمل')->not->toContain('الكحلوت');
});

it('shows the map only while on the way', function () {
    $o = advance($this->w, $this->order, OrderStatus::PickedUp);
    expect($this->getJson('/api/v1/track/'.$o->tracking_token)->json('data.location'))->toBeNull();

    $o = advance($this->w, $o, OrderStatus::OnTheWay);
    app(RecordDriverLocation::class)->handle($this->w['driver']->refresh(), 31.5, 34.45);
    expect($this->getJson('/api/v1/track/'.$o->tracking_token)->json('data.location'))->not->toBeNull();

    $o = advance($this->w, $o, OrderStatus::Delivered);
    $d = $this->getJson('/api/v1/track/'.$o->tracking_token)->json('data');
    expect($d['location'])->toBeNull()->and($d['driver']['phone'])->toBeNull()->and($d['amount_to_pay'])->toBeNull()
        ->and(collect($d['steps'])->every(fn ($s) => $s['done']))->toBeTrue();
});

it('hides a stale location', function () {
    $o = advance($this->w, $this->order, OrderStatus::OnTheWay);
    app(RecordDriverLocation::class)->handle($this->w['driver']->refresh(), 31.5, 34.45);
    $this->travel(11)->minutes();
    expect($this->getJson('/api/v1/track/'.$o->tracking_token)->json('data.location'))->toBeNull();
});

it('explains a failed attempt', function () {
    $o = advance($this->w, $this->order, OrderStatus::Failed, ['reason' => 'postponed']);
    $this->getJson('/api/v1/track/'.$o->tracking_token)->assertJsonPath('data.message', __('wassel.public.failed', ['reason' => 'طلب التأجيل']));
});

it('404 for unknown or malformed tokens', function () {
    $this->get('/t/'.str_repeat('a', 32))->assertNotFound();
    $this->get('/t/short')->assertNotFound();
    $this->getJson('/api/v1/track/'.str_repeat('b', 32))->assertNotFound();
});

it('the page stays light (< 100 KB without Leaflet, which loads only with a map)', function () {
    $html = $this->get('/t/'.$this->order->tracking_token)->getContent();
    expect(strlen($html))->toBeLessThan(100_000)->and($html)->not->toContain('<script src="'.asset('vendor/leaflet/leaflet.js'));
});

it('proof photos are only for signed-in users allowed to see the order', function () {
    Storage::fake('local');
    $o = advance($this->w, $this->order, OrderStatus::OnTheWay);
    Storage::disk('local')->put('proofs/'.$o->id.'/p.jpg', 'img');
    $o = advance($this->w, $o, OrderStatus::Delivered, ['photo_path' => 'proofs/'.$o->id.'/p.jpg']);
    $event = $o->events()->reorder()->where('status', 'delivered')->first();

    $this->get(route('media.event', $event))->assertRedirect();
    $this->actingAs($this->w['dispatcher'])->get(route('media.event', $event))->assertOk();
    $other = userWithRole(Role::Merchant, ['merchant_id' => Merchant::factory()->create()->id]);
    $this->actingAs($other)->get(route('media.event', $event))->assertForbidden();
});

// E2E 2026-12-17: after delivery the page still said "amount to pay on delivery: 60 ₪" and showed an empty
// "call the driver" button (a.call {display:flex} overrode the hidden attribute).
it('after delivery shows nothing due and hides the call button', function () {
    $o = advance($this->w, $this->order, OrderStatus::Delivered);
    $d = $this->getJson('/api/v1/track/'.$o->tracking_token)->json('data');
    expect($d['amount_to_pay_label'])->toBe(__('wassel.public.nothing_due'))
        ->and($d['amount_to_pay_label'])->not->toContain('60.00');

    $html = $this->get('/t/'.$o->tracking_token)->assertOk()->getContent();
    expect($html)->toContain('[hidden] { display:none !important; }')
        ->and($html)->toMatch('/<a id="call"[^>]*hidden/')
        ->and($html)->not->toContain(__('wassel.public.to_pay', ['amount' => '60.00 ₪']));
});

it('sizes the status badge for Cairo so the Arabic label stays inside the pill', function () {
    $html = $this->get('/t/'.$this->order->tracking_token)->assertOk()->getContent();
    expect($html)->toMatch('/\.badge \{[^}]*line-height:1\.9;[^}]*white-space:nowrap;/');
});
