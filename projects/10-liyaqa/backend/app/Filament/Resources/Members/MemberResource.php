<?php

namespace App\Filament\Resources\Members;

use App\Enums\Gender;
use App\Enums\SubscriptionStatus;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\Members\Pages\CreateMember;
use App\Filament\Resources\Members\Pages\EditMember;
use App\Filament\Resources\Members\Pages\ListMembers;
use App\Filament\Resources\Members\RelationManagers\CheckInsRelationManager;
use App\Filament\Resources\Members\RelationManagers\MeasurementsRelationManager;
use App\Filament\Resources\Members\RelationManagers\SubscriptionsRelationManager;
use App\Filament\Support\LocalAvatarProvider;
use App\Filament\Support\SubscriptionActions;
use App\Models\Member;
use App\Services\Pdf\MemberCardPdf;
use App\Support\Clock;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section as SchemaSection;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MemberResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = Member::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    protected static function labelKey(): string
    {
        return 'member';
    }

    protected static function groupKey(): string
    {
        return 'members';
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'phone', 'membership_no'];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            SchemaSection::make()->columns(2)->components([
                TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(120),
                TextInput::make('phone')->label(__('admin.fields.phone'))->tel()->required()
                    ->regex('/^(05\d{8}|\+[1-9]\d{7,14})$/')->placeholder('05XXXXXXXX')->extraInputAttributes(['dir' => 'ltr']),
                Select::make('gender')->label(__('admin.fields.gender'))->options(Gender::class)->required(),
                DatePicker::make('birth_date')->label(__('admin.fields.birth_date'))->native(false)->maxDate(now()),
                Select::make('section_id')->label(__('admin.fields.section'))->relationship('section', 'name')->required()->preload(),
                TextInput::make('membership_no')->label(__('admin.fields.membership_no'))->disabled()->dehydrated(false)
                    ->visibleOn('edit')->extraInputAttributes(['dir' => 'ltr']),
                FileUpload::make('photo_path')->label(__('admin.fields.photo'))->image()->disk('public')->directory('members')
                    ->imageResizeMode('cover')->imageCropAspectRatio('1:1')->imageResizeTargetWidth('400')->maxSize(2048),
                Textarea::make('health_notes')->label(__('admin.fields.health_notes'))->helperText(__('admin.fields.health_notes_help'))->maxLength(500),
                Toggle::make('is_active')->label(__('admin.fields.is_active'))->default(true),
                Toggle::make('create_login')->label(__('admin.fields.login'))->helperText(__('admin.fields.login_help'))
                    ->dehydrated(false)->visible(fn (?Member $record) => $record?->user_id === null),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        $today = Clock::today();

        return $table
            ->defaultSort('id', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['section', 'subscriptions' => fn ($s) => $s->where('status', '!=', 'cancelled')->orderByDesc('end_date')]))
            ->columns([
                ImageColumn::make('photo_path')->label('')->disk('public')->circular()->imageSize(36)->defaultImageUrl(fn (Member $r) => app(LocalAvatarProvider::class)->get($r)),
                TextColumn::make('membership_no')->label(__('admin.fields.membership_no'))->searchable()->sortable(),
                TextColumn::make('name')->label(__('admin.fields.name'))->searchable()->sortable()->extraAttributes(['class' => 'ui-name']),
                TextColumn::make('phone')->label(__('admin.fields.phone'))->searchable(),
                TextColumn::make('section.name')->label(__('admin.fields.section')),
                TextColumn::make('sub_status')->label(__('admin.fields.status'))->badge()
                    ->state(fn (Member $r) => $r->subscriptions->first()?->status)
                    ->placeholder(__('admin.no_subscription')),
                TextColumn::make('sub_end')->label(__('admin.fields.end_date'))
                    ->state(fn (Member $r) => $r->subscriptions->first()?->end_date)
                    ->color(fn (Member $r) => ($e = $r->subscriptions->first()?->end_date) && $e < $today ? 'danger' : null),
                TextColumn::make('gender')->label(__('admin.fields.gender'))->badge()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('section_id')->label(__('admin.fields.section'))->relationship('section', 'name'),
                SelectFilter::make('subscription')->label(__('admin.fields.status'))
                    ->options(array_merge(SubscriptionStatus::options(), ['none' => __('enums.deny_reason.no_subscription')]))
                    ->query(function (Builder $query, array $data) use ($today) {
                        return match ($data['value'] ?? null) {
                            null, '' => $query,
                            'none' => $query->whereDoesntHave('subscriptions'),
                            'expired' => $query->whereDoesntHave('subscriptions', fn ($s) => $s->whereIn('status', ['active', 'frozen'])->where('end_date', '>=', $today))
                                ->whereHas('subscriptions'),
                            default => $query->whereHas('subscriptions', fn ($s) => $s->where('status', $data['value'])
                                ->when(in_array($data['value'], ['active', 'frozen'], true), fn ($w) => $w->where('end_date', '>=', $today))),
                        };
                    }),
                Filter::make('expiring')->label(__('admin.widgets.expiring'))
                    ->query(fn (Builder $query) => $query->whereHas('subscriptions', fn ($s) => $s->where('status', 'active')
                        ->whereBetween('end_date', [$today, Clock::addDays($today, 7)]))),
                TernaryFilter::make('is_active')->label(__('admin.fields.is_active')),
            ])
            ->recordActions([
                SubscriptionActions::subscribe(),
                Action::make('card')->label(__('admin.actions.print_card'))->icon(Heroicon::OutlinedQrCode)
                    ->action(fn (Member $record) => static::download(collect([$record]))),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('cards')->label(__('admin.actions.print_cards'))->icon(Heroicon::OutlinedPrinter)
                        ->action(fn (Collection $records) => static::download($records))->deselectRecordsAfterCompletion(),
                ]),
            ]);
    }

    public static function reissueQr(): Action
    {
        return Action::make('reissue')->label(__('admin.actions.reissue_qr'))->icon(Heroicon::OutlinedArrowPath)->color('gray')
            ->requiresConfirmation()->modalDescription(__('admin.messages.reissue_qr_desc'))
            ->action(function (Member $record) {
                $record->update(['qr_token' => Member::newQrToken()]);
                Notification::make()->title(__('admin.messages.qr_reissued'))->success()->send();
            });
    }

    /** @param Collection<int, Member> $records */
    public static function download(Collection $records): StreamedResponse
    {
        $pdf = app(MemberCardPdf::class)->render($records->sortBy('membership_no')->values());

        return response()->streamDownload(fn () => print ($pdf), 'liyaqa-cards-'.now()->format('Ymd-His').'.pdf', ['Content-Type' => 'application/pdf']);
    }

    public static function getRelations(): array
    {
        return [SubscriptionsRelationManager::class, MeasurementsRelationManager::class, CheckInsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMembers::route('/'),
            'create' => CreateMember::route('/create'),
            'edit' => EditMember::route('/{record}/edit'),
        ];
    }
}
