<?php

namespace App\Filament\Resources\BloodRequests\Pages;

use App\Actions\Requests\CloseRequest;
use App\Actions\Requests\NotifyNextBatch;
use App\Enums\RequestStatus;
use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\BloodRequests\BloodRequestResource;
use App\Models\BloodRequest;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

/** The live follow-up page: request details + the responses board (polls every 10 s). */
class ViewBloodRequest extends ViewRecord
{
    protected static string $resource = BloodRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('notifyNow')->label(__('admin.actions.notify_next'))->icon(Heroicon::OutlinedMegaphone)->color('warning')
                ->visible(fn (BloodRequest $record) => $record->isOpen() && $record->unitsRemaining() > 0)
                ->authorize(fn (BloodRequest $record) => auth()->user()->can('cancel', $record))
                ->requiresConfirmation()
                ->action(function (BloodRequest $record) {
                    $n = app(NotifyNextBatch::class)->handle($record);
                    Notification::make()->{$n > 0 ? 'success' : 'warning'}()
                        ->title($n > 0 ? __('admin.actions.notified', ['n' => $n]) : __('admin.actions.no_more_donors'))->send();
                    $this->refreshFormData(['last_batch_no']);
                }),
            Action::make('cancel')->label(__('admin.actions.cancel_request'))->icon(Heroicon::OutlinedXCircle)->color('danger')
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
