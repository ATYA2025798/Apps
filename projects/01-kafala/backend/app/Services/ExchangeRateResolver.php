<?php

namespace App\Services;

use App\Enums\Currency;
use App\Exceptions\BusinessRuleException;
use App\Models\ExchangeRate;
use Carbon\CarbonInterface;

class ExchangeRateResolver
{
    /** Rate to convert 1 major unit of $from into ILS, using the latest rate on or before $date. */
    public function toIls(Currency $from, CarbonInterface $date): string
    {
        if ($from === Currency::ILS) {
            return '1.000000';
        }

        $rate = ExchangeRate::query()
            ->where('from_currency', $from->value)
            ->where('to_currency', Currency::ILS->value)
            ->whereDate('date', '<=', $date->toDateString())
            ->orderByDesc('date')
            ->value('rate');

        if ($rate === null) {
            throw new BusinessRuleException(__('kafala.errors.no_exchange_rate', ['currency' => $from->value]), 'currency');
        }

        return (string) $rate;
    }
}
