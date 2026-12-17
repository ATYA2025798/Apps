<?php

use App\Enums\TicketStatus as S;
use App\Filament\Pages\IntakeWizard;
use App\Filament\Pages\Reports;
use App\Filament\Pages\TicketsBoard;
use App\Filament\Resources;
use App\Filament\Widgets;
use App\Models\Customer;
use App\Models\Ticket;
use Filament\Actions\Testing\TestAction;
use Filament\Pages\Dashboard;
use Livewire\Livewire;

beforeEach(function () {
    $this->s = shop();
    $this->t = intake(['technician_id' => $this->s['tech']->id, 'customer_name' => 'نور التجريبية']);
    part();
});

it('renders every dashboard page and widget for the owner', function (string $page) {
    $this->actingAs($this->s['owner']);
    Livewire::test($page)->assertOk();
})->with([
    Dashboard::class, IntakeWizard::class, TicketsBoard::class, Reports::class,
    Resources\Tickets\Pages\ListTickets::class,
    Resources\Customers\Pages\ManageCustomers::class,
    Resources\Devices\Pages\ManageDevices::class,
    Resources\Parts\Pages\ManageParts::class,
    Resources\Invoices\Pages\ManageInvoices::class,
    Resources\Warranties\Pages\ManageWarranties::class,
    Resources\Users\Pages\ManageUsers::class,
    Widgets\ShopOverview::class, Widgets\InShopChart::class, Widgets\RevenueChart::class,
    Widgets\ReadyUncollected::class, Widgets\TechnicianPerformance::class,
]);

it('renders the ticket page and edit page', function () {
    $this->actingAs($this->s['reception']);
    Livewire::test(Resources\Tickets\Pages\ViewTicket::class, ['record' => $this->t->id])->assertOk()->assertSee('نور التجريبية');
    Livewire::test(Resources\Tickets\Pages\EditTicket::class, ['record' => $this->t->id])->assertOk();
    $this->get(Resources\Tickets\TicketResource::getUrl('view', ['record' => $this->t]))->assertOk();
});

it('keeps reception out of owner pages and technicians out of front-desk pages', function () {
    $this->actingAs($this->s['reception']);
    $this->get('/admin')->assertOk();
    $this->get(IntakeWizard::getUrl())->assertOk();
    $this->get(Resources\Users\UserResource::getUrl('index'))->assertForbidden();
    $this->get(Reports::getUrl())->assertForbidden();

    $this->actingAs($this->s['tech']);
    $this->get('/admin')->assertOk();
    $this->get(TicketsBoard::getUrl())->assertOk();
    $this->get(IntakeWizard::getUrl())->assertForbidden();
    $this->get(Resources\Customers\CustomerResource::getUrl('index'))->assertForbidden();
    $this->get(Resources\Invoices\InvoiceResource::getUrl('index'))->assertForbidden();
    // another technician's ticket is outside his query scope → not found
    $this->get(Resources\Tickets\TicketResource::getUrl('view', ['record' => intake(['technician_id' => $this->s['tech2']->id])]))->assertNotFound();
});

