<?php

namespace App\Http\Controllers\Api;

use App\Actions\Customers\SaveCustomer;
use App\Actions\Ledger\RecordPayment;
use App\Http\Controllers\Controller;
use App\Http\Resources\CustomerResource;
use App\Http\Resources\LedgerEntryResource;
use App\Models\Customer;
use App\Queries\CustomerStatement;
use App\Support\Phone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    /** GET /api/v1/customers?since=&search=&in_debt=1 — paginated, with derived balance. */
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Customer::class);
        $request->validate(['since' => ['nullable', 'date'], 'search' => ['nullable', 'string', 'max:100']]);
        $user = $request->user();
        $since = $request->filled('since') ? $request->date('since') : null;
        $serverTime = now()->subSeconds(5); // overlap window: see SyncController

        $q = Customer::withTrashed()->forShop($user)->select('customers.*')->withBalance()->with('shop')
            ->when(! $since, fn ($q) => $q->whereNull('deleted_at'))
            // a customer "changed" when his record or his ledger changed
            ->when($since, fn ($q) => $q->where(fn ($w) => $w->where('customers.updated_at', '>', $since)
                ->orWhere('customers.deleted_at', '>', $since)
                ->orWhereExists(fn ($e) => $e->selectRaw('1')->from('ledger_entries')
                    ->whereColumn('ledger_entries.customer_id', 'customers.id')->where('ledger_entries.created_at', '>', $since))))
            ->when($request->filled('search'), fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', '%'.$request->string('search').'%')
                ->orWhere('phone', 'like', '%'.$request->string('search').'%')))
            ->when($request->boolean('in_debt'), fn ($q) => $q->inDebt())
            ->orderBy('name');

        return CustomerResource::collection($q->paginate(min(200, (int) $request->input('per_page', 100))))
            ->additional(['server_time' => $serverTime->toIso8601String()]);
    }

    /** POST /api/v1/customers — idempotent on client_uuid (the app may create a customer offline). */
    public function store(Request $request, SaveCustomer $save): JsonResponse
    {
        $this->authorize('create', Customer::class);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', function ($attr, $value, $fail) {
                if ($value && ! Phone::isLocal($value) && ! Phone::isInternational($value)) {
                    $fail(__('validation.regex', ['attribute' => $attr]));
                }
            }],
            'credit_limit_minor' => ['nullable', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
            'client_uuid' => ['nullable', 'uuid'],
        ]);
        ['customer' => $c, 'duplicate' => $dup] = $save->handle($request->user(), $data);

        return (new CustomerResource($c->load('shop')))->response()->setStatusCode($dup ? 200 : 201);
    }

    public function show(Request $request, Customer $customer): CustomerResource
    {
        $this->authorize('view', $customer);

        return new CustomerResource($customer->load('shop'));
    }

    /** GET /api/v1/customers/{id}/statement — ledger lines with running balance (newest first). */
    public function statement(Request $request, Customer $customer, CustomerStatement $statement): JsonResponse
    {
        $this->authorize('view', $customer);

        return response()->json(['customer' => new CustomerResource($customer->load('shop'))] + $statement->for($customer, 200));
    }

    /** POST /api/v1/customers/{id}/payments {amount_minor, currency?, exchange_rate?, client_uuid?, note?} */
    public function payment(Request $request, Customer $customer, RecordPayment $record): JsonResponse
    {
        $this->authorize('recordPayment', $customer);
        $data = $request->validate([
            'amount_minor' => ['required', 'integer', 'min:1', 'max:100000000'],
            'currency' => ['nullable', Rule::in(['ILS', 'USD'])],
            'exchange_rate' => ['nullable', 'regex:/^\d+(\.\d{1,6})?$/'],
            'client_uuid' => ['nullable', 'uuid'],
            'note' => ['nullable', 'string', 'max:255'],
            // a phone clock running ahead must not lose the payment: RecordPayment stores it as "now"
            'occurred_at' => ['nullable', 'date'],
        ]);
        ['entry' => $entry, 'duplicate' => $dup] = $record->handle($customer, $request->user(), $data);

        return response()->json([
            'entry' => new LedgerEntryResource($entry),
            'balance_minor' => $customer->balanceMinor(),
            'duplicate' => $dup,
        ], $dup ? 200 : 201);
    }
}
