<?php

namespace App\Domain\Queue;

use Carbon\CarbonImmutable;

/** One waiting ticket as seen by the merge algorithm (no Eloquent, so it is unit-testable). */
final readonly class QueueEntry
{
    public function __construct(
        public int $id,
        public CarbonImmutable $checkedInAt,
        public ?CarbonImmutable $appointmentAt = null, // null = walk-in
        public ?CarbonImmutable $promotedAt = null,
    ) {}

    public static function walkIn(int $id, CarbonImmutable $checkedInAt, ?CarbonImmutable $promotedAt = null): self
    {
        return new self($id, $checkedInAt, null, $promotedAt);
    }

    public static function appointment(int $id, CarbonImmutable $appointmentAt, CarbonImmutable $checkedInAt, ?CarbonImmutable $promotedAt = null): self
    {
        return new self($id, $checkedInAt, $appointmentAt, $promotedAt);
    }

    public function hasAppointment(): bool
    {
        return $this->appointmentAt !== null;
    }
}
