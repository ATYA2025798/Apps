<?php

use App\Actions\Sales\RecordSale;

beforeEach(function () {
    $this->s = store();
    app(RecordSale::class)->handle($this->s['cashier'], salePayload([[$this->s['milk'], 3]]));
});

it('exports the report as an Arabic PDF for the owner', function () {
    $res = $this->actingAs($this->s['owner'])->get(route('exports.report.pdf'))->assertOk();
    expect($res->headers->get('Content-Type'))->toBe('application/pdf')
        ->and(substr($res->getContent(), 0, 4))->toBe('%PDF');
});

it('exports the report as xlsx with the right totals', function () {
    $from = now('Asia/Gaza')->startOfMonth()->toDateString();
    $res = $this->actingAs($this->s['owner'])->get(route('exports.report.xlsx', ['from' => $from, 'to' => now('Asia/Gaza')->toDateString()]))->assertOk();
    $path = $res->baseResponse->getFile()->getPathname();
    $zip = new ZipArchive;
    expect($zip->open($path))->toBeTrue();
    expect($zip->getFromName('xl/worksheets/sheet1.xml'))->toContain('<v>19.5</v>')
        ->and($zip->getFromName('xl/worksheets/sheet3.xml'))->toContain('حليب');
});

it('keeps exports away from cashiers and guests', function () {
    $this->actingAs($this->s['cashier'])->get(route('exports.report.pdf'))->assertForbidden();
    $this->actingAs($this->s['cashier'])->get(route('exports.labels', ['ids' => $this->s['milk']->id]))->assertForbidden();
    auth()->logout();
    $this->get(route('exports.report.xlsx'))->assertRedirect();
});

it('prints barcode labels only for the owner\'s own products', function () {
    $other = store();
    $this->actingAs($this->s['owner'])->get(route('exports.labels', ['ids' => $this->s['milk']->id.','.$other['milk']->id, 'copies' => 2]))
        ->assertOk()->assertSee('<svg', false)->assertSee('حليب')->assertSee('6.50')
        ->assertDontSee($other['milk']->barcode);
});

it('gives label names room for Arabic marks above the letters (no clipped hamza)', function () {
    $html = $this->actingAs($this->s['owner'])->get(route('exports.labels', ['ids' => $this->s['milk']->id]))->assertOk()->getContent();
    preg_match('/\.name\s*\{([^}]*)\}/', $html, $m);
    $css = $m[1] ?? '';
    preg_match('/line-height:\s*([\d.]+)/', $css, $lh);
    // Tajawal's ascent is 0.64em while «أ» reaches ~1.07em: a clipped box needs leading + top padding.
    expect((float) ($lh[1] ?? 0))->toBeGreaterThanOrEqual(1.5)
        ->and($css)->toContain('padding-top')
        ->and($css)->toContain('line-clamp: 2');
});
