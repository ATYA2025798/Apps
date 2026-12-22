<?php

namespace App\Filament\Resources\Cases;

use App\Actions\Cases\AdvanceCase;
use App\Actions\Cases\AllocateFunds;
use App\Actions\Cases\AssignPartner;
use App\Actions\Cases\IssueAccessCode;
use App\Enums\CaseStage;
use App\Filament\Support\RunsActions;
use App\Models\CaseFile;
use App\Models\Partner;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;

/** Case actions shared by the table, the view page and the cases board. */
final class CaseActions
{
    public static function advance(): Action
    {
        return Action::make('advance')
            ->label(fn (CaseFile $record) => $record->stage->next() ? __('admin.actions.move_to', ['stage' => $record->stage->next()->label()]) : '')
            ->icon(Heroicon::OutlinedArrowLeftCircle)->color('primary')
            ->visible(fn (CaseFile $record) => ($next = $record->stage->next()) && $next !== CaseStage::Funded
                && AdvanceCase::mayMove($record, $next, auth()->user()))
            ->schema([Textarea::make('note')->label(__('admin.fields.note'))->rows(2)
                ->helperText(fn (CaseFile $record) => $record->stage->next()?->ownerReadsNote() ? __('admin.help.stage_note') : null)])
            ->action(fn (CaseFile $record, array $data) => RunsActions::run(
                fn () => app(AdvanceCase::class)->handle($record, $record->stage->next(), auth()->user(), $data['note'] ?? null),
                __('admin.notify.stage_moved')));
    }

    public static function assignPartner(): Action
    {
        return Action::make('assignPartner')->label(__('admin.actions.assign_partner'))->icon(Heroicon::OutlinedBuildingOffice2)->color('gray')
            ->visible(fn (CaseFile $record) => auth()->user()->isAdmin() && $record->stage === CaseStage::Approved && $record->funded_amount === 0)
            ->schema([Select::make('partner_id')->label(__('admin.fields.partner'))->options(fn () => Partner::query()->orderBy('name')->pluck('name', 'id'))
                ->default(fn (CaseFile $record) => $record->partner_id)->searchable()])
            ->action(fn (CaseFile $record, array $data) => RunsActions::run(
                fn () => app(AssignPartner::class)->handle($record, $data['partner_id'] ? Partner::query()->find($data['partner_id']) : null, auth()->user()),
                __('admin.notify.saved')));
    }

    public static function allocate(): Action
    {
        return Action::make('allocate')->label(__('admin.actions.allocate'))->icon(Heroicon::OutlinedBanknotes)->color('success')
            ->visible(function (CaseFile $record) {
                $u = auth()->user();
                $stageOk = $record->stage->position() >= CaseStage::Approved->position() && $record->stage !== CaseStage::Closed;

                return $stageOk && ($u->isAdmin() || ($u->isPartner() && $record->partner_id !== null && $u->partner_id === $record->partner_id));
            })
            ->schema(fn (CaseFile $record) => [
                Select::make('partner_id')->label(__('admin.fields.partner'))->required()
                    ->options(fn () => auth()->user()->isAdmin()
                        ? Partner::query()->when($record->partner_id, fn ($q) => $q->whereKey($record->partner_id))->orderBy('name')->pluck('name', 'id')
                        : Partner::query()->whereKey(auth()->user()->partner_id)->pluck('name', 'id'))
                    ->default($record->partner_id ?? (auth()->user()->isPartner() ? auth()->user()->partner_id : null)),
                TextInput::make('amount')->label(__('admin.fields.amount'))->numeric()->minValue(1)->required()->live(onBlur: true)->prefix(Money::symbol())
                    ->default(Money::toMajor(max(0, $record->estimated_cost - $record->funded_amount)))
                    ->helperText(__('admin.help.allocation', ['estimate' => Money::format($record->estimated_cost), 'funded' => Money::format($record->funded_amount)])),
                DatePicker::make('allocated_on')->label(__('admin.fields.date'))->default(now('Asia/Gaza')->toDateString())->required(),
                Checkbox::make('over_estimate')->label(fn (Get $get) => __('admin.help.over_estimate', [
                    'total' => Money::format($record->funded_amount + Money::toMinor($get('amount'))), 'estimate' => Money::format($record->estimated_cost),
                ]))->visible(fn (Get $get) => $record->funded_amount + Money::toMinor($get('amount')) > $record->estimated_cost)->accepted()->dehydrated(false),
            ])
            ->action(fn (CaseFile $record, array $data) => RunsActions::run(
                fn () => app(AllocateFunds::class)->handle($record, Partner::query()->findOrFail($data['partner_id']), Money::toMinor($data['amount']), auth()->user(), $data['allocated_on']),
                __('admin.notify.allocated')));
    }

    /** Shows the new code once (to print or read to the owner); only its hash is stored. */
    public static function issueCode(): Action
    {
        return Action::make('issueCode')->label(__('admin.actions.issue_code'))->icon(Heroicon::OutlinedKey)->color('gray')
            ->visible(fn (CaseFile $record) => auth()->user()->can('issueAccessCode', $record))
            ->requiresConfirmation()->modalDescription(__('admin.help.issue_code'))
            ->action(function (CaseFile $record) {
                $code = RunsActions::run(fn () => app(IssueAccessCode::class)->handle($record, auth()->user()));
                if ($code) {
                    Notification::make()->success()->persistent()
                        ->title(__('admin.notify.code_issued', ['file' => $record->file_number]))
                        ->body(__('admin.notify.code_body', ['code' => $code]))->send();
                }
            });
    }

    public static function pdf(): Action
    {
        return Action::make('pdf')->label(__('admin.actions.unit_pdf'))->icon(Heroicon::OutlinedDocumentArrowDown)->color('gray')
            ->url(fn (CaseFile $record) => route('cases.pdf', $record), shouldOpenInNewTab: true);
    }
}
