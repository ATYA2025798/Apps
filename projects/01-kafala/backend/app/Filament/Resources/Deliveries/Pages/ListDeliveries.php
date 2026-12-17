<?php

namespace App\Filament\Resources\Deliveries\Pages;

use App\Enums\DeliveryStatus;
use App\Filament\Resources\Deliveries\DeliveryResource;
use App\Models\Delivery;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListDeliveries extends ListRecords
{
    protected static string $resource = DeliveryResource::class;

    public function getTabs(): array
    {
        $tab = function (string $key, DeliveryStatus $status): Tab {
            return Tab::make(__('admin.tabs.'.$key))
                ->badge(Delivery::query()->where('status', $status->value)->count())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', $status->value));
        };

        return [
            'awaiting_review' => $tab('awaiting_review', DeliveryStatus::Uploaded),
            'awaiting_video' => $tab('awaiting_video', DeliveryStatus::PendingUpload),
            'approved' => $tab('approved', DeliveryStatus::Approved),
            'rejected' => $tab('rejected', DeliveryStatus::Rejected),
            'all' => Tab::make(__('admin.tabs.all')),
        ];
    }
}
