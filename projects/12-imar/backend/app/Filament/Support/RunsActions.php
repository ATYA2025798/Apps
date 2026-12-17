<?php

namespace App\Filament\Support;

use App\Exceptions\BusinessRuleException;
use Filament\Notifications\Notification;

/** Run a domain action from the dashboard: business-rule violations become a red notification. */
final class RunsActions
{
    public static function run(callable $fn, ?string $success = null): mixed
    {
        try {
            $r = $fn();
            if ($success) {
                Notification::make()->success()->title($success)->send();
            }

            return $r;
        } catch (BusinessRuleException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();

            return null;
        }
    }
}
