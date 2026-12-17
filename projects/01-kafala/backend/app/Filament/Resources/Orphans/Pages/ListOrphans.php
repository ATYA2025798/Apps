<?php

namespace App\Filament\Resources\Orphans\Pages;

use App\Enums\OrphanStatus;
use App\Filament\Resources\Orphans\OrphanResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListOrphans extends ListRecords
{
    protected static string $resource = OrphanResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make(__('admin.tabs.all')),
            'awaiting_sponsor' => Tab::make(__('admin.tabs.awaiting_sponsor'))
                ->modifyQueryUsing(fn (Builder $q) => $q->where('status', OrphanStatus::Waiting)->whereNotNull('documents_reviewed_at')),
            'awaiting_documents' => Tab::make(__('admin.tabs.awaiting_documents'))
                ->modifyQueryUsing(fn (Builder $q) => $q->whereNull('documents_reviewed_at')),
        ];
    }
}
