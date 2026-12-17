<?php

namespace App\Filament\Support;

use App\Support\Money;
use Filament\Forms\Components\TextInput;

/** Shekel input (₪, 2 decimals) stored as integer agorot. */
final class MoneyInput
{
    public static function make(string $name, ?string $label = null): TextInput
    {
        return TextInput::make($name)
            ->label($label ?? __('admin.fields.'.$name))
            ->numeric()->minValue(0)->maxValue(100000)->step(0.5)
            ->extraInputAttributes(['dir' => 'ltr'])
            ->formatStateUsing(fn ($state) => $state === null ? null : Money::toMajor((int) $state))
            ->dehydrateStateUsing(fn ($state) => $state === null || $state === '' ? null : Money::toMinor($state));
    }
}
