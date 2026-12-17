<?php

namespace App\Actions\Donations;

use App\Actions\Inventory\RecordInventoryMovement;
use App\Enums\Currency;
use App\Enums\DonationType;
use App\Enums\MovementSource;
use App\Enums\MovementType;
use App\Exceptions\BusinessRuleException;
use App\Models\Donation;
use App\Models\Setting;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

class RecordDonation
{
    public function __construct(private RecordInventoryMovement $movements) {}

    /**
     * Cash: amount_minor + currency → ILS snapshot with the rate in force (settings or given).
     * In-kind: item_id + quantity → an inventory "in" movement is created automatically.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data): Donation
    {
        $type = $data['type'] instanceof DonationType ? $data['type'] : DonationType::from($data['type']);

        return DB::transaction(function () use ($data, $type) {
            $attrs = [
                'donor_id' => $data['donor_id'],
                'type' => $type,
                'batch_id' => $data['batch_id'] ?? null,
                'received_at' => $data['received_at'] ?? now()->toDateString(),
                'note' => $data['note'] ?? null,
            ];

            if ($type === DonationType::Cash) {
                $currency = $data['currency'] instanceof Currency ? $data['currency'] : Currency::from($data['currency'] ?? 'ILS');
                $amount = (int) ($data['amount_minor'] ?? 0);
                if ($amount <= 0) {
                    throw new BusinessRuleException(__('takiya.errors.amount_positive'), 'amount_minor');
                }
                $rate = $data['rate_to_ils'] ?? self::defaultRate($currency);

                return Donation::query()->create($attrs + [
                    'amount_minor' => $amount,
                    'currency' => $currency,
                    'rate_to_ils' => $rate,
                    'amount_ils_minor' => Money::toIlsMinor($amount, $currency, (string) $rate),
                ]);
            }

            if (empty($data['item_id']) || (float) ($data['quantity'] ?? 0) <= 0) {
                throw new BusinessRuleException(__('takiya.errors.in_kind_needs_item'), 'item_id');
            }
            $donation = Donation::query()->create($attrs + ['item_id' => $data['item_id'], 'quantity' => $data['quantity']]);
            $this->movements->handle([
                'item_id' => (int) $data['item_id'],
                'type' => MovementType::In,
                'source' => MovementSource::Donation,
                'quantity' => $data['quantity'],
                'donation_id' => $donation->id,
                'note' => __('takiya.donation_from', ['donor' => $donation->donor->name]),
                'occurred_at' => $donation->received_at,
            ]);

            return $donation;
        });
    }

    public static function defaultRate(Currency $currency): string
    {
        return match ($currency) {
            Currency::ILS => '1.000000',
            Currency::USD => (string) Setting::get('usd_to_ils'),
            Currency::JOD => (string) Setting::get('jod_to_ils'),
        };
    }
}
