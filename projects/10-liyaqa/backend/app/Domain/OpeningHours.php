<?php

namespace App\Domain;

use App\Support\Clock;
use Carbon\CarbonInterface;
use InvalidArgumentException;

/**
 * Weekly opening hours of a section, in gym-local time.
 * Shape: ["sat" => [["06:00","14:00"],["16:00","23:00"]], "fri" => [], ...]. A missing day is closed.
 * "24:00" may be used as an end time. Intervals do not cross midnight.
 */
final class OpeningHours
{
    public const DAYS = ['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat']; // index = Carbon dayOfWeek

    /** @param array<string, list<array{0: string, 1: string}>> $hours */
    public function __construct(public readonly array $hours) {}

    /** @param array<string, mixed>|null $raw */
    public static function from(?array $raw): self
    {
        $raw ??= [];
        $clean = [];
        foreach (self::DAYS as $day) {
            $clean[$day] = [];
            foreach ((array) ($raw[$day] ?? []) as $interval) {
                if (! is_array($interval) || count($interval) !== 2) {
                    throw new InvalidArgumentException("Invalid interval for $day");
                }
                [$from, $to] = array_values($interval);
                if (! self::validTime($from) || ! self::validTime($to) || self::minutes($from) >= self::minutes($to)) {
                    throw new InvalidArgumentException("Invalid interval $from-$to for $day");
                }
                $clean[$day][] = [$from, $to];
            }
        }

        return new self($clean);
    }

    public static function isValid(?array $raw): bool
    {
        try {
            self::from($raw);

            return true;
        } catch (InvalidArgumentException) {
            return false;
        }
    }

    public function isOpenAt(CarbonInterface $instant): bool
    {
        $local = Clock::local($instant);
        $day = self::DAYS[$local->dayOfWeek];
        $m = $local->hour * 60 + $local->minute;
        foreach ($this->hours[$day] ?? [] as [$from, $to]) {
            if ($m >= self::minutes($from) && $m < self::minutes($to)) {
                return true;
            }
        }

        return false;
    }

    /** Human summary for one day, e.g. "06:00–14:00، 16:00–23:00" or null when closed. */
    public function describeDay(string $day): ?string
    {
        $parts = array_map(fn ($i) => $i[0].'–'.$i[1], $this->hours[$day] ?? []);

        return $parts ? implode('، ', $parts) : null;
    }

    private static function validTime(mixed $t): bool
    {
        return is_string($t) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$|^24:00$/', $t) === 1;
    }

    private static function minutes(string $t): int
    {
        [$h, $m] = explode(':', $t);

        return (int) $h * 60 + (int) $m;
    }
}
