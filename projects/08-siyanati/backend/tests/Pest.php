<?php

use App\Actions\Intake\CreateTicket;
use App\Actions\Tickets\ChangeStatus;
use App\Actions\Tickets\SendQuote;
use App\Enums\Role;
use App\Enums\TicketStatus;
use App\Models\Part;
use App\Models\Ticket;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(function () {
        $this->seed(RolesSeeder::class);
        // Saturday 2026-12-19, 10:00 Gaza time.
        Date::setTestNow(CarbonImmutable::parse('2026-12-19 10:00', 'Asia/Gaza'));
    })
    ->afterEach(fn () => Date::setTestNow())
    ->in('Feature');

function staff(Role $role, array $attrs = []): User
{
    return User::factory()->create($attrs)->assignRole($role->value);
}

/**
 * The shop: owner, receptionist, two technicians.
 *
 * @return array{owner: User, reception: User, tech: User, tech2: User}
 */
function shop(): array
{
    return [
        'owner' => staff(Role::Owner),
        'reception' => staff(Role::Receptionist),
        'tech' => staff(Role::Technician, ['name' => 'الفني الأول']),
        'tech2' => staff(Role::Technician, ['name' => 'الفني الثاني']),
    ];
}

/** Intake through the real action (customer + device + ticket). */
function intake(array $over = [], ?User $by = null): Ticket
{
    return app(CreateTicket::class)->handle($over + [
        'customer_name' => 'زبون تجريبي',
        'customer_phone' => '0599'.str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT),
        'type' => 'phone', 'brand' => 'Samsung', 'model' => 'Galaxy A14',
        'imei' => '356789012345678',
        'problem' => 'الشاشة مكسورة',
    ], $by);
}

/** Walk a ticket along the happy path up to $to (as front desk), sending a quote when needed. */
function advance(Ticket $ticket, TicketStatus $to, User $by): Ticket
{
    $path = [TicketStatus::Diagnosing, TicketStatus::WaitingApproval, TicketStatus::Approved, TicketStatus::Repairing, TicketStatus::Testing, TicketStatus::Ready];
    $at = array_search($ticket->status, $path, true);
    foreach (array_slice($path, $at === false ? 0 : $at + 1) as $step) {
        if ($ticket->status === $to) {
            break;
        }
        if ($step === TicketStatus::WaitingApproval) {
            $ticket = app(SendQuote::class)->handle($ticket, [['description' => 'شاشة', 'qty' => 1, 'unit_price' => 20000], ['description' => 'أجرة', 'qty' => 1, 'unit_price' => 5000]], $by)['ticket'];
        } else {
            $ticket = app(ChangeStatus::class)->handle($ticket, $step, $by)['ticket'];
        }
    }

    return $ticket->refresh();
}

function part(array $over = []): Part
{
    return Part::factory()->create($over + ['name' => 'شاشة Galaxy A14', 'compatible_models' => ['Galaxy A14'], 'cost_price' => 10000, 'sell_price' => 18000, 'quantity' => 5]);
}
