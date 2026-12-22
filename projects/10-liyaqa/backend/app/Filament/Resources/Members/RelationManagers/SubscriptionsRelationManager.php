<?php

namespace App\Filament\Resources\Members\RelationManagers;

use App\Filament\Support\SubscriptionActions;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class SubscriptionsRelationManager extends RelationManager
{
    protected static string $relationship = 'subscriptions';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.resources.subscription.many');
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('end_date', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with(['plan', 'payments', 'freezes']))
            ->columns(SubscriptionColumns::make())
            ->headerActions([SubscriptionActions::subscribe(fn () => $this->getOwnerRecord())])
            ->recordActions([SubscriptionActions::addPayment(), SubscriptionActions::freeze(), SubscriptionActions::endFreeze(), SubscriptionActions::whatsapp(), SubscriptionActions::cancel()]);
    }
}
