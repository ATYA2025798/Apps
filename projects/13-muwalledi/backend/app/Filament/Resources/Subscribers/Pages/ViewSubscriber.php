<?php

namespace App\Filament\Resources\Subscribers\Pages;

use App\Filament\Resources\Subscribers\SubscriberResource;
use Filament\Actions\ActionGroup;
use Filament\Resources\Pages\ViewRecord;

class ViewSubscriber extends ViewRecord
{
    protected static string $resource = SubscriberResource::class;

    protected function getHeaderActions(): array
    {
        $actions = SubscriberResource::headerActions();

        // Primary actions visible, the rest grouped to keep the header readable.
        return [...array_slice($actions, 0, 3), ActionGroup::make(array_slice($actions, 3))->label(__('admin.actions.more'))->button()->color('gray')];
    }
}
