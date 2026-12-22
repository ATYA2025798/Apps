<?php

namespace App\Filament\Resources\Payments\Pages;

use App\Actions\Payments\RecordPayment;
use App\Enums\Currency;
use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\Payments\PaymentResource;
use App\Models\Sponsorship;
use App\Support\Money;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class CreatePayment extends CreateRecord
{
    protected static string $resource = PaymentResource::class;

    /** Shows the "yes, this amount is right" box after an amount far from the agreed one. */
    public bool $askAmount = false;

    protected function handleRecordCreation(array $data): Model
    {
        $currency = $data['currency'] instanceof Currency ? $data['currency'] : Currency::from($data['currency']);
        $amount = Money::parse((string) $data['amount'], $currency);
        try {
            $record = app(RecordPayment::class);
            $sponsorship = Sponsorship::findOrFail($data['sponsorship_id']);
            if (! ($data['amount_confirmed'] ?? false) && $record->isUnusual($sponsorship, $amount, $currency, $data['paid_at'])) {
                $this->askAmount = true;
                throw ValidationException::withMessages(['data.amount_confirmed' => __('admin.messages.amount_unusual', ['agreed' => $sponsorship->formattedAmount()])]);
            }

            return $record->handle([
                'sponsorship_id' => (int) $data['sponsorship_id'],
                'amount_minor' => $amount,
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
