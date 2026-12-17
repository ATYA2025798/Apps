<?php

namespace App\Filament\Concerns;

use App\Exceptions\BusinessRuleException;
use Filament\Notifications\Notification;
use Filament\Support\Exceptions\Halt;

/** Run an Action; turn a BusinessRuleException into a red notification and stop the Filament action. */
final class RuleGuard
{
    /** @template T @param callable(): T $fn @return T */
    public static function run(callable $fn): mixed
    {
        try {
            return $fn();
        } catch (BusinessRuleException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
            throw new Halt;
        }
    }
}
