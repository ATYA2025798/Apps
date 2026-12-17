<?php

namespace App\Filament\Resources\Subscribers\Pages;

use App\Filament\Resources\Subscribers\SubscriberResource;
use App\Filament\Support\Fmt;
use App\Models\LedgerEntry;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSubscribers extends ListRecords
{
    protected static string $resource = SubscriberResource::class;

    public function getSubheading(): ?string
    {
        $owed = (int) LedgerEntry::query()->selectRaw('COALESCE(SUM(t.b),0) as s')
            ->fromSub(LedgerEntry::query()->selectRaw('SUM(amount_minor) as b')->groupBy('subscriber_id')->havingRaw('SUM(amount_minor) > 0'), 't')
            ->value('s');

        return __('admin.messages.outstanding_total', ['amount' => Fmt::money($owed)]);
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
