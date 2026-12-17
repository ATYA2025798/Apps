<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum InstallmentState: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Paid = 'paid';
    case Upcoming = 'upcoming';
    case DueSoon = 'due_soon';
    case Overdue = 'overdue';

    public static function translationKey(): string
    {
        return 'installment_state';
    }

    public function color(): string
    {
        return match ($this) {
            self::Paid => 'success',
            self::Upcoming => 'gray',
            self::DueSoon => 'warning',
            self::Overdue => 'danger',
        };
    }
}
