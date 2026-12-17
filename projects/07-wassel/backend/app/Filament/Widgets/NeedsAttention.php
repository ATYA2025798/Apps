<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\OrderActions;
use App\Models\Order;
use App\Support\Clock;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

/** Orders waiting for a dispatcher decision: unassigned for > 20 min, or failed (re-assign or return). */
class NeedsAttention extends TableWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    protected ?string $pollingInterval = '30s';

    public static function canView(): bool
    {
        return auth()->user()?->isStaff() ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('admin.widgets.needs_attention'))
            ->query(fn (): Builder => Order::query()->with(['merchant', 'customer', 'zone', 'driver'])
                ->where(fn (Builder $q) => $q->where('status', OrderStatus::Failed)
                    ->orWhere(fn (Builder $n) => $n->where('status', OrderStatus::New)->where('created_at', '<', now()->subMinutes(20))))
                ->oldest('updated_at'))
            ->paginated([5, 10])
            ->defaultPaginationPageOption(5)
            ->emptyStateHeading(__('admin.widgets.all_clear'))
            ->columns([
                TextColumn::make('number')->label(__('admin.fields.number'))->weight('bold')
                    ->url(fn (Order $o) => route('filament.admin.resources.orders.view', $o)),
                TextColumn::make('status')->label(__('admin.fields.status'))->badge(),
                TextColumn::make('failure_reason')->label(__('admin.fields.failure_reason'))->placeholder('—'),
                TextColumn::make('merchant.name')->label(__('admin.fields.merchant')),
                TextColumn::make('zone.name')->label(__('admin.fields.zone')),
                TextColumn::make('updated_at')->label(__('admin.fields.waiting_since'))->since(Clock::TZ),
            ])
            ->recordActions([OrderActions::assign(), OrderActions::returnToMerchant()]);
    }
}
