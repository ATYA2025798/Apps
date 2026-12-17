<?php

namespace App\Support;

use App\Models\Setting;
use InvalidArgumentException;

/**
 * Portion = f(members_count), configured as "max_members:portions" pairs, e.g. "3:1,6:2,*:3"
 * meaning 1–3 members → 1 portion, 4–6 → 2, 7+ → 3.
 */
final class PortionRules
{
    /** @param list<array{max: int|null, portions: int}> $tiers */
    private function __construct(public readonly array $tiers) {}

    public static function current(): self
    {
        return self::parse((string) Setting::get('portion_rules'));
    }

    public static function parse(string $rule): self
    {
        $tiers = [];
        $prevMax = 0;
        foreach (array_filter(array_map('trim', explode(',', $rule))) as $part) {
            if (! preg_match('/^(\d+|\*)\s*:\s*(\d+)$/', $part, $m)) {
                throw new InvalidArgumentException("Invalid portion tier [$part]");
            }
            $max = $m[1] === '*' ? null : (int) $m[1];
            $portions = (int) $m[2];
            if ($portions < 1 || ($max !== null && $max <= $prevMax) || ($tiers && end($tiers)['max'] === null)) {
                throw new InvalidArgumentException("Portion tiers must be ascending and end with '*' [$rule]");
            }
            $tiers[] = ['max' => $max, 'portions' => $portions];
            $prevMax = $max ?? PHP_INT_MAX;
        }
        if (! $tiers || end($tiers)['max'] !== null) {
            throw new InvalidArgumentException("Portion rule must end with '*:N' [$rule]");
        }

        return new self($tiers);
    }

    public static function isValid(string $rule): bool
    {
        try {
            self::parse($rule);

            return true;
        } catch (InvalidArgumentException) {
            return false;
        }
    }

    public function portionsFor(int $members): int
    {
        $members = max(1, $members);
        foreach ($this->tiers as $tier) {
            if ($tier['max'] === null || $members <= $tier['max']) {
                return $tier['portions'];
            }
        }

        return end($this->tiers)['portions'];
    }

    /** Human readable: "1–3 ← 1 · 4–6 ← 2 · 7+ ← 3" */
    public function describe(): string
    {
        $out = [];
        $from = 1;
        foreach ($this->tiers as $t) {
            $out[] = ($t['max'] === null ? $from.'+' : $from.'–'.$t['max']).' → '.$t['portions'];
            $from = ($t['max'] ?? 0) + 1;
        }

        return implode(' · ', $out);
    }

    /** @return list<array{max: int|null, portions: int}> for the mobile app's local calculation */
    public function toArray(): array
    {
        return $this->tiers;
    }
}
