<?php

namespace App\Filament\Resources\Transfers;

use App\Actions\Exchange\TransferFlow;
use App\Enums\TransferStatus;
use App\Exceptions\BusinessRuleException;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\Transfers\Pages\ListTransferRequests;
use App\Filament\Support\Fmt;
use App\Models\TransferRequest;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Transfer requests involving my pharmacy (incoming and outgoing), with the life-cycle buttons. */
class TransferRequestResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = TransferRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static ?int $navigationSort = 2;

    protected static function labelKey(): string
    {
        return 'transfer';
    }

    protected static function groupKey(): string
    {
        return 'exchange';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->visibleTo(auth()->user());
    }

    /** Badge: requests waiting for MY action (accept as seller / receive as buyer). */
    public static function getNavigationBadge(): ?string
    {
        $pid = auth()->user()?->pharmacy_id;
        if (! $pid) {
            return null;
        }
        $n = TransferRequest::query()->where(fn (Builder $w) => $w
            ->where(fn (Builder $s) => $s->where('from_pharmacy_id', $pid)->whereIn('status', ['requested', 'accepted']))
            ->orWhere(fn (Builder $b) => $b->where('to_pharmacy_id', $pid)->where('status', 'shipped')))->count();

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['offer.batch.medicine', 'fromPharmacy', 'toPharmacy']))
            ->columns([
                TextColumn::make('id')->label('#')->fontFamily('mono'),
                TextColumn::make('direction')->label(__('admin.fields.direction'))->badge()
                    ->state(fn (TransferRequest $r) => (int) $r->from_pharmacy_id === (int) auth()->user()?->pharmacy_id ? __('admin.transfer.outgoing') : ((int) $r->to_pharmacy_id === (int) auth()->user()?->pharmacy_id ? __('admin.transfer.incoming') : '—'))
                    ->color(fn (TransferRequest $r) => (int) $r->from_pharmacy_id === (int) auth()->user()?->pharmacy_id ? 'warning' : 'info'),
                TextColumn::make('offer.batch.medicine.name_ar')->label(__('admin.resources.medicine.one'))->weight('bold')
                    ->formatStateUsing(fn (TransferRequest $r) => $r->offer?->batch?->medicine?->displayName()),
                TextColumn::make('offer.batch.batch_no')->label(__('admin.fields.batch_no'))->fontFamily('mono'),
                TextColumn::make('fromPharmacy.name')->label(__('admin.fields.from_pharmacy')),
                TextColumn::make('toPharmacy.name')->label(__('admin.fields.to_pharmacy')),
                TextColumn::make('quantity')->label(__('admin.fields.quantity')),
                TextColumn::make('value')->label(__('admin.fields.total'))->state(fn (TransferRequest $r) => Fmt::money($r->quantity * (int) $r->offer?->price_minor)),
                TextColumn::make('status')->label(__('admin.fields.status'))->badge(),
                TextColumn::make('updated_at')->label(__('admin.fields.date'))->formatStateUsing(fn (TransferRequest $r) => Fmt::local($r->updated_at))->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')->label(__('admin.fields.status'))->options(TransferStatus::class),
            ])
            ->recordActions([
                self::step('accept', Heroicon::OutlinedCheck, 'success', 'actAsSeller', [TransferStatus::Requested]),
                self::step('reject', Heroicon::OutlinedXMark, 'danger', 'actAsSeller', [TransferStatus::Requested]),
                self::step('ship', Heroicon::OutlinedTruck, 'warning', 'actAsSeller', [TransferStatus::Accepted]),
                self::step('receive', Heroicon::OutlinedInboxArrowDown, 'success', 'actAsBuyer', [TransferStatus::Shipped]),
                self::step('cancel', Heroicon::OutlinedNoSymbol, 'gray', 'actAsBuyer', [TransferStatus::Requested, TransferStatus::Accepted]),
            ]);
    }

    /** @param list<TransferStatus> $from */
    private static function step(string $name, $icon, string $color, string $ability, array $from): Action
    {
        return Action::make($name)->label(__('admin.transfer.'.$name))->icon($icon)->color($color)->requiresConfirmation()
            ->modalDescription(__('admin.transfer.'.$name.'_desc'))
            ->visible(fn (TransferRequest $r) => in_array($r->status, $from, true) && (bool) auth()->user()?->can($ability, $r))
            ->action(function (TransferRequest $record) use ($name) {
                try {
                    app(TransferFlow::class)->{$name}(auth()->user(), $record);
                    Notification::make()->success()->title(__('admin.messages.saved'))->send();
                } catch (BusinessRuleException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();
                }
            });
    }

    public static function getPages(): array
    {
        return ['index' => ListTransferRequests::route('/')];
    }
}
