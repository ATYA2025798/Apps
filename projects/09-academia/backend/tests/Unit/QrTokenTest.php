<?php

use App\Domain\Attendance\InvalidQrException;
use App\Domain\Attendance\QrToken;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->tokens = new QrToken('unit-test-secret-0123456789', 45);
    $this->now = CarbonImmutable::parse('2026-12-19 14:00:00', 'UTC');
});

function qrReason(callable $fn): ?string
{
    try {
        $fn();
    } catch (InvalidQrException $e) {
        return $e->reason;
    }

    return null;
}

it('round-trips a signed payload to its session id', function () {
    $qr = $this->tokens->issue(42, $this->now);
    expect($qr->payload)->toStartWith('ACA1.42.')
        ->and($qr->expiresAt->getTimestamp())->toBe($this->now->getTimestamp() + 45)
        ->and($this->tokens->verify($qr->payload, $this->now->addSeconds(44)))->toBe(42);
});

it('produces a different payload on every rotation (fresh nonce)', function () {
    expect($this->tokens->issue(1, $this->now)->payload)->not->toBe($this->tokens->issue(1, $this->now)->payload);
});

it('rejects an expired payload', function () {
    $qr = $this->tokens->issue(7, $this->now);
    expect(qrReason(fn () => $this->tokens->verify($qr->payload, $this->now->addSeconds(46))))->toBe('expired');
});

it('rejects a payload whose session id was changed', function () {
    $qr = $this->tokens->issue(7, $this->now);
    $forged = preg_replace('/^ACA1\.7\./', 'ACA1.8.', $qr->payload);
    expect(qrReason(fn () => $this->tokens->verify($forged, $this->now)))->toBe('bad_signature');
});

it('rejects a payload whose expiry was extended', function () {
    $qr = $this->tokens->issue(7, $this->now);
    $parts = explode('.', $qr->payload);
    $parts[2] = (string) ((int) $parts[2] + 3600);
    expect(qrReason(fn () => $this->tokens->verify(implode('.', $parts), $this->now->addMinutes(30))))->toBe('bad_signature');
});

it('rejects a payload signed with another secret', function () {
    $other = new QrToken('another-secret-abcdefghijkl', 45);
    $qr = $other->issue(7, $this->now);
    expect(qrReason(fn () => $this->tokens->verify($qr->payload, $this->now)))->toBe('bad_signature');
});

it('rejects a valid signature whose expiry is implausibly far ahead', function () {
    $longLived = new QrToken('unit-test-secret-0123456789', 3600);
    $qr = $longLived->issue(7, $this->now);
    expect(qrReason(fn () => $this->tokens->verify($qr->payload, $this->now)))->toBe('bad_signature');
});

it('rejects malformed payloads', function (string $payload) {
    expect(qrReason(fn () => $this->tokens->verify($payload, $this->now)))->toBe('malformed');
})->with(['', 'hello', 'ACA1.7.123.nonce', 'ACA2.7.123.nonce.sig', 'ACA1.x.123.nonce.sig', 'ACA1.7.123.n o.sig', 'https://example.com/?s=7']);

it('refuses a short secret', function () {
    new QrToken('short');
})->throws(InvalidArgumentException::class);
