<?php

namespace App\Filament\Resources\Donors;

use App\Domain\Eligibility\Eligibility;
use App\Enums\BloodType;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Concerns\ScopesToUser;
use App\Filament\Resources\Donors\Pages\ManageDonors;
use App\Models\Donor;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Donors register in the app. Admins see all donors; hospital staff only donors who answered their requests.
 * Location is never shown (privacy); only the city.
 */
class DonorResource extends Resource
{
    use LocalizedResource, ScopesToUser;

    protected static ?string $model = Donor::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHeart;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    protected static function labelKey(): string
    {
        return 'donor';
    }

    protected static function groupKey(): string
    {
        return 'people';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return static::localizedEmptyState($table)
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with('confirmedDonations')->withCount('confirmedDonations'))
            ->columns([
                TextColumn::make('name')->label(__('admin.fields.name'))->searchable()->extraAttributes(['class' => 'ui-name']),
                TextColumn::make('phone')->label(__('admin.fields.phone'))->searchable()->extraAttributes(['dir' => 'ltr']),
                TextColumn::make('blood_type')->label(__('admin.fields.blood_type'))->badge()->sortable()->extraAttributes(['class' => 'nb-type']),
                TextColumn::make('city')->label(__('admin.fields.city'))->sortable(),
                IconColumn::make('available')->label(__('admin.fields.available'))->boolean(),
                TextColumn::make('eligible')->label(__('admin.fields.next_eligible'))
                    ->state(fn (Donor $d) => Eligibility::isEligible($d) ? __('admin.eligible_now') : Eligibility::nextEligibleAt($d)?->toDateString())
                    ->badge()->color(fn (Donor $d) => Eligibility::isEligible($d) ? 'success' : 'gray'),
                TextColumn::make('confirmed_donations_count')->label(__('admin.fields.donations'))->sortable(),
                TextColumn::make('gender')->label(__('admin.fields.gender'))->badge()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('birth_year')->label(__('admin.fields.birth_year'))->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('blood_type')->label(__('admin.fields.blood_type'))->options(BloodType::options()),
                SelectFilter::make('city')->label(__('admin.fields.city'))
                    ->options(fn () => array_combine(array_keys(config('nabd.cities')), array_keys(config('nabd.cities')))),
                TernaryFilter::make('available')->label(__('admin.fields.available')),
            ])
            ->recordActions([
                Action::make('toggleAvailable')->label(fn (Donor $d) => $d->available ? __('admin.actions.mark_unavailable') : __('admin.actions.mark_available'))
                    ->icon(Heroicon::OutlinedArrowsRightLeft)->color('gray')
                    ->authorize(fn (Donor $record) => auth()->user()->isAdmin())
                    ->action(fn (Donor $record) => $record->update(['available' => ! $record->available])),
                // deletion on request (privacy): soft-deletes the profile and disables the sign-in
                DeleteAction::make()->after(fn (Donor $record) => $record->user?->update(['is_active' => false])),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageDonors::route('/')];
    }
}
