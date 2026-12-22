<?php

namespace App\Actions\Ledger;

use App\Actions\Cash\CorrectClosedSession;
use App\Actions\Cash\CurrentSession;
use App\Enums\Currency;
use App\Enums\LedgerType;
use App\Exceptions\BusinessRuleException;
use App\Models\Customer;
use App\Models\LedgerEntry;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * A customer pays (part of) his debt. In ILS, or in USD converted at the given/day rate (snapshot kept).
 * Idempotent on client_uuid: a repeated sync returns the existing entry.
 */
class RecordPayment
{
    public function __construct(private AppendEntry $append, private CurrentSession $session, private CorrectClosedSession $correct) {}

    /**
     * @param  array{amount_minor: int, currency?: string|null, exchange_rate?: string|null, note?: string|null, client_uuid?: string|null, occurred_at?: mixed}  $data
     * @return array{entry: LedgerEntry, duplicate: bool}
     */
    public function handle(Customer $customer, User $by, array $data): array
    {
        if (! empty($data['client_uuid'])) {
            $existing = LedgerEntry::query()->where('client_uuid', $data['client_uuid'])->first();
            if ($existing) {
                if ($existing->customer_id !== $customer->id) {
                    throw new BusinessRuleException(__('dukkani.errors.uuid_conflict'), 'client_uuid');
                }

                return ['entry' => $existing, 'duplicate' => true];
            }
        }

        $currency = Currency::from($data['currency'] ?? 'ILS');
        $amount = (int) $data['amount_minor'];
        if ($amount <= 0) {
            throw new BusinessRuleException(__('dukkani.errors.amount_positive'), 'amount_minor');
        }
        $rate = '1';
        $foreign = null;
        if ($currency !== Currency::ILS) {
            $rate = (string) ($data['exchange_rate'] ?? '');
            if ($rate === '' || Money::decimalToMicro($rate) <= 0) {
                throw new BusinessRuleException(__('dukkani.errors.rate_required'), 'exchange_rate');
            }
            $foreign = $amount;
            $amount = Money::toIlsMinor($amount, $currency, $rate);
        }

        $occurredAt = isset($data['occurred_at']) ? Carbon::parse($data['occurred_at'])->utc() : now();
        if ($occurredAt->isAfter(now())) {
            $occurredAt = now();
        }

        return DB::transaction(function () use ($customer, $by, $data, $amount, $currency, $rate, $foreign, $occurredAt) {
            // a payment synced later belongs to the drawer that was open when the money was taken
            $session = $this->session->at($by, $occurredAt);
            $entry = $this->append->handle($customer, LedgerType::Payment, -$amount, $by, [
                'currency' => $currency,
                'exchange_rate' => $rate,
                'foreign_amount_minor' => $foreign,
                'note' => $data['note'] ?? null,
                'client_uuid' => $data['client_uuid'] ?? null,
                'occurred_at' => $occurredAt,
                'cash_session_id' => $session?->id,
            ]);
            $this->correct->handle($session);

            return ['entry' => $entry, 'duplicate' => false];
        });
    }
}
