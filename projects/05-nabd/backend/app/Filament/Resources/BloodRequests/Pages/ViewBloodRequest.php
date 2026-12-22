<?php

namespace App\Filament\Resources\BloodRequests\Pages;

use App\Actions\Requests\CloseRequest;
use App\Actions\Requests\ExtendRequest;
use App\Actions\Requests\NotifyNextBatch;
use App\Enums\RequestStatus;
use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\BloodRequests\BloodRequestResource;
use App\Filament\Resources\BloodRequests\Widgets\RequestBags;
use App\Models\BloodRequest;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

/** The live follow-up page: request details + the responses board (polls every 10 s). */
class ViewBloodRequest extends ViewRecord
{
    protected static string $resource = BloodRequestResource::class;

    public function getTitle(): string
    {
        return __('admin.resources.request.one').' '.$this->getRecord()->getKey();
    }

    /** The header widget shows the facts; without this Filament would print the disabled create form under it. */
    protected function hasInfolist(): bool
    {
        return true;
    }

    protected function getHeaderWidgets(): array
    {
        return [RequestBags::class];
    }

    public function getHeaderWidgetsColumns(): int|array
    {
        return 1;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('notifyNow')->label(__('admin.actions.notify_next'))->icon(Heroicon::OutlinedMegaphone)->color('primary')
                ->visible(fn (BloodRequest $record) => $record->isOpen() && $record->unitsRemaining() > 0)
                ->authorize(fn (BloodRequest $record) => auth()->user()->can('cancel', $record))
                ->requiresConfirmation()
                ->action(function (BloodRequest $record) {
                    $n = app(NotifyNextBatch::class)->handle($record);
                    Notification::make()->{$n > 0 ? 'success' : 'warning'}()
                        ->title($n > 0 ? __('admin.actions.notified', ['n' => $n]) : __('admin.actions.no_more_donors'))->send();
                    $this->refreshFormData(['last_batch_no']);
                }),
            Action::make('extend')->label(fn (BloodRequest $record) => __($record->isOpen() ? 'admin.actions.extend' : 'admin.actions.reopen'))
                ->icon(Heroicon::OutlinedClock)->color('gray')
                ->visible(fn (BloodRequest $record) => in_array($record->status, [RequestStatus::Open, RequestStatus::Expired], true) && $record->unitsRemaining() > 0)
                ->authorize(fn (BloodRequest $record) => auth()->user()->can('extend', $record))
                ->modalDescription(__('admin.help.extend'))
                ->schema([TextInput::make('hours')->label(__('admin.fields.extra_hours'))->numeric()->required()->default(6)
                    ->minValue(config('nabd.request_hours.min'))->maxValue(config('nabd.request_hours.max'))->suffix(__('admin.units.hours'))])
                ->action(function (BloodRequest $record, array $data) {
                    try {
                        app(ExtendRequest::class)->handle($record, (int) $data['hours']);
                        Notification::make()->success()->title(__('admin.actions.extended'))->send();
                    } catch (BusinessRuleException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();
                    }
                }),
            Action::make('cancel')->label(__('admin.actions.cancel_request'))->icon(Heroicon::OutlinedXCircle)->color('gray')
                ->visible(fn (BloodRequest $record) => $record->status === RequestStatus::Open)
                ->authorize(fn (BloodRequest $record) => auth()->user()->can('cancel', $record))
                ->requiresConfirmation()
                ->modalDescription(__('admin.help.cancel_request'))
                ->action(function (BloodRequest $record) {
                    try {
                        app(CloseRequest::class)->handle($record, RequestStatus::Cancelled);
                        Notification::make()->success()->title(__('admin.actions.request_cancelled'))->send();
                    } catch (BusinessRuleException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();
                    }
                }),
        ];
    }
}
