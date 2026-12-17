<?php

/*
 * Spec §8 acceptance criteria — one test (or more) per criterion, named after it.
 */

use App\Actions\Certificates\IssueCertificate;
use App\Actions\Certificates\RevokeCertificate;
use App\Actions\Payments\RecordPayment;
use App\Actions\Sessions\OpenSession;
use App\Domain\Attendance\QrToken;
use App\Enums\PaymentMethod;
use App\Models\Attendance;
use App\Models\Certificate;
use App\Services\Pdf\CertificatePdf;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->a = academy();
    $this->session = app(OpenSession::class)->handle($this->a['today'], $this->a['trainerUser']);
    $this->token = $this->a['studentUser']->createToken('t')->plainTextToken;
});

function certificateFor(array $a): Certificate
{
    $a['group']->sessions()->limit(4)->get()->each(function ($s) use ($a) {
        $s->update(['status' => 'closed']);
        Attendance::create(['group_session_id' => $s->id, 'student_id' => $a['student']->id, 'status' => 'present', 'method' => 'manual']);
    });
    app(RecordPayment::class)->handle($a['enrollment']->installments[0], PaymentMethod::Cash, $a['registrar']);
    $a['group']->update(['status' => 'finished']);

    return app(IssueCertificate::class)->handle($a['enrollment']->refresh(), $a['registrar']);
}

it('AC1: rejects an expired QR (HMAC test)', function () {
    $payload = app(QrToken::class)->issue($this->session->id, CarbonImmutable::now())->payload;
    $this->travel(46)->seconds();
    $this->withToken($this->token)->postJson('/api/v1/attendance/scan', ['payload' => $payload])
        ->assertStatus(422)->assertJsonPath('errors.payload.0', __('academia.qr.expired'));
    expect(Attendance::count())->toBe(0);
});

it('AC1: rejects a modified QR (HMAC test)', function () {
    $payload = app(QrToken::class)->issue($this->session->id, CarbonImmutable::now())->payload;
    $tampered = substr($payload, 0, -1).(str_ends_with($payload, 'A') ? 'B' : 'A');
    $this->withToken($this->token)->postJson('/api/v1/attendance/scan', ['payload' => $tampered])
        ->assertStatus(422)->assertJsonPath('errors.payload.0', __('academia.qr.bad_signature'));
    expect(Attendance::count())->toBe(0);
});

it('AC2: no double attendance for a session', function () {
    $qr = fn () => app(QrToken::class)->issue($this->session->id, CarbonImmutable::now())->payload;
    $this->withToken($this->token)->postJson('/api/v1/attendance/scan', ['payload' => $qr()])->assertCreated()->assertJsonPath('already_recorded', false);
    $this->travel(31)->seconds(); // next rotation
    $this->withToken($this->token)->postJson('/api/v1/attendance/scan', ['payload' => $qr()])->assertOk()->assertJsonPath('already_recorded', true);
    expect(Attendance::where('group_session_id', $this->session->id)->count())->toBe(1);
});

it('AC3: a revoked certificate shows "ملغاة" on the verify page', function () {
    $c = certificateFor($this->a);
    $this->get('/verify/'.$c->verify_token)->assertOk()->assertSee(__('academia.certificate.valid'))->assertSee('data-status="valid"', false);

    app(RevokeCertificate::class)->handle($c, 'خطأ في البيانات');
    $this->get('/verify/'.$c->verify_token)->assertOk()
        ->assertSee('ملغاة')->assertSee('data-status="revoked"', false)
        ->assertSee($this->a['student']->name)->assertSee('دورة الاختبار')->assertSee($c->serial);
});

it('AC4: the certificate PDF renders Arabic correctly with embedded fonts', function () {
    $c = certificateFor($this->a);
    $pdf = app(CertificatePdf::class)->render($c);
    expect(substr($pdf, 0, 5))->toBe('%PDF-');

    $dir = sys_get_temp_dir().'/academia-'.uniqid();
    mkdir($dir);
    file_put_contents($dir.'/c.pdf', $pdf);
    if (! is_executable('/usr/bin/pdftotext')) {
        $this->markTestSkipped('pdftotext (poppler-utils) not installed');
    }
    $fonts = shell_exec('pdffonts '.escapeshellarg($dir.'/c.pdf'));
    $text = Normalizer::normalize((string) shell_exec('pdftotext '.escapeshellarg($dir.'/c.pdf').' -'), Normalizer::FORM_KC);
    // Both fonts are embedded subsets (Amiri PDF for the certificate body, IBM Plex Sans Arabic for header/footer).
    expect($fonts)->toContain('AmiriPDF')->toContain('IBMPlexSansArabic');
    // Text set in IBM Plex (academy name) is shaped into Arabic presentation forms (NFKC maps them back to letters;
    // pdftotext may insert spaces between glyph runs, hence the whitespace-free comparison).
    // Amiri's contextual glyphs extract as private-use codes, so they are checked visually (docs/screenshots/certificate.png).
    $compact = preg_replace('/\s+/u', '', $text);
    expect($compact)->toContain('أكاديمية')->toContain('التدريب')->and($text)->toContain($c->serial);
    // Landscape A4: 842 × 595 pt
    expect(shell_exec('pdfinfo '.escapeshellarg($dir.'/c.pdf')))->toMatch('/Page size:\s+841\.89 x 595\.28/');
    array_map('unlink', glob($dir.'/*'));
    rmdir($dir);
});

it('AC4: a revoked certificate PDF carries the "ملغاة" stamp', function () {
    $c = certificateFor($this->a);
    app(RevokeCertificate::class)->handle($c, 'سبب');
    $path = tempnam(sys_get_temp_dir(), 'cert');
    file_put_contents($path, app(CertificatePdf::class)->render($c->refresh()));
    expect(Normalizer::normalize((string) shell_exec('pdftotext '.escapeshellarg($path).' -'), Normalizer::FORM_KC))->toContain('ملغاة');
    unlink($path);
})->skip(! is_executable('/usr/bin/pdftotext'), 'pdftotext not installed');

it('E2E: keeps the closing quote of a course title that ends with a Latin word («… Laravel»)', function () {
    $this->a['course']->update(['title' => 'تطوير تطبيقات الويب باستخدام Laravel']);
    $c = certificateFor($this->a);
    $path = tempnam(sys_get_temp_dir(), 'cert');
    file_put_contents($path, app(CertificatePdf::class)->render($c->refresh()));
    $text = (string) shell_exec('pdftotext '.escapeshellarg($path).' -');
    unlink($path);
    // Visual order, RTL line: the logical closing » is drawn (mirrored) as « right before "Laravel".
    // Before the fix mPDF resolved it LTR and drew a stray glyph there instead.
    expect($text)->toContain('«Laravel');
})->skip(! is_executable('/usr/bin/pdftotext'), 'pdftotext not installed');
