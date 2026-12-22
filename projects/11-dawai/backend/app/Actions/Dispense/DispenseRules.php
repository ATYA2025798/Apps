<?php

namespace App\Actions\Dispense;

use App\Enums\PaymentMethod;
use Illuminate\Validation\Rule;

final class DispenseRules
{
    /** @return array<string, mixed> */
    public static function rules(): array
    {
        return [
            'client_uuid' => ['required', 'uuid'],
            // a phone clock running ahead must not lose the sale: RecordDispense stores it as "now"
            'dispensed_at' => ['required', 'date'],
            'created_offline' => ['sometimes', 'boolean'],
            'payment_method' => ['sometimes', Rule::enum(PaymentMethod::class)],
            'with_prescription' => ['sometimes', 'boolean'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.medicine_id' => ['required', 'integer', 'exists:medicines,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            'items.*.batch_id' => ['nullable', 'integer'],
            'items.*.unit_price_minor' => ['nullable', 'integer', 'min:0', 'max:100000000'],
        ];
    }
}
