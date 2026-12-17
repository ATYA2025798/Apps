<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum MedicineForm: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Tablet = 'tablet';
    case Capsule = 'capsule';
    case Syrup = 'syrup';
    case Suspension = 'suspension';
    case Injection = 'injection';
    case Cream = 'cream';
    case Drops = 'drops';
    case Inhaler = 'inhaler';
    case Suppository = 'suppository';
    case Sachet = 'sachet';

    public static function translationKey(): string
    {
        return 'medicine_form';
    }

    public function color(): string
    {
        return match ($this) {
            self::Tablet => 'primary',
            self::Capsule => 'primary',
            self::Syrup => 'info',
            self::Suspension => 'info',
            self::Injection => 'danger',
            self::Cream => 'warning',
            self::Drops => 'info',
            self::Inhaler => 'success',
            self::Suppository => 'gray',
            self::Sachet => 'gray',
        };
    }
}