it('creates a ticket through the intake wizard', function () {
    $this->actingAs($this->s['reception']);
    Livewire::test(IntakeWizard::class)
        ->fillForm([
            'customer_phone' => '0598123123', 'customer_name' => 'رامي الاختبار',
            'type' => 'phone', 'brand' => 'Apple', 'model' => 'iPhone 12', 'imei' => '359999999999999',
            'problem' => 'البطارية تفرغ بسرعة',
            'intake_check.screen' => 'ok', 'intake_check.back' => 'damaged',
            'accessories' => ['شاحن'],
            'lock_type' => 'pin', 'lock_code' => '5555',
            'technician_id' => $this->s['tech2']->id, 'priority' => 'high',
            'estimate' => 120, 'deposit' => 20,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $t = Ticket::query()->latest('id')->first();
    expect($t->customer->name)->toBe('رامي الاختبار')
        ->and($t->device->model)->toBe('iPhone 12')
        ->and($t->intake_check['back'])->toBe('damaged')
        ->and($t->accessories)->toBe(['شاحن'])
        ->and($t->lock_code)->toBe('5555')
        ->and($t->estimate)->toBe(12000)->and($t->deposit)->toBe(2000)
        ->and($t->technician_id)->toBe($this->s['tech2']->id);
});

it('validates the wizard', function () {
    $this->actingAs($this->s['reception']);
    Livewire::test(IntakeWizard::class)->fillForm(['customer_phone' => '123', 'lock_type' => 'pin'])->call('create')
        ->assertHasFormErrors(['customer_phone', 'customer_name', 'brand', 'model', 'problem', 'lock_code']);
    expect(Ticket::count())->toBe(1);
});

it('moves cards on the Kanban board through the state machine', function () {
    $this->actingAs($this->s['tech']);
    Livewire::test(TicketsBoard::class)->assertSee($this->t->number)
        ->call('move', $this->t->id, 'diagnosing')->assertNotified();
    expect($this->t->fresh()->status)->toBe(S::Diagnosing);

    Livewire::test(TicketsBoard::class)->call('move', $this->t->id, 'ready');   // illegal jump
    expect($this->t->fresh()->status)->toBe(S::Diagnosing);

    Livewire::test(TicketsBoard::class)->call('move', $this->t->id, 'waiting_approval')   // needs a quote → ticket page
        ->assertRedirect(Resources\Tickets\TicketResource::getUrl('view', ['record' => $this->t]));
});

it('runs the ticket page actions: quote, phone approval, part, invoice, delivery', function () {
    $this->actingAs($this->s['reception']);
    $page = fn () => Livewire::test(Resources\Tickets\Pages\ViewTicket::class, ['record' => $this->t->id]);

    $page()->callAction('changeStatus', ['status' => 'diagnosing', 'is_public' => true])->assertHasNoActionErrors();
    $page()->callAction('sendQuote', ['items' => [['description' => 'شاشة', 'qty' => 1, 'unit_price' => 180], ['description' => 'أجرة', 'qty' => 1, 'unit_price' => 40]]])
        ->assertHasNoActionErrors();
    expect($this->t->fresh()->status)->toBe(S::WaitingApproval)->and($this->t->latestQuote()->first()->total)->toBe(22000);

    $page()->callAction('recordDecision', ['decision' => 'approved'])->assertHasNoActionErrors();
    $page()->callAction('changeStatus', ['status' => 'repairing']);
    $page()->callAction('addPart', ['part_id' => \App\Models\Part::first()->id, 'quantity' => 1])->assertHasNoActionErrors();
    $page()->callAction('changeStatus', ['status' => 'testing']);
    $page()->callAction('changeStatus', ['status' => 'ready']);
    $page()->callAction('invoice', ['labor' => 40, 'discount' => 0, 'amount_paid' => 220, 'payment_method' => 'cash'])->assertHasNoActionErrors();
    expect($this->t->fresh()->invoice->isPaid())->toBeTrue();
    $page()->callAction('deliver', ['warranty_days' => 60, 'warranty_covers' => 'الشاشة'])->assertHasNoActionErrors();

    $t = $this->t->fresh();
    expect($t->status)->toBe(S::Delivered)->and($t->warranty->days)->toBe(60)->and($t->parts()->count())->toBe(1);
});

it('reveals the lock code on the ticket page to the assigned technician only', function () {
    $t = intake(['technician_id' => $this->s['tech']->id, 'lock_type' => 'pin', 'lock_code' => '4242']);
    $this->actingAs($this->s['reception']);
    Livewire::test(Resources\Tickets\Pages\ViewTicket::class, ['record' => $t->id])->assertActionHidden('revealLock')->assertDontSee('4242');

    $this->actingAs($this->s['tech']);
    Livewire::test(Resources\Tickets\Pages\ViewTicket::class, ['record' => $t->id])->assertActionVisible('revealLock')->assertDontSee('4242')
        ->callAction('revealLock')->assertNotified(__('admin.actions.lock_is', ['code' => '4242']));
});

it('lets the owner create staff with a role', function () {
    $this->actingAs($this->s['owner']);
    Livewire::test(Resources\Users\Pages\ManageUsers::class)
        ->callAction('create', ['name' => 'فني جديد', 'phone' => '0597000111', 'role' => 'technician', 'password' => 'secret123', 'is_active' => true])
        ->assertHasNoActionErrors();
    expect(\App\Models\User::where('phone', '0597000111')->first()->isTechnician())->toBeTrue();
});

it('lists customers for the front desk', function () {
    $this->actingAs($this->s['reception']);
    Livewire::test(Resources\Customers\Pages\ManageCustomers::class)->assertCanSeeTableRecords(Customer::all());
});
