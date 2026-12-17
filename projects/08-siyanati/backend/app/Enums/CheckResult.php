<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum CheckResult: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Ok = 'ok';
    case Damaged = 'damaged';
    case NotChecked = 'not_checked';

    public static function translationKey(): string
    {
        return 'check_result';
    }

    public function color(): string
    {
        return match ($this) {
            self::Ok => 'success',
            self::Damaged => 'danger',
            self::NotChecked => 'gray',
        };
    }

    /** Items of the intake inspection (spec §2 "فحص الاستلام"), in display order. */
    public const ITEMS = ['screen', 'touch', 'back', 'camera', 'charging', 'speaker', 'microphone', 'buttons'];

    /** @return array<string, string> a fresh inspection with every item "not checked" */
    public static function blankInspection(): array
    {
        return array_fill_keys(self::ITEMS, self::NotChecked->value);
    }
}
