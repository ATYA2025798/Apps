<?php

namespace App\Actions\Customers;

use App\Exceptions\BusinessRuleException;
use App\Models\Customer;
use App\Models\User;

/** Create a customer (idempotent on client_uuid so the app can add one offline). */
class SaveCustomer
{
    /**
     * @param  array{name: string, phone?: string|null, credit_limit_minor?: int|null, notes?: string|null, client_uuid?: string|null}  $data
     * @return array{customer: Customer, duplicate: bool}
     */
    public function handle(User $by, array $data): array
    {
        if (! empty($data['client_uuid']) && ($existing = Customer::withTrashed()->where('client_uuid', $data['client_uuid'])->first())) {
            if ($existing->shop_id !== $by->shop_id) {
                throw new BusinessRuleException(__('dukkani.errors.uuid_conflict'), 'client_uuid');
            }

            return ['customer' => $existing, 'duplicate' => true];
        }
        // Only the owner decides how much credit a customer gets; a cashier-created customer gets the shop default.
        $limit = $by->isOwner() && array_key_exists('credit_limit_minor', $data)
            ? $data['credit_limit_minor']
            : (int) config('dukkani.default_credit_limit_minor');

        return ['customer' => Customer::query()->create([
            'shop_id' => $by->shop_id,
            'name' => $data['name'],
            'phone' => $data['phone'] ?? null,
            'credit_limit_minor' => $limit,
            'notes' => $data['notes'] ?? null,
            'client_uuid' => $data['client_uuid'] ?? null,
            'created_by' => $by->id,
        ]), 'duplicate' => false];
    }
}
