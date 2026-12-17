<?php

namespace App\Filament\Concerns;

use Filament\Forms\Components\TextInput;

/** Money input: shown in major units, stored in integer minor units. */
final class MoneyField
{
    public static function make(string $name, string $label): TextInput
    {
        return TextInput::make($name)->label($label)->numeric()->minValue(0)->step('0.01')
            ->formatStateUsing(fn ($state) => $state !== null ? $state / 100 : null)
            ->dehydrateStateUsing(fn ($state) => (int) round(((float) $state) * 100));
    }
}
