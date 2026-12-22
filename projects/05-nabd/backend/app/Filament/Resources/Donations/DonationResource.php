<?php

namespace App\Filament\Resources\Donations;

use App\Actions\Donations\RecordDonation;
use App\Actions\Donations\VoidDonation;
use App\Enums\BloodType;
use App\Enums\Component;
use App\Exceptions\BusinessRuleException;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Concerns\ScopesToUser;
use App\Filament\Resources\Donations\Pages\ManageDonations;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\Hospital;
use App\Support\Clock;
use App\Support\Phone;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Exceptions\Halt;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Confirmed donations; hospitals can also record walk-in donations (not linked to a request). */
class DonationResource extends Resource
{
    use LocalizedResource, ScopesToUser;

    protected static ?string $model = Donation::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBeaker;

    protected static ?int $navigationSort = 2;

    protected static function labelKey(): string
    {
        return 'donation';
    }

    protected static function groupKey(): string
    {
        return 'requests';
    }

    public static function form(Schema $schema): Schema
    {
        $isAdmin = (bool) auth()->user()?->isAdmin();

        return $schema->components([
            // privacy: exact phone match only, and the form never lists donors or shows other numbers
            TextInput::make('donor_phone')->label(__('admin.fields.donor_phone'))->tel()->required()
                ->regex(Phone::ANY_REGEX)->extraInputAttributes(['dir' => 'ltr'])->live(onBlur: true)
                ->helperText(function (?string $state) {
                    $donor = $state ? Donor::query()->where('phone', $state)->first() : null;

                    return $donor ? __('admin.help.donor_found', ['name' => $donor->name, 'type' => BloodType::ltr($donor->blood_type->value)]) : __('admin.help.search_donor');
                }),
            Select::make('hospital_id')->label(__('admin.fields.hospital'))->visible($isAdmin)->required($isAdmin)
                ->options(fn () => Hospital::query()->verified()->pluck('name', 'id')),
            Select::make('component')->label(__('admin.fields.component'))->options(Component::class)->default(Component::Whole->value)->required(),
            DatePicker::make('donated_on')->label(__('admin.fields.donated_on'))->default(Clock::today())->maxDate(Clock::today())->required(),
        ])->columns(2);
    }

    /** @param array<string, mixed> $data */
    public static function record(array $data): Donation
    {
        $user = auth()->user();
        try {
            return app(RecordDonation::class)->handle(
                donor: Donor::query()->where('phone', $data['donor_phone'])->first()
                    ?? throw new BusinessRuleException(__('admin.help.donor_not_found'), 'donor_phone'),
                hospitalId: (int) ($user->isAdmin() ? $data['hospital_id'] : $user->hospital_id),
                component: Component::from($data['component'] instanceof Component ? $data['component']->value : $data['component']),
                date: substr((string) $data['donated_on'], 0, 10),
                by: $user,
            );
        } catch (BusinessRuleException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
            throw new Halt;
        }
    }

    public static function table(Table $table): Table
    {
        return static::localizedEmptyState($table)
            ->defaultSort('donated_on', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['donor', 'hospital']))
            ->columns([
                TextColumn::make('donated_on')->label(__('admin.fields.donated_on'))->date('Y-m-d')->sortable(),
                TextColumn::make('donor.name')->label(__('admin.fields.donor'))->searchable()->extraAttributes(['class' => 'ui-name']),
                TextColumn::make('donor.blood_type')->label(__('admin.fields.blood_type'))->badge()->extraAttributes(['class' => 'nb-type']),
                TextColumn::make('component')->label(__('admin.fields.component'))->state(fn (Donation $r) => $r->component->getLabel()),
                TextColumn::make('hospital.name')->label(__('admin.fields.hospital')),
                TextColumn::make('blood_request_id')->label(__('admin.fields.request'))->placeholder(__('admin.walk_in'))
                    ->formatStateUsing(fn ($state) => __('admin.resources.request.one').' '.$state),
            ])
            ->filters([
                SelectFilter::make('component')->label(__('admin.fields.component'))->options(Component::class),
                ...(auth()->user()?->isAdmin() ? [SelectFilter::make('hospital_id')->label(__('admin.fields.hospital'))
                    ->options(fn () => Hospital::query()->pluck('name', 'id'))] : []),
            ])
            ->recordActions([
                Action::make('void')->label(__('admin.actions.void_donation'))->icon(Heroicon::OutlinedArrowUturnLeft)->color('gray')
                    ->authorize(fn (Donation $record) => auth()->user()->can('delete', $record))
                    ->requiresConfirmation()
                    ->modalDescription(__('admin.help.void_donation'))
                    ->action(function (Donation $record) {
                        try {
                            app(VoidDonation::class)->handle($record);
                            Notification::make()->success()->title(__('admin.actions.donation_voided'))->send();
                        } catch (BusinessRuleException $e) {
                            Notification::make()->danger()->title($e->getMessage())->send();
                        }
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageDonations::route('/')];
    }
}
