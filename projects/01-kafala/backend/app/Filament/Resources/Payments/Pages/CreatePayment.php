<?php

namespace App\Filament\Resources\Payments\Pages;

use App\Actions\Payments\RecordPayment;
use App\Enums\Currency;
use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\Payments\PaymentResource;
use App\Support\Money;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class CreatePayment extends CreateRecord
{
    protected static string $resource = PaymentResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $currency = $data['currency'] instanceof Currency ? $data['currency'] : Currency::from($data['currency']);
        try {
            return app(RecordPayment::class)->handle([
                'sponsorship_id' => (int) $data['sponsorship_id'],
                'amount_minor' => Money::parse((string) $data['amount'], $currency),
                'currency' => $currency->value,
                'period_month' => $data['period_month'],
                'paid_at' => $data['paid_at'],
                'method' => $data['method'] instanceof \BackedEnum ? $data['method']->value : $data['method'],
                'reference' => $data['reference'] ?? null,
                'notes' => $data['notes'] ?? null,
            ], auth()->user());
        } catch (BusinessRuleException $e) {
            $field = match ($e->field) {
                'amount_minor' => 'amount',
                default => $e->field,
            };
            throw ValidationException::withMessages(['data.'.$field => $e->getMessage()]);
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
