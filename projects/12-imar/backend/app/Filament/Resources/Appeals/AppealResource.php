<?php

namespace App\Filament\Resources\Appeals;

use App\Actions\Appeals\RespondToAppeal;
use App\Enums\AppealStatus;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Concerns\ScopesToUser;
use App\Filament\Resources\Appeals\Pages\ListAppeals;
use App\Filament\Resources\Cases\CaseFileResource;
use App\Filament\Support\RunsActions;
use App\Models\Appeal;
use App\Support\Clock;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AppealResource extends Resource
{
    use LocalizedResource, ScopesToUser;

    protected static ?string $model = Appeal::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?int $navigationSort = 30;

    protected static function labelKey(): string
    {
        return 'appeal';
    }

    protected static function groupKey(): string
    {
        return 'cases';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $user = auth()->user();
        if (! $user) {
            return null;
        }
        $n = Appeal::query()->visibleTo($user)->where('status', AppealStatus::Open->value)->count();

        return $n ? (string) $n : null;
    }

    public static function respondAction(): Action
    {
        return Action::make('respond')->label(__('admin.actions.respond'))->icon(Heroicon::OutlinedChatBubbleBottomCenterText)->color('primary')
            ->visible(fn (Appeal $record) => $record->status === AppealStatus::Open && auth()->user()->can('respond', $record))
            ->modalDescription(fn (Appeal $record) => $record->text)
            ->modalContent(fn (Appeal $record) => $record->photos ? view('filament.appeals.photos', ['appeal' => $record]) : null)
            ->schema([
                Radio::make('decision')->label(__('admin.fields.decision'))->required()->inline()
                    ->options([AppealStatus::Accepted->value => AppealStatus::Accepted->label(), AppealStatus::Rejected->value => AppealStatus::Rejected->label()]),
                Textarea::make('response')->label(__('admin.fields.response'))->required()->rows(3)->helperText(__('admin.help.appeal_response')),
            ])
            ->action(fn (Appeal $record, array $data) => RunsActions::run(
                fn () => app(RespondToAppeal::class)->handle($record, AppealStatus::from($data['decision']), $data['response'], auth()->user()),
                __('admin.notify.saved')));
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'asc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['case.unit', 'responder']))
            ->columns([
                TextColumn::make('case.file_number')->label(__('admin.fields.file_number'))->weight('bold')->searchable()
                    ->url(fn (Appeal $a) => CaseFileResource::getUrl('view', ['record' => $a->case_id])),
                TextColumn::make('case.unit.owner_name')->label(__('admin.fields.owner_name')),
                TextColumn::make('text')->label(__('admin.fields.appeal_text'))->wrap()->limit(120),
                TextColumn::make('photos')->label(__('admin.fields.photos'))->state(fn (Appeal $a) => count($a->photos ?? []))->toggleable(),
                TextColumn::make('status')->label(__('admin.fields.status'))->badge(),
                TextColumn::make('response')->label(__('admin.fields.response'))->wrap()->limit(80)->placeholder('-')->toggleable(),
                TextColumn::make('created_at')->label(__('admin.fields.created_at'))->since(Clock::TZ)->sortable(),
            ])
            ->filters([SelectFilter::make('status')->label(__('admin.fields.status'))->options(AppealStatus::class)->default(AppealStatus::Open->value)])
            ->recordActions([self::respondAction()]);
    }

    public static function getPages(): array
    {
        return ['index' => ListAppeals::route('/')];
    }
}
