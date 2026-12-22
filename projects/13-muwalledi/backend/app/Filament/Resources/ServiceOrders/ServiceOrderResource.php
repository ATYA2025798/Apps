<?php

namespace App\Filament\Resources\ServiceOrders;

use App\Actions\Service\CompleteServiceOrder;
use App\Enums\ServiceOrderStatus;
use App\Enums\ServiceOrderType;
use App\Exceptions\BusinessRuleException;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\ServiceOrders\Pages\ListServiceOrders;
use App\Filament\Support\Fmt;
use App\Models\ServiceOrder;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/** Disconnect / reconnect orders approved by the owner and carried out by the line's collector. */
class ServiceOrderResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = ServiceOrder::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWrenchScrewdriver;

    protected static ?int $navigationSort = 4;

    protected static function labelKey(): string
    {
        return 'service_order';
    }

    protected static function groupKey(): string
    {
        return 'daily';
    }

    public static function getNavigationBadge(): ?string
    {
        $n = ServiceOrder::query()->pending()->count();

        return $n ? (string) $n : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with(['subscriber.line', 'assignee', 'approver']))
            ->columns([
                TextColumn::make('created_at')->label(__('admin.fields.date'))->formatStateUsing(fn (ServiceOrder $r) => Fmt::local($r->created_at))->sortable(),
                TextColumn::make('type')->label(__('admin.fields.type'))->badge(),
                TextColumn::make('subscriber.name')->label(__('admin.fields.subscriber'))->searchable()
                    ->description(fn (ServiceOrder $r) => $r->subscriber?->account_no.' · '.$r->subscriber?->line?->name),
                TextColumn::make('reason')->label(__('admin.fields.reason'))->placeholder('-')->wrap(),
                TextColumn::make('assignee.name')->label(__('admin.fields.collector'))->placeholder(__('admin.placeholders.unassigned')),
                TextColumn::make('status')->label(__('admin.fields.status'))->badge()
                    ->description(fn (ServiceOrder $r) => $r->done_at ? Fmt::local($r->done_at) : null),
                TextColumn::make('fee_minor')->label(__('admin.fields.reconnect_fee'))->formatStateUsing(fn ($state) => $state ? Fmt::money($state) : '-')->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')->label(__('admin.fields.status'))->options(ServiceOrderStatus::class)->default('pending'),
                SelectFilter::make('type')->label(__('admin.fields.type'))->options(ServiceOrderType::class),
            ])
            ->recordActions([
                Action::make('done')->label(__('admin.actions.mark_done'))->icon(Heroicon::OutlinedCheck)->color('success')->iconButton()->tooltip(__('admin.actions.mark_done'))
                    ->visible(fn (ServiceOrder $r) => $r->status === ServiceOrderStatus::Pending && auth()->user()->isAdmin())
                    ->requiresConfirmation()
                    ->action(fn (ServiceOrder $r) => self::run(fn () => app(CompleteServiceOrder::class)->handle($r, auth()->user()))),
                Action::make('cancel')->label(__('admin.actions.cancel'))->icon(Heroicon::OutlinedXMark)->color('danger')->iconButton()->tooltip(__('admin.actions.cancel_order'))->modalHeading(__('admin.actions.cancel_order'))->modalCancelActionLabel(__('admin.actions.back'))
                    ->visible(fn (ServiceOrder $r) => $r->status === ServiceOrderStatus::Pending && auth()->user()->isAdmin())
                    ->requiresConfirmation()
                    ->action(fn (ServiceOrder $r) => self::run(fn () => app(CompleteServiceOrder::class)->cancel($r, auth()->user()))),
            ]);
    }

    private static function run(callable $fn): void
    {
        try {
            $fn();
            Notification::make()->success()->title(__('admin.messages.saved'))->send();
        } catch (BusinessRuleException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
        }
    }

    public static function canCreate(): bool
    {
        return false; // created from the suggestions list or the subscriber page
    }

    public static function getPages(): array
    {
        return ['index' => ListServiceOrders::route('/')];
    }
}
