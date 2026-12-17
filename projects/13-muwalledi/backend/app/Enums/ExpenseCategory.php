<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum ExpenseCategory: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Maintenance = 'maintenance';
    case Salary = 'salary';
    case Oil = 'oil';
    case Parts = 'parts';
    case Other = 'other';

    public static function translationKey(): string
    {
        return 'expense_category';
    }

    public function color(): string
    {
        return match ($this) {
            self::Maintenance => 'warning',
            self::Salary => 'info',
            self::Oil => 'gray',
            self::Parts => 'primary',
            self::Other => 'gray',
        };
    }
}
