<?php

namespace App\Filament\Resources\BloodRequests\RelationManagers;

use App\Actions\Requests\UpdateResponseStatus;
use App\Enums\ResponseStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\RequestResponse;
use App\Support\Clock;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Spec §5 "لوحة متابعة الردود لحظياً": refreshes every 10 seconds (polling; no websocket server needed).
 * Contact details are shown only for donors who accepted (declined rows hide them).
 */
class ResponsesRelationManager extends RelationManager
{
    protected static string $relationship = 'responses';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.resources.response.title');
    }

    /** Without these Filament derives the label from the relationship's model class ("request responses"). */
    protected static function getModelLabel(): ?string
    {
        return __('admin.resources.response.one');
    }

    protected static function getPluralModelLabel(): ?string
    {
        return __('admin.resources.response.many');
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        $run = function (string $method, RequestResponse $record, ...$args) {
            try {
                app(UpdateResponseStatus::class)->{$method}($record, ...$args);
                Notification::make()->success()->title(__('admin.actions.saved'))->send();
            } catch (BusinessRuleException $e) {
                Notification::make()->danger()->title($e->getMessage())->send();
            }
        };
        $can = fn (RequestResponse $r) => auth()->user()->can('update', $r);

        return $table
            ->emptyStateHeading(__('admin.empty.response.heading'))
            ->emptyStateDescription(__('admin.empty.response.description'))
            ->poll('10s')
            ->modifyQueryUsing(fn (Builder $query) => $query->with('donor')
                ->orderByRaw("case status when 'arrived' then 0 when 'accepted' then 1 when 'donated' then 2 when 'no_show' then 3 else 4 end")
                ->orderByDesc('updated_at'))
            ->columns([
                TextColumn::make('status')->label(__('admin.fields.status'))->badge()
                    ->description(fn (RequestResponse $r) => $r->status === ResponseStatus::Accepted && $r->released_at ? __('admin.fields.released_at') : null),
                TextColumn::make('donor.name')->label(__('admin.fields.donor'))->extraAttributes(['class' => 'ui-name'])
                    ->state(fn (RequestResponse $r) => $r->status === ResponseStatus::Declined ? __('admin.hidden') : $r->donor?->name),
                TextColumn::make('donor.phone')->label(__('admin.fields.phone'))
                    ->state(fn (RequestResponse $r) => $r->status === ResponseStatus::Declined ? null : $r->donor?->phone)
                    ->url(fn (RequestResponse $r) => $r->status === ResponseStatus::Declined ? null : 'tel:'.$r->donor?->phone)
                    ->extraAttributes(['dir' => 'ltr'])->placeholder(__('admin.unset')),
                TextColumn::make('donor.blood_type')->label(__('admin.fields.blood_type'))->badge()->extraAttributes(['class' => 'nb-type']),
                TextColumn::make('accepted_at')->label(__('admin.fields.accepted_at'))->since()->placeholder(__('admin.not_yet')),
                TextColumn::make('arrived_at')->label(__('admin.fields.arrived_at'))->since()->placeholder(__('admin.not_yet')),
                TextColumn::make('donated_at')->label(__('admin.fields.donated_at'))->since()->placeholder(__('admin.not_yet')),
                TextColumn::make('released_at')->label(__('admin.fields.released_at'))->since()->placeholder(__('admin.not_yet'))->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([SelectFilter::make('status')->label(__('admin.fields.status'))->options(ResponseStatus::class)])
            ->recordActions([
                Action::make('arrived')->label(__('admin.actions.arrived'))->icon(Heroicon::OutlinedMapPin)->color('gray')
                    ->visible(fn (RequestResponse $r) => $r->status === ResponseStatus::Accepted)
                    ->authorize($can)
                    ->action(fn (RequestResponse $record) => $run('arrived', $record)),
                Action::make('confirm')->label(__('admin.actions.confirm_donation'))->icon(Heroicon::OutlinedCheckBadge)->color('success')
                    ->visible(fn (RequestResponse $r) => $r->status->isPending())
                    ->authorize($can)
                    ->schema([DatePicker::make('donated_on')->label(__('admin.fields.donated_on'))->default(Clock::today())->maxDate(Clock::today())->required()])
                    ->action(fn (RequestResponse $record, array $data) => $run('confirmDonation', $record, auth()->user(), substr((string) $data['donated_on'], 0, 10))),
                Action::make('noShow')->label(__('admin.actions.no_show'))->icon(Heroicon::OutlinedUserMinus)->color('gray')
                    ->visible(fn (RequestResponse $r) => $r->status->isPending() && ! $r->released_at)
                    ->authorize($can)
                    ->requiresConfirmation()
                    ->action(fn (RequestResponse $record) => $run('noShow', $record)),
                Action::make('undoNoShow')->label(__('admin.actions.undo_no_show'))->icon(Heroicon::OutlinedArrowUturnLeft)->color('gray')
                    ->visible(fn (RequestResponse $r) => $r->status === ResponseStatus::NoShow)
                    ->authorize($can)
                    ->action(fn (RequestResponse $record) => $run('undoNoShow', $record)),
            ]);
    }
}
