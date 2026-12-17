<?php

namespace Database\Factories;

use App\Enums\CheckResult;
use App\Enums\LockType;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Device;
use App\Models\Ticket;
use App\Support\Counter;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** @extends Factory<Ticket> */
class TicketFactory extends Factory
{
    public function definition(): array
    {
        return [
            'number' => fn () => DB::transaction(fn () => Counter::ticketNumber()),
            'device_id' => Device::factory(),
            'customer_id' => fn (array $a) => Device::query()->find($a['device_id'])->customer_id,
            'problem' => 'الشاشة مكسورة',
            'intake_check' => CheckResult::blankInspection(),
            'accessories' => [],
            'lock_type' => LockType::None,
            'estimate' => 15000,
            'deposit' => 0,
            'priority' => TicketPriority::Normal,
            'due_at' => now()->addDays(2),
            'tracking_token' => fn () => Str::random(32),
            'status' => TicketStatus::Received,
        ];
    }

    public function status(TicketStatus $status): static
    {
        return $this->state(['status' => $status]);
    }

    public function locked(string $code = '2580', LockType $type = LockType::Pin): static
    {
        return $this->state(['lock_type' => $type, 'lock_code' => $code]);
    }
}
