<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Customers\CustomerResource;
use App\Models\Customer;
use Filament\Widgets\Widget;

/** Who to ask first: customers past their limit, then the largest balances. */
class DebtBook extends Widget
{
    protected static ?int $sort = 5;

    protected string $view = 'filament.widgets.debt-book';

    protected int|string|array $columnSpan = ['default' => 1, 'xl' => 5];

    protected function getViewData(): array
    {
        $over = 'case when credit_limit_minor is not null and balance_minor > credit_limit_minor then 0 else 1 end';

        return [
            'customers' => Customer::query()->fromSub(
                Customer::query()->forShop(auth()->user())->select('customers.*')->withBalance()->inDebt()->toBase(), 'customers')
                ->orderByRaw($over)->orderByDesc('balance_minor')->limit(8)->get(),
            'all' => CustomerResource::getUrl('index'),
        ];
    }
}
