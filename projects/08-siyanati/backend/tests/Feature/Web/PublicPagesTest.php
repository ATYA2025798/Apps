<?php

use App\Actions\Tickets\ChangeStatus;
use App\Actions\Tickets\SendQuote;
use App\Enums\QuoteStatus;
use App\Enums\TicketStatus as S;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->s = shop();
    $this->t = intake(['technician_id' => $this->s['tech']->id, 'customer_phone' => '0599777666', 'customer_name' => 'هالة التجريبية']);
    $this->t = app(ChangeStatus::class)->handle($this->t, S::Diagnosing, $this->s['tech'], 'ملاحظة داخلية سرية', false)['ticket'];
    $this->q = app(SendQuote::class)->handle($this->t, [['description' => 'شاشة أصلية', 'qty' => 1, 'unit_price' => 21000]], $this->s['tech'])['quote'];
    $this->url = '/s/'.$this->t->tracking_token;
});

it('shows status, timeline and the quote — without internal notes, phone or technician', function () {
    $this->get($this->url)->assertOk()
        ->assertSee($this->t->number)->assertSee('Galaxy A14')
        ->assertSee('بانتظار موافقتك')->assertSee('شاشة أصلية')->assertSee('210 ₪')
        ->assertSee('أوافق على السعر')
        ->assertDontSee('ملاحظة داخلية سرية')->assertDontSee('0599777666')->assertDontSee('الفني الأول')
        ->assertHeader('Content-Type', 'text/html; charset=utf-8');
});

it('lets the customer approve from the page; the time is recorded', function () {
    $this->post($this->url.'/decision', ['quote_id' => $this->q->id, 'decision' => 'approve', 'comment' => 'موافق'])
        ->assertRedirect($this->url)->assertSessionHas('decided', 'approve');

    expect($this->t->fresh()->status)->toBe(S::Approved)
        ->and($this->q->fresh()->status)->toBe(QuoteStatus::Approved)
        ->and($this->q->fresh()->decided_at)->not->toBeNull();
    $this->get($this->url)->assertSee('وافقت على العرض')->assertDontSee('أوافق على السعر');
});

it('lets the customer reject; a second answer is refused politely', function () {
    $this->post($this->url.'/decision', ['quote_id' => $this->q->id, 'decision' => 'reject'])->assertRedirect($this->url);
    expect($this->t->fresh()->status)->toBe(S::RejectedByCustomer);
    $this->post($this->url.'/decision', ['quote_id' => $this->q->id, 'decision' => 'approve'])->assertSessionHasErrors('quote');
    expect($this->t->fresh()->status)->toBe(S::RejectedByCustomer);
});

it('returns 404 for unknown or malformed tokens', function () {
    $this->get('/s/'.Str::random(32))->assertNotFound();
    $this->get('/s/short')->assertNotFound();
    $this->post('/s/'.Str::random(32).'/decision', ['quote_id' => 1, 'decision' => 'approve'])->assertNotFound();
});

it('serves the same data as JSON and accepts the decision through the API', function () {
    $this->getJson('/api/v1'.$this->url)->assertOk()
        ->assertJsonPath('data.status.value', 'waiting_approval')
        ->assertJsonPath('data.quote.pending', true)
        ->assertJsonCount(2, 'data.timeline')     // the internal "diagnosing" note is hidden, the event itself is public=false
        ->assertJsonMissingPath('data.customer');
    $this->postJson('/api/v1'.$this->url.'/decision', ['quote_id' => $this->q->id, 'decision' => 'approve'])
        ->assertOk()->assertJsonPath('data.status.value', 'approved');
    $this->postJson('/api/v1'.$this->url.'/decision', ['quote_id' => $this->q->id, 'decision' => 'maybe'])->assertStatus(422);
});

it('prints an 80 mm Arabic receipt with the tracking QR for staff only', function () {
    $this->get(route('receipt', $this->t))->assertRedirect('/admin/login');

    $this->actingAs($this->s['reception']);
    $html = $this->get(route('receipt', $this->t))->assertOk()
        ->assertSee('<html lang="ar" dir="rtl">', false)
        ->assertSee('size: 80mm auto', false)
        ->assertSee('IBM Plex Sans Arabic')
        ->assertSee('إيصال استلام جهاز')->assertSee($this->t->number)->assertSee('هالة التجريبية')
        ->assertSee('امسح الرمز لمتابعة جهازك')
        ->getContent();
    expect($html)->toContain('<svg')->not->toContain('lock_code');

    $this->actingAs($this->s['tech2']);
    $this->get(route('receipt', $this->t))->assertForbidden();
});

it('serves the signature only to staff who may see the ticket', function () {
    Storage::fake('local');
    $png = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
    $t = intake(['signature' => $png]);
    $this->get(route('signature.show', $t))->assertRedirect('/admin/login');
    $this->actingAs($this->s['reception'])->get(route('signature.show', $t))->assertOk();
    $this->actingAs($this->s['tech'])->get(route('signature.show', $t))->assertForbidden();
});

it('rate-limits the public page', function () {
    for ($i = 0; $i < 30; $i++) {
        $this->get($this->url)->assertOk();
    }
    $this->get($this->url)->assertStatus(429);
});

// UI review (2026-12-17): progress must fill from the inline start (right in Arabic).
it('fills the progress steps from the inline start of an RTL page', function () {
    $html = $this->get($this->url)->assertOk()->getContent();
    expect($html)->toContain('<html lang="ar" dir="rtl">');
    preg_match('/<div class="steps"[^>]*>(.*?)<\/div>/s', $html, $m);
    $classes = [];
    preg_match_all('/<i class="(on)?"><\/i>/', $m[1], $classes);
    $on = array_map(fn ($c) => $c === 'on', $classes[1]);
    expect($on)->toHaveCount(6)->and($on[0])->toBeTrue()          // first segment in DOM order = inline start
        ->and(array_values(array_filter($on)))->toEqual(array_fill(0, count(array_filter($on)), true))
        ->and(array_search(false, $on, true))->toBe(count(array_filter($on)));   // filled segments are contiguous from the start
    expect($html)->not->toMatch('/\.steps\s*\{[^}]*direction\s*:\s*ltr/');
});
