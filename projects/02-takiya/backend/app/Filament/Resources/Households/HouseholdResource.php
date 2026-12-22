<?php

namespace App\Filament\Resources\Households;

use App\Enums\HouseholdStatus;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\Households\Pages\ManageHouseholds;
use App\Models\Household;
use App\Services\Pdf\QrCardsPdf;
use App\Support\Phone;
use App\Support\PortionRules;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HouseholdResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = Household::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'head_name';

    protected static function labelKey(): string
    {
        return 'household';
    }

    protected static function groupKey(): string
    {
        return 'distribution';
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['head_name', 'card_number'];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('card_number')->label(__('admin.fields.card_number'))->required()->maxLength(20)
                ->unique(ignoreRecord: true)->extraInputAttributes(['dir' => 'ltr']),
            TextInput::make('head_name')->label(__('admin.fields.head_name'))->required()->maxLength(255),
            TextInput::make('phone')->label(__('admin.fields.phone'))->tel()->regex(Phone::LOCAL_REGEX)
                ->placeholder('05XXXXXXXX')->extraInputAttributes(['dir' => 'ltr']),
            TextInput::make('members_count')->label(__('admin.fields.members_count'))->numeric()->integer()
                ->minValue(1)->maxValue(40)->required()->live(onBlur: true)
                ->helperText(fn (?string $state) => $state ? __('admin.fields.portions_hint', ['n' => PortionRules::current()->portionsFor((int) $state)]) : null),
            Select::make('default_point_id')->label(__('admin.fields.default_point'))->relationship('defaultPoint', 'name')
                ->preload()->searchable()->required(),
            Select::make('status')->label(__('admin.fields.status'))->options(HouseholdStatus::class)->default(HouseholdStatus::Active)->required(),
            Textarea::make('special_needs')->label(__('admin.fields.special_needs'))->maxLength(1000)->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('card_number')
            ->columns([
                TextColumn::make('card_number')->label(__('admin.fields.card_number'))->searchable()->sortable(),
                TextColumn::make('head_name')->label(__('admin.fields.head_name'))->searchable()->sortable(),
                TextColumn::make('members_count')->label(__('admin.fields.members_count'))->sortable(),
                TextColumn::make('portions')->label(__('admin.fields.portions'))
                    ->state(fn (Household $record) => PortionRules::current()->portionsFor($record->members_count)),
                TextColumn::make('defaultPoint.name')->label(__('admin.fields.default_point'))->sortable(),
                TextColumn::make('status')->label(__('admin.fields.status'))->badge(),
                TextColumn::make('phone')->label(__('admin.fields.phone'))->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('special_needs')->label(__('admin.fields.special_needs'))->limit(30)->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('default_point_id')->label(__('admin.fields.default_point'))->relationship('defaultPoint', 'name'),
                SelectFilter::make('status')->label(__('admin.fields.status'))->options(HouseholdStatus::class),
            ])
            ->recordActions([
                Action::make('card')->label(__('admin.actions.print_card'))->icon(Heroicon::OutlinedQrCode)
                    ->action(fn (Household $record) => static::download(collect([$record]))),
                EditAction::make(),
                ActionGroup::make([Action::make('reissue')->label(__('admin.actions.reissue_qr'))->icon(Heroicon::OutlinedArrowPath)
                    ->requiresConfirmation()->modalDescription(__('admin.messages.reissue_qr_desc'))
                    ->action(function (Household $record) {
                        $record->update(['qr_token' => Household::newQrToken()]);
                        Notification::make()->title(__('admin.messages.qr_reissued'))->success()->send();
                    }),
                    DeleteAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('cards')->label(__('admin.actions.print_cards'))->icon(Heroicon::OutlinedPrinter)
                        ->action(fn (Collection $records) => static::download($records))->deselectRecordsAfterCompletion(),
                    BulkAction::make('suspend')->label(__('admin.actions.suspend'))->icon(Heroicon::OutlinedNoSymbol)->color('danger')
                        ->requiresConfirmation()
                        ->action(fn (Collection $records) => $records->each->update(['status' => HouseholdStatus::Suspended])),
                    BulkAction::make('activate')->label(__('admin.actions.activate'))->icon(Heroicon::OutlinedCheckCircle)->color('success')
                        ->action(fn (Collection $records) => $records->each->update(['status' => HouseholdStatus::Active])),
                ]),
            ]);
    }

    /** @param Collection<int, Household> $records */
    public static function download(Collection $records): StreamedResponse
    {
        $pdf = app(QrCardsPdf::class)->render($records->sortBy('card_number')->values());

        return response()->streamDownload(fn () => print ($pdf), 'takiya-cards-'.now()->format('Ymd-His').'.pdf', ['Content-Type' => 'application/pdf']);
    }

    public static function getPages(): array
    {
        return ['index' => ManageHouseholds::route('/')];
    }
}
