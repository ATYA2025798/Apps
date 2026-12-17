<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum PaymentPlan: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Full = 'full';
    case Installments = 'installments';

    public static function translationKey(): string
    {
        return 'payment_plan';
    }

    public function color(): string
    {
        return match ($this) {
            self::Full => 'primary',
            self::Installments => 'warning',
        };
    }
}
