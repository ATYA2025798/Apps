<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use App\Support\Clock;
use Carbon\CarbonInterface;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum ExpiryBand: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Expired = 'expired';
    case Within30 = 'd30';
    case Within90 = 'd90';
    case Ok = 'ok';

    public static function translationKey(): string
    {
        return 'expiry_band';
    }

    public function color(): string
    {
        return match ($this) {
            self::Expired => 'danger',
            self::Within30 => 'danger',
            self::Within90 => 'warning',
            self::Ok => 'success',
        };
    }

    public static function forDate(CarbonInterface $expiry, ?CarbonInterface $today = null): self
    {
        $today = ($today ?? Clock::today())->copy()->startOfDay();
        $days = (int) $today->diffInDays($expiry->copy()->startOfDay(), false);

        return match (true) {
            $days < 0 => self::Expired,
            $days <= 30 => self::Within30,
            $days <= 90 => self::Within90,
            default => self::Ok,
        };
    }
}
