<?php

use App\Enums\TicketStatus as S;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\IntakeWizard;
use App\Filament\Pages\Reports;
use App\Filament\Pages\TicketsBoard;
use App\Filament\Resources;
use App\Filament\Widgets;
use App\Models\Customer;
use App\Models\Part;
use App\Models\Ticket;
use App\Models\User;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Filament\Infolists\Components\TextEntry;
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
    $page()->callAction('addPart', ['part_id' => Part::first()->id, 'quantity' => 1])->assertHasNoActionErrors();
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
    expect(User::where('phone', '0597000111')->first()->isTechnician())->toBeTrue();
});

it('lists customers for the front desk', function () {
    $this->actingAs($this->s['reception']);
    Livewire::test(Resources\Customers\Pages\ManageCustomers::class)->assertCanSeeTableRecords(Customer::all());
});

// E2E regressions (2026-12-17)
it('pays an invoice in two parts from the ticket page and shows what is already paid', function () {
    $this->actingAs($this->s['reception']);
    $page = fn () => Livewire::test(Resources\Tickets\Pages\ViewTicket::class, ['record' => $this->t->id]);
    $page()->callAction('changeStatus', ['status' => 'diagnosing']);
    $page()->callAction('sendQuote', ['items' => [['description' => 'شاشة', 'qty' => 1, 'unit_price' => 300]]]);
    $page()->callAction('recordDecision', ['decision' => 'approved']);
    foreach (['repairing', 'testing', 'ready'] as $s) {
        $page()->callAction('changeStatus', ['status' => $s]);
    }

    $page()->callAction('invoice', ['labor' => 300, 'discount' => 0, 'amount_paid' => 100, 'payment_method' => 'cash'])->assertHasNoActionErrors();
    $page()->callAction('deliver')->assertNotified();
    expect($this->t->fresh()->status)->toBe(S::Ready);

    $page()->mountAction('invoice')
        ->assertSchemaComponentExists('paid_info', checkComponentUsing: fn ($c) => $c->getState() === Money::format(10000))
        ->assertSchemaComponentExists('parts_info', checkComponentUsing: fn ($c) => $c->getState() === Money::format(0));
    $page()->callAction('invoice', ['labor' => 300, 'discount' => 0, 'amount_paid' => 200, 'payment_method' => 'cash'])->assertHasNoActionErrors();
    $inv = $this->t->fresh()->invoice;
    expect($inv->amount_paid)->toBe(30000)->and($inv->remaining)->toBe(0)->and($inv->isPaid())->toBeTrue();
});

it('suggests a due date that is really default_due_hours ahead (picker shows Gaza time, state is UTC)', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-17 20:55:00', 'UTC'));
    $this->actingAs($this->s['reception']);
    $hours = (int) config('siyanati.default_due_hours');
    expect(Livewire::test(IntakeWizard::class)->get('data.due_at'))
        ->toBe(now()->addHours($hours)->setTimezone('Asia/Gaza')->format('Y-m-d H:i'));   // was 2 hours later before the fix
});

it('hands back a rejected device without claiming a warranty and shows the deposit to refund', function () {
    $t = intake(['technician_id' => $this->s['tech']->id, 'deposit' => 5000]);
    $this->actingAs($this->s['reception']);
    $page = fn () => Livewire::test(Resources\Tickets\Pages\ViewTicket::class, ['record' => $t->id]);
    $page()->callAction('changeStatus', ['status' => 'diagnosing']);
    $page()->callAction('sendQuote', ['items' => [['description' => 'لوحة أم', 'qty' => 1, 'unit_price' => 450]]]);
    $page()->callAction('recordDecision', ['decision' => 'rejected_by_customer']);

    $page()->callAction('invoice', ['labor' => 20, 'discount' => 0])->assertHasNoActionErrors();
    $page()->callAction('deliver')->assertNotified(__('admin.actions.delivered_no_warranty'));
    expect($t->fresh()->status)->toBe(S::Delivered)->and($t->fresh()->warranty)->toBeNull();
});

it('creates a ticket for an unlocked device without asking for a lock code (default "بلا قفل")', function () {
    $this->actingAs($this->s['reception']);
    Livewire::test(IntakeWizard::class)
        ->fillForm([
            'customer_phone' => '0598123124', 'customer_name' => 'زبون بلا قفل',
            'type' => 'phone', 'brand' => 'Samsung', 'model' => 'Galaxy A14', 'problem' => 'لا يشحن',
        ])
        ->call('create')
        ->assertHasNoFormErrors();
    expect(Ticket::query()->latest('id')->first()->lock_type->value)->toBe('none');
});

it('shows validation errors in Arabic', function () {
    app()->setLocale('ar');
    expect(__('validation.required', ['attribute' => 'رمز القفل']))->toBe('حقل رمز القفل مطلوب.');
    $this->actingAs($this->s['reception']);
    Livewire::test(IntakeWizard::class)->fillForm(['lock_type' => 'pin'])->call('create')
        ->assertHasFormErrors(['lock_code' => 'required']);
});

// UI review (2026-12-17): the invoice modal showed empty "parts" and "deposit" boxes (disabled inputs bound to
// modal state). They are now read-only entries whose text comes straight from the ticket.
it('shows the parts total and the deposit in the invoice modal', function () {
    $t = intake(['technician_id' => $this->s['tech']->id, 'deposit' => 5000]);
    $this->actingAs($this->s['reception']);
    $page = fn () => Livewire::test(Resources\Tickets\Pages\ViewTicket::class, ['record' => $t->id]);
    $page()->callAction('changeStatus', ['status' => 'diagnosing']);
    $page()->callAction('changeStatus', ['status' => 'repairing']);
    $page()->callAction('addPart', ['part_id' => Part::first()->id, 'quantity' => 1])->assertHasNoActionErrors();
    $parts = $t->fresh()->partsTotal();
    expect($parts)->toBeGreaterThan(0);

    $page()->mountAction('invoice')
        ->assertSchemaComponentExists('parts_info', checkComponentUsing: fn ($c) => $c instanceof TextEntry && $c->getState() === Money::format($parts))
        ->assertSchemaComponentExists('deposit_info', checkComponentUsing: fn ($c) => $c instanceof TextEntry && $c->getState() === Money::format(5000))
        ->assertSchemaComponentHidden('paid_info');   // hidden until a first payment exists
});

// UI review (2026-12-17): the signature pad sat in a hidden wizard step (0 px wide) and never drew.
it('sizes the signature pad when its wizard step becomes visible', function () {
    $this->actingAs($this->s['reception']);
    $this->get(IntakeWizard::getUrl())->assertOk()
        ->assertSee('data-signature-pad', false)
        ->assertSee('new ResizeObserver(', false)
        ->assertSee('window.devicePixelRatio', false)
        ->assertSee("addEventListener('resize'", false);
});

it('grows the report bars from the inline start (logical sizes, not a physical width)', function () {
    $this->actingAs($this->s['owner']);
    $html = $this->get(Reports::getUrl())->assertOk()->getContent();
    expect($html)->toContain('class="sy-bar"')->toMatch('/inline-size:\d+%/')
        ->not->toMatch('/background:#06B6D4;width:/');
});
