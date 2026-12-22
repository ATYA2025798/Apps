<?php

namespace App\Filament\Resources\Customers\RelationManagers;

use App\Actions\Ledger\ReverseEntry;
use App\Enums\LedgerType;
use App\Exceptions\BusinessRuleException;
use App\Filament\Support\Fmt;
use App\Models\LedgerEntry;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** The customer's statement inside the dashboard: append-only lines; a mistake is fixed with "reverse". */
class LedgerEntriesRelationManager extends RelationManager
{
    protected static string $relationship = 'ledgerEntries';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.sections.statement');
    }

    /** Without these Filament derives the label from the relationship's model class ("ledger entries"). */
    protected static function getModelLabel(): ?string
    {
        return __('admin.resources.ledger_entry.one');
    }

    protected static function getPluralModelLabel(): ?string
    {
        return __('admin.resources.ledger_entry.many');
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->emptyStateHeading(__('admin.empty.ledger_entries.heading'))
            ->emptyStateDescription(__('admin.empty.ledger_entries.description'))
            ->defaultSort('occurred_at', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with(['sale', 'user', 'reversal']))
            ->columns([
                TextColumn::make('occurred_at')->label(__('admin.fields.date'))->formatStateUsing(fn (LedgerEntry $record) => Fmt::local($record->occurred_at))->sortable(),
                TextColumn::make('type')->label(__('admin.fields.type'))->badge(),
                TextColumn::make('amount_minor')->label(__('admin.fields.amount'))
                    ->formatStateUsing(fn ($state) => $state > 0 ? "\u{2066}+".str_replace(' ', "\u{2069} ", Fmt::money($state)) : Fmt::money($state))
                    ->color(fn ($state) => $state > 0 ? 'danger' : 'success')->weight('bold'),
                TextColumn::make('foreign')->label(__('admin.fields.paid_in'))
                    ->state(fn (LedgerEntry $record) => $record->foreign_amount_minor ? Fmt::money($record->foreign_amount_minor, $record->currency).' × '.rtrim(rtrim((string) $record->exchange_rate, '0'), '.') : null)
                    ->placeholder('-')->toggleable(),
                TextColumn::make('sale.number')->label(__('admin.resources.sale.one'))->placeholder('-'),
                TextColumn::make('note')->label(__('admin.fields.notes'))->placeholder('-')->wrap()
                    ->description(fn (LedgerEntry $record) => $record->reverses_id ? __('admin.messages.reverses', ['id' => $record->reverses_id]) : ($record->reversal ? __('admin.messages.reversed') : null)),
                TextColumn::make('user.name')->label(__('admin.fields.by'))->toggleable(),
            ])
            ->filters([SelectFilter::make('type')->label(__('admin.fields.type'))->options(LedgerType::class)])
            ->recordActions([
                Action::make('reverse')->label(__('admin.actions.reverse'))->icon(Heroicon::OutlinedArrowUturnLeft)->color('danger')
                    ->visible(fn (LedgerEntry $record) => auth()->user()->can('reverse', $record) && ! $record->reversal)
                    ->schema([TextInput::make('reason')->label(__('admin.fields.reason'))->required()->maxLength(255)])
                    ->modalDescription(__('admin.messages.reverse_desc'))
                    ->action(function (LedgerEntry $record, array $data) {
                        try {
                            app(ReverseEntry::class)->handle($record, auth()->user(), $data['reason']);
                            Notification::make()->success()->title(__('admin.messages.saved'))->send();
                        } catch (BusinessRuleException $e) {
                            Notification::make()->danger()->title($e->getMessage())->send();
                        }
                    }),
            ]);
    }
}
