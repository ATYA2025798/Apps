<?php

namespace App\Filament\Resources\Sponsorships;

use App\Actions\Sponsorships\ChangeSponsorshipStatus;
use App\Enums\Currency;
use App\Enums\Frequency;
use App\Enums\OrphanStatus;
use App\Enums\SponsorshipStatus;
use App\Exceptions\BusinessRuleException;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\Sponsorships\Pages\CreateSponsorship;
use App\Filament\Resources\Sponsorships\Pages\ListSponsorships;
use App\Filament\Resources\Sponsorships\Pages\ViewSponsorship;
use App\Filament\Support\Fmt;
use App\Models\Orphan;
use App\Models\Sponsorship;
use App\Support\Period;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SponsorshipResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = Sponsorship::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLink;

    protected static ?int $navigationSort = 2;

    protected static function labelKey(): string
    {
        return 'sponsorship';
    }

    protected static function groupKey(): string
    {
        return 'sponsorships';
    }

    /** Create form. Sponsorships are not edited in place: use pause/resume/end (financial history stays intact). */
    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                Select::make('orphan_id')->label(__('admin.fields.orphan'))->required()->searchable()
                    ->options(fn () => Orphan::query()->whereNotNull('documents_reviewed_at')
                        ->whereIn('status', [OrphanStatus::Waiting, OrphanStatus::Sponsored])
                        ->get()->mapWithKeys(fn (Orphan $o) => [$o->id => $o->full_name.' ('.$o->code.')، '.$o->availableSharePercent().'%'])),
                Select::make('sponsor_id')->label(__('admin.fields.sponsor'))->relationship('sponsor', 'name')
                    ->searchable()->preload()->required(),
            ]),
            Section::make(__('admin.sections.amount'))->columns(3)->schema([
                TextInput::make('amount')->label(__('admin.fields.amount'))->required()->numeric()->minValue(0.01)
                    ->helperText(__('admin.messages.amount_hint')),
                Select::make('currency')->label(__('admin.fields.currency'))->options(Currency::class)->default(Currency::USD)->required(),
                Select::make('frequency')->label(__('admin.fields.frequency'))->options(Frequency::class)->default(Frequency::Monthly)->required(),
                TextInput::make('share_percent')->label(__('admin.fields.share_percent'))->numeric()->integer()
                    ->minValue(1)->maxValue(100)->default(100)->required(),
                DatePicker::make('start_date')->label(__('admin.fields.start_date'))->default(now()->startOfMonth())->required(),
                DatePicker::make('end_date')->label(__('admin.fields.end_date'))->after('start_date'),
            ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columnSpanFull()->columns(['default' => 2, 'lg' => 4])->schema([
                TextEntry::make('orphan.full_name')->label(__('admin.fields.orphan')),
                TextEntry::make('sponsor.name')->label(__('admin.fields.sponsor')),
                TextEntry::make('status')->label(__('admin.fields.status'))->badge(),
                TextEntry::make('amount_minor')->label(__('admin.fields.amount'))
                    ->formatStateUsing(fn (Sponsorship $record) => Fmt::money($record->amount_minor, $record->currency)),
                TextEntry::make('frequency')->label(__('admin.fields.frequency'))->badge(),
                TextEntry::make('share_percent')->label(__('admin.fields.share_percent'))->suffix('%'),
                TextEntry::make('start_date')->label(__('admin.fields.start_date'))->date(),
                TextEntry::make('end_date')->label(__('admin.fields.end_date'))->date()->placeholder('-'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->emptyStateHeading(static::getEmptyStateHeading())->emptyStateDescription(null)
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('orphan.full_name')->label(__('admin.fields.orphan'))->searchable(),
                TextColumn::make('sponsor.name')->label(__('admin.fields.sponsor'))->searchable(),
                TextColumn::make('amount_minor')->label(__('admin.fields.amount'))
                    ->formatStateUsing(fn (Sponsorship $record) => Fmt::money($record->amount_minor, $record->currency)),
                TextColumn::make('frequency')->label(__('admin.fields.frequency'))->badge(),
                TextColumn::make('share_percent')->label(__('admin.fields.share_percent'))->suffix('%')->sortable(),
                TextColumn::make('start_date')->label(__('admin.fields.start_date'))->date()->sortable(),
                TextColumn::make('status')->label(__('admin.fields.status'))->badge(),
            ])
            ->filters([
                Filter::make('unpaid')->label(__('admin.filters.unpaid'))->toggle()
                    ->query(fn (Builder $query) => $query->unpaidFor(Period::currentMonth())),
                SelectFilter::make('status')->label(__('admin.fields.status'))->options(SponsorshipStatus::class),
                SelectFilter::make('currency')->label(__('admin.fields.currency'))->options(Currency::class),
                SelectFilter::make('frequency')->label(__('admin.fields.frequency'))->options(Frequency::class),
            ])
            ->recordActions([
                ViewAction::make(),
                ActionGroup::make(static::statusActions()),
            ]);
    }

    /** @return list<Action> */
    public static function statusActions(): array
    {
        $make = fn (string $name, SponsorshipStatus $to, string $color, $icon, callable $visible) => Action::make($name)
            ->label(__('admin.actions.'.$name))->color($color)->icon($icon)->requiresConfirmation()
            ->visible(fn (Sponsorship $record) => $visible($record))
            ->action(function (Sponsorship $record) use ($to) {
                try {
                    app(ChangeSponsorshipStatus::class)->handle($record, $to);
                    Notification::make()->title(__('admin.messages.status_changed'))->success()->send();
                } catch (BusinessRuleException $e) {
                    Notification::make()->title($e->getMessage())->danger()->send();
                }
            });

        return [
            $make('pause', SponsorshipStatus::Paused, 'gray', Heroicon::OutlinedPause, fn ($r) => $r->status === SponsorshipStatus::Active),
            $make('resume', SponsorshipStatus::Active, 'success', Heroicon::OutlinedPlay, fn ($r) => $r->status === SponsorshipStatus::Paused),
            $make('end', SponsorshipStatus::Ended, 'danger', Heroicon::OutlinedStop, fn ($r) => $r->status !== SponsorshipStatus::Ended),
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSponsorships::route('/'),
            'create' => CreateSponsorship::route('/create'),
            'view' => ViewSponsorship::route('/{record}'),
        ];
    }
}
