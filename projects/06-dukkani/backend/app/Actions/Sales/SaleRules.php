<?php

namespace App\Actions\Sales;

use App\Enums\Currency;
use App\Enums\PaymentMethod;
use Illuminate\Validation\Rule;

/** Validation rules for one sale payload (used by the batch endpoint per item). */
final class SaleRules
{
    /** @return array<string, mixed> */
    public static function rules(): array
    {
        return [
            'client_uuid' => ['required', 'uuid'],
            'sold_at' => ['required', 'date'],
            'created_offline' => ['sometimes', 'boolean'],
            'customer_id' => ['nullable', 'integer'],
            'customer_client_uuid' => ['nullable', 'uuid'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'discount_minor' => ['nullable', 'integer', 'min:0'],
            'paid_cash_minor' => ['nullable', 'integer', 'min:0'],
            'paid_app_minor' => ['nullable', 'integer', 'min:0'],
            'currency' => ['nullable', Rule::enum(Currency::class)],
            'exchange_rate' => ['nullable', 'regex:/^\d+(\.\d{1,6})?$/'],
            'cash_foreign_minor' => ['nullable', 'integer', 'min:0'],
            'owner_pin' => ['nullable', 'string', 'max:12'],
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.qty' => ['required', 'regex:/^\d+(\.\d{1,3})?$/'],
            'items.*.unit_price_minor' => ['required', 'integer', 'min:0', 'max:100000000'],
        ];
    }
}
