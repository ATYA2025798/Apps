<?php

namespace App\Actions\Intake;

use App\Actions\Tickets\FindActiveWarranty;
use App\Enums\CheckResult;
use App\Enums\DeviceType;
use App\Enums\LockType;
use App\Enums\PhotoStage;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Customer;
use App\Models\Device;
use App\Models\Ticket;
use App\Models\User;
use App\Support\Clock;
use App\Support\Counter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Intake wizard (spec §5): customer → device → inspection → photos → signature → ticket.
 * Finds the customer by phone and the device by IMEI/serial, flags an active warranty, numbers the ticket
 * (S-YYYY-NNNNN), creates the secret tracking token and the first timeline event.
 *
 * @phpstan-type IntakeData array{
 *   customer_id?: int|null, customer_name?: string, customer_phone?: string,
 *   device_id?: int|null, type?: string, brand?: string, model?: string, imei?: string|null, serial?: string|null, color?: string|null,
 *   problem: string, intake_check?: array<string,string>, accessories?: list<string>, intake_notes?: string|null,
 *   lock_type?: string, lock_code?: string|null, estimate?: int|null, deposit?: int|null, technician_id?: int|null,
 *   priority?: string, due_at?: mixed, photos?: list<string>, signature?: string|null
 * }
 */
class CreateTicket
{
    public function __construct(private readonly FindActiveWarranty $warranties) {}

    /** @param IntakeData $data */
    public function handle(array $data, ?User $by = null): Ticket
    {
        $lockType = LockType::from($data['lock_type'] ?? LockType::None->value);
        $lockCode = $lockType === LockType::None ? null : (trim((string) ($data['lock_code'] ?? '')) ?: null);
        if ($lockType !== LockType::None && $lockCode === null) {
            throw new BusinessRuleException(__('siyanati.errors.lock_code_required'), 'lock_code');
        }
        if (! empty($data['technician_id']) && ! User::query()->technicians()->whereKey($data['technician_id'])->exists()) {
            throw new BusinessRuleException(__('siyanati.errors.not_a_technician'), 'technician_id');
        }

        if ((int) ($data['estimate'] ?? 0) > 0 && (int) ($data['deposit'] ?? 0) > (int) $data['estimate']) {
            throw new BusinessRuleException(__('siyanati.errors.deposit_too_big'), 'deposit');
        }

        return DB::transaction(function () use ($data, $by, $lockType, $lockCode) {
            $customer = $this->customer($data);
            $device = $this->device($customer, $data);
            // Same device already here (double tap, two receptionists): one job, one receipt.
            if ($open = $device->tickets()->open()->first()) {
                throw new BusinessRuleException(__('siyanati.errors.device_in_shop', ['number' => $open->number]), 'device_id');
            }

            $warranty = $this->warranties->handle($device->imei, $device->serial, $device->id);

            $ticket = Ticket::query()->create([
                'number' => Counter::ticketNumber(),
                'customer_id' => $customer->id,
                'device_id' => $device->id,
                'problem' => $data['problem'],
                'intake_check' => $this->inspection($data['intake_check'] ?? []),
                'accessories' => array_values(array_filter($data['accessories'] ?? [])),
                'intake_notes' => $data['intake_notes'] ?? null,
                'lock_type' => $lockType,
                'lock_code' => $lockCode,
                'estimate' => $data['estimate'] ?? null,
                'deposit' => (int) ($data['deposit'] ?? 0),
                'currency' => config('siyanati.currency'),
                'technician_id' => $data['technician_id'] ?? null,
                'received_by' => $by?->id,
                'priority' => $data['priority'] ?? TicketPriority::Normal->value,
                'due_at' => $data['due_at'] ?? Clock::now()->addHours((int) config('siyanati.default_due_hours'))->utc(),
                'tracking_token' => Str::random(32),
                'status' => TicketStatus::Received,
                'warranty_claim_of' => $warranty?->id,
            ]);

            $ticket->events()->create([
                'status' => TicketStatus::Received, 'user_id' => $by?->id, 'actor' => 'staff',
                'note' => $warranty ? __('siyanati.events.under_warranty', ['number' => $warranty->ticket?->number, 'date' => Clock::show($warranty->ends_at, 'Y-m-d')], 'ar') : null,
                'is_public' => true,
            ]);

            foreach ($data['photos'] ?? [] as $path) {
                $ticket->photos()->create(['stage' => PhotoStage::Intake, 'path' => $path, 'uploaded_by' => $by?->id]);
            }
            if (! empty($data['signature'])) {
                $ticket->update(['signature_path' => $this->storeSignature($ticket, $data['signature'])]);
            }

            return $ticket->refresh();
        });
    }

    /** @param IntakeData $data */
    private function customer(array $data): Customer
    {
        if (! empty($data['customer_id'])) {
            return Customer::query()->findOrFail($data['customer_id']);
        }
        $phone = trim((string) ($data['customer_phone'] ?? ''));
        $existing = Customer::withTrashed()->where('phone', $phone)->first();
        if ($existing) {
            if ($existing->trashed()) {
                $existing->restore();
            }

            return $existing;
        }

        return Customer::query()->create(['name' => trim((string) $data['customer_name']), 'phone' => $phone]);
    }

    /** @param IntakeData $data */
    private function device(Customer $customer, array $data): Device
    {
        if (! empty($data['device_id'])) {
            $device = Device::query()->findOrFail($data['device_id']);
            if ($device->customer_id !== $customer->id) {
                throw new BusinessRuleException(__('siyanati.errors.device_other_customer'), 'device_id');
            }

            return $device;
        }
        $imei = FindActiveWarranty::normalize($data['imei'] ?? null);
        if ($imei) {
            $known = Device::query()->where('customer_id', $customer->id)->where('imei', $imei)->first();
            if ($known) {
                return $known;
            }
        }

        return $customer->devices()->create([
            'type' => $data['type'] ?? DeviceType::Phone->value,
            'brand' => trim((string) $data['brand']),
            'model' => trim((string) $data['model']),
            'imei' => $imei,
            'serial' => isset($data['serial']) ? (trim($data['serial']) ?: null) : null,
            'color' => $data['color'] ?? null,
        ]);
    }

    /**
     * @param  array<string, string>  $given
     * @return array<string, string>
     */
    private function inspection(array $given): array
    {
        $out = CheckResult::blankInspection();
        foreach ($given as $item => $result) {
            if (array_key_exists($item, $out) && CheckResult::tryFrom((string) $result)) {
                $out[$item] = $result;
            }
        }

        return $out;
    }

    /** Signature pad sends a PNG data URL → private disk. */
    private function storeSignature(Ticket $ticket, string $dataUrl): ?string
    {
        if (! preg_match('#^data:image/png;base64,([A-Za-z0-9+/=]+)$#', $dataUrl, $m)) {
            return null;
        }
        $png = base64_decode($m[1], true);
        if ($png === false || strlen($png) > 512 * 1024 || ! str_starts_with($png, "\x89PNG")) {
            return null;
        }
        $path = 'signatures/'.$ticket->number.'-'.Str::random(8).'.png';
        Storage::disk('local')->put($path, $png);

        return $path;
    }
}
