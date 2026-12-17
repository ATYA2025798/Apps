<?php

namespace App\Filament\Resources\Purchases\Pages;

use App\Actions\Stock\RecordPurchase;
use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\Purchases\PurchaseResource;
use App\Support\Money;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Exceptions\Halt;
use Illuminate\Database\Eloquent\Model;

class CreatePurchase extends CreateRecord
{
    protected static string $resource = PurchaseResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $data['items'] = array_values(array_map(fn ($i) => [
            'product_id' => (int) $i['product_id'],
            'qty' => (string) $i['qty'],
            'unit_cost_minor' => Money::parse((string) $i['unit_cost']),
        ], $data['items'] ?? []));
        try {
            return app(RecordPurchase::class)->handle(auth()->user(), $data);
        } catch (BusinessRuleException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();

            throw new Halt;
        }
    }

    protected function getRedirectUrl(): string
    {
        return PurchaseResource::getUrl('view', ['record' => $this->getRecord()]);
    }
}
