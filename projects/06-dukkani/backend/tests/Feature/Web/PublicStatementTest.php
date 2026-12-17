<?php

use App\Actions\Ledger\RecordAdjustment;
use App\Actions\Ledger\RecordPayment;
use App\Support\Statement;

beforeEach(fn () => $this->s = store());

it('shows the customer his own balance and entries through the token link', function () {
    app(RecordAdjustment::class)->handle($this->s['customer'], $this->s['owner'], 5000, 'رصيد افتتاحي');
    app(RecordPayment::class)->handle($this->s['customer'], $this->s['cashier'], ['amount_minor' => 1250]);
    $neighbour = customer($this->s['shop'], ['name' => 'جار فضولي']);
    app(RecordAdjustment::class)->handle($neighbour, $this->s['owner'], 9900, 'x');

    $this->get($this->s['customer']->statementUrl())->assertOk()
        ->assertSee('زبون تجريبي')->assertSee('37.50')->assertSee($this->s['shop']->name)
        ->assertDontSee('جار فضولي')->assertDontSee('99.00')
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
});

it('returns 404 for an unknown or short token, and the old link dies after regeneration', function () {
    $this->get('/s/'.str_repeat('a', 40))->assertNotFound();
    $this->get('/s/abc')->assertNotFound();
    $old = $this->s['customer']->statementUrl();
    $this->s['customer']->regenerateToken();
    $this->get($old)->assertNotFound();
    $this->get($this->s['customer']->fresh()->statementUrl())->assertOk();
});

it('builds the WhatsApp message "رصيدك لدى دكان X هو Y ₪" with the statement link', function () {
    app(RecordAdjustment::class)->handle($this->s['customer'], $this->s['owner'], 12_345, 'x');
    $msg = Statement::message($this->s['customer']);
    $url = Statement::whatsappUrl($this->s['customer']);

    expect($msg)->toContain('رصيدك لدى دكان '.$this->s['shop']->name.' هو 123.45 ₪')->toContain($this->s['customer']->statementUrl())
        ->and($url)->toStartWith('https://wa.me/970'.substr($this->s['customer']->phone, 1).'?text=');
    $this->s['customer']->update(['phone' => null]);
    expect(Statement::whatsappUrl($this->s['customer']))->toBeNull();
});
