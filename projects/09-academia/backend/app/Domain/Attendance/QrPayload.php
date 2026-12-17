<?php

namespace App\Domain\Attendance;

use Carbon\CarbonImmutable;

final class QrPayload
{
    public function __construct(
        public readonly string $payload,
        public readonly int $sessionId,
        public readonly CarbonImmutable $expiresAt,
    ) {}
}
