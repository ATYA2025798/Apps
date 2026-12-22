<?php

namespace App\Filament\Resources\DuplicateFlags;

use App\Actions\Duplicates\ResolveDuplicate;
use App\Enums\DuplicateReason;
use App\Enums\DuplicateStatus;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Concerns\ScopesToUser;
use App\Filament\Resources\DuplicateFlags\Pages\ListDuplicateFlags;
use App\Filament\Resources\DuplicateFlags\Pages\ViewDuplicateFlag;
use App\Filament\Support\RunsActions;
use App\Models\DuplicateFlag;
use App\Support\Clock;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Spec §5 "Duplicates": compare two units side by side, then merge or dismiss. */
class DuplicateFlagResource extends Resource
{
    use LocalizedResource, ScopesToUser;

    protected static ?string $model = DuplicateFlag::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentDuplicate;

    protected static ?int $navigationSort = 30;

    protected static function labelKey(): string
    {
        return 'duplicate_flag';
    }

    protected static function groupKey(): string
    {
        return 'field';
    }

    public static function getNavigationBadge(): ?string
    {
        $user = auth()->user();
        if (! $user || ! ($user->isAdmin() || $user->isReviewer())) {
            return null;
        }
        $n = DuplicateFlag::query()->visibleTo($user)->open()->count();

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function mergeAction(): Action
    {
        return Action::make('merge')->label(__('admin.actions.merge'))->icon(Heroicon::OutlinedArrowsPointingIn)->color('danger')
            ->visible(fn (DuplicateFlag $record) => $record->status === DuplicateStatus::Open && auth()->user()->can('resolve', $record))
            ->modalDescription(__('admin.help.merge'))
            ->schema([
                Radio::make('keep')->label(__('admin.fields.keep_unit'))->required()
                    ->options(fn (DuplicateFlag $record) => [
                        $record->unit_a_id => __('admin.fields.unit_a').': '.$record->unitA->label().'، '.$record->unitA->owner_name,
                        $record->unit_b_id => __('admin.fields.unit_b').': '.$record->unitB->label().'، '.$record->unitB->owner_name,
                    ]),
                Textarea::make('note')->label(__('admin.fields.resolution_note'))->rows(2),
            ])
            ->action(fn (DuplicateFlag $record, array $data) => RunsActions::run(
                fn () => app(ResolveDuplicate::class)->merge($record, (int) $data['keep'], auth()->user(), $data['note'] ?? null), __('admin.notify.merged')));
    }

    public static function dismissAction(): Action
    {
        return Action::make('dismiss')->label(__('admin.actions.not_duplicate'))->icon(Heroicon::OutlinedHandThumbUp)->color('gray')
            ->visible(fn (DuplicateFlag $record) => $record->status === DuplicateStatus::Open && auth()->user()->can('resolve', $record))
            ->schema([Textarea::make('note')->label(__('admin.fields.resolution_note'))->required()->rows(2)])
            ->action(fn (DuplicateFlag $record, array $data) => RunsActions::run(
                fn () => app(ResolveDuplicate::class)->dismiss($record, auth()->user(), $data['note']), __('admin.notify.dismissed')));
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['unitA.building.area', 'unitB.building.area']))
            ->columns([
                TextColumn::make('id')->label('#')->sortable(),
                TextColumn::make('unitA.owner_name')->label(__('admin.fields.unit_a'))
                    ->description(fn (DuplicateFlag $f) => $f->unitA?->label()),
                TextColumn::make('unitB.owner_name')->label(__('admin.fields.unit_b'))
                    ->description(fn (DuplicateFlag $f) => $f->unitB?->label()),
                TextColumn::make('reason')->label(__('admin.fields.reason'))->badge(),
                TextColumn::make('distance_m')->label(__('admin.fields.distance'))->formatStateUsing(fn ($state) => $state !== null ? __('admin.metres', ['n' => number_format((float) $state, 1)]) : '-'),
                TextColumn::make('status')->label(__('admin.fields.status'))->badge(),
                TextColumn::make('created_at')->label(__('admin.fields.created_at'))->since(Clock::TZ)->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->label(__('admin.fields.status'))->options(DuplicateStatus::class)->default(DuplicateStatus::Open->value),
                SelectFilter::make('reason')->label(__('admin.fields.reason'))->options(DuplicateReason::class),
            ])
            ->recordActions([ViewAction::make()->label(__('admin.actions.compare')), self::mergeAction(), self::dismissAction()]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('admin.sections.flag'))->columnSpanFull()->columns(4)->schema([
                TextEntry::make('reason')->label(__('admin.fields.reason'))->badge(),
                TextEntry::make('distance_m')->label(__('admin.fields.distance'))->formatStateUsing(fn ($state) => $state !== null ? __('admin.metres', ['n' => number_format((float) $state, 1)]) : '-'),
                TextEntry::make('status')->label(__('admin.fields.status'))->badge(),
                TextEntry::make('resolver.name')->label(__('admin.fields.resolved_by'))->placeholder('-'),
                TextEntry::make('resolution_note')->label(__('admin.fields.resolution_note'))->placeholder('-')->columnSpanFull(),
            ]),
            ViewEntry::make('compare')->hiddenLabel()->view('filament.duplicates.compare')->columnSpanFull(),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDuplicateFlags::route('/'),
            'view' => ViewDuplicateFlag::route('/{record}'),
        ];
    }
}
