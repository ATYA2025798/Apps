<?php

namespace App\Http\Controllers\Api;

use App\Actions\Collection\CloseSession;
use App\Actions\Ledger\RecordPayment;
use App\Actions\Readings\RecordReading;
use App\Actions\Service\CompleteServiceOrder;
use App\Enums\Currency;
use App\Enums\PaymentMethod;
use App\Enums\ReadingSource;
use App\Enums\ServiceOrderStatus;
use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Resources\CollectionSessionResource;
use App\Http\Resources\ReadingResource;
use App\Http\Resources\RouteSubscriberResource;
use App\Http\Resources\ServiceOrderResource;
use App\Models\CollectionSession;
use App\Models\Line;
use App\Models\MeterReading;
use App\Models\Payment;
use App\Models\ServiceOrder;
use App\Models\Subscriber;
use App\Models\User;
use App\Support\LocalTime;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** The collector app: route, readings, payments, service orders, daily close. Scoped to the collector's lines. */
class CollectorController extends Controller
{
    /** GET collector/route?updated_since=&per_page= — subscribers on my lines in walking order, with last reading + balance. */
    public function route(Request $request): AnonymousResourceCollection
    {
        $data = $request->validate([
            'updated_since' => ['nullable', 'date'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:500'],
        ]);
        $since = isset($data['updated_since']) ? Carbon::parse($data['updated_since']) : null;

        $q = Subscriber::query()->visibleTo($request->user())
            ->select('subscribers.*')
            ->withBalance()
            ->withCount(['bills as open_bills_count' => fn ($b) => $b->open()])
            ->addSelect(['pending_order_type' => ServiceOrder::query()->select('type')
                ->whereColumn('service_orders.subscriber_id', 'subscribers.id')
                ->where('status', ServiceOrderStatus::Pending->value)->latest('id')->limit(1)])
            ->with(['line', 'activeMeter', 'latestReading'])
            ->join('lines', 'lines.id', '=', 'subscribers.line_id')
            ->orderBy('lines.route_order')->orderBy('subscribers.line_id')->orderBy('subscribers.route_order')->orderBy('subscribers.id');

        if ($since) {
            $q->where(fn ($w) => $w->where('subscribers.updated_at', '>=', $since)
                ->orWhereHas('ledgerEntries', fn ($l) => $l->where('created_at', '>=', $since))
                ->orWhereHas('readings', fn ($r) => $r->where('created_at', '>=', $since))
                ->orWhereHas('serviceOrders', fn ($o) => $o->where('updated_at', '>=', $since)));
        }

        return RouteSubscriberResource::collection($q->paginate($data['per_page'] ?? 200))
            ->additional(['meta' => ['server_time' => now()->toIso8601String()]]);
    }

    /** POST collector/readings/batch — idempotent by client_uuid, per-item results with the flag. */
    public function readings(Request $request, RecordReading $action): JsonResponse
    {
        $request->validate(['items' => ['required', 'array', 'min:1', 'max:200']]);
        $user = $request->user();
        $results = [];

        foreach ($request->input('items') as $item) {
            $uuid = is_array($item) ? ($item['client_uuid'] ?? null) : null;
            try {
                $v = Validator::make(is_array($item) ? $item : [], [
                    'client_uuid' => ['required', 'uuid'],
                    'subscriber_id' => ['required', 'integer'],
                    'value' => ['required', 'integer', 'min:0'],
                    'read_at' => ['required', 'date'],
                    'photo_taken' => ['accepted'],
                    'lat' => ['nullable', 'numeric', 'between:-90,90'],
                    'lng' => ['nullable', 'numeric', 'between:-180,180'],
                    'notes' => ['nullable', 'string', 'max:255'],
                ], ['photo_taken.accepted' => __('muwalledi.errors.photo_required')])->validate();

                $subscriber = $this->subscriberOnMyLines($user, (int) $v['subscriber_id']);
                $reading = $action->handle($subscriber, (int) $v['value'], $this->phoneTime($v['read_at']), $user, ReadingSource::App,
                    $v['client_uuid'], $v['lat'] ?? null, $v['lng'] ?? null, notes: $v['notes'] ?? null);

                $results[] = ['client_uuid' => $uuid, 'status' => $reading->wasRecentlyCreated ? 'created' : 'duplicate', 'id' => $reading->id,
                    'flag' => $reading->flag->value, 'consumption' => $reading->consumption, 'needs_photo' => $reading->needsPhoto(), 'error' => null];
            } catch (ValidationException $e) {
                $results[] = ['client_uuid' => $uuid, 'status' => 'error', 'id' => null, 'error' => collect($e->errors())->flatten()->first()];
            } catch (BusinessRuleException $e) {
                $results[] = ['client_uuid' => $uuid, 'status' => 'error', 'id' => null, 'error' => $e->getMessage()];
            }
        }

        return response()->json(['results' => $results]);
    }

    /** POST collector/readings/{uuid}/photo (multipart: photo) — attaches the meter photo of a synced reading. */
    public function photo(Request $request, string $uuid): ReadingResource
    {
        $request->validate(['photo' => ['required', 'image', 'max:8192']]);
        $reading = MeterReading::query()->where('client_uuid', $uuid)->firstOrFail();
        abort_unless($this->onMyLines($request->user(), $reading->subscriber_id), 403, __('muwalledi.errors.not_your_line'));

        $old = $reading->photo_path;
        $path = $request->file('photo')->storeAs('meter-photos/'.$reading->read_at->format('Y/m'), $uuid.'.'.$request->file('photo')->extension(), 'public');
        $reading->update(['photo_path' => $path]);
        if ($old && $old !== $path) {
            Storage::disk('public')->delete($old);
        }

        return new ReadingResource($reading);
    }

    /** POST collector/payments/batch — idempotent; applied to the oldest bill; returns receipt numbers + new balance. */
    public function payments(Request $request, RecordPayment $action): JsonResponse
    {
        $request->validate(['items' => ['required', 'array', 'min:1', 'max:200']]);
        $user = $request->user();
        $results = [];

        foreach ($request->input('items') as $item) {
            $uuid = is_array($item) ? ($item['client_uuid'] ?? null) : null;
            try {
                $v = Validator::make(is_array($item) ? $item : [], [
                    'client_uuid' => ['required', 'uuid'],
                    'subscriber_id' => ['required', 'integer'],
                    'amount_minor' => ['required', 'integer', 'min:1', 'max:100000000'],
                    'currency' => ['nullable', Rule::enum(Currency::class)],
                    'method' => ['required', Rule::enum(PaymentMethod::class)],
                    'reference' => ['nullable', 'string', 'max:100'],
                    'paid_at' => ['required', 'date'],
                    'notes' => ['nullable', 'string', 'max:255'],
                ])->validate();

                $subscriber = $this->subscriberOnMyLines($user, (int) $v['subscriber_id']);
                $payment = $action->handle($subscriber, (int) $v['amount_minor'], PaymentMethod::from($v['method']), $user,
                    isset($v['currency']) ? Currency::from($v['currency']) : null, $this->phoneTime($v['paid_at']), $v['client_uuid'],
                    $v['reference'] ?? null, $v['notes'] ?? null);

                $results[] = ['client_uuid' => $uuid, 'status' => $payment->wasRecentlyCreated ? 'created' : 'duplicate', 'id' => $payment->id,
                    'receipt_no' => $payment->receipt_no, 'amount_minor' => $payment->amount_minor, 'balance_minor' => $subscriber->balance(),
                    'receipt_url' => url("/api/v1/payments/{$payment->id}/receipt.pdf"), 'error' => null];
            } catch (ValidationException $e) {
                $results[] = ['client_uuid' => $uuid, 'status' => 'error', 'id' => null, 'error' => collect($e->errors())->flatten()->first()];
            } catch (BusinessRuleException $e) {
                $results[] = ['client_uuid' => $uuid, 'status' => 'error', 'id' => null, 'error' => $e->getMessage()];
            }
        }

        return response()->json(['results' => $results]);
    }

    /** GET collector/service-orders?status=pending|done|all&updated_since= */
    public function serviceOrders(Request $request): AnonymousResourceCollection
    {
        $data = $request->validate([
            'status' => ['nullable', Rule::in(['pending', 'done', 'cancelled', 'all'])],
            'updated_since' => ['nullable', 'date'],
        ]);
        $user = $request->user();
        $status = $data['status'] ?? 'pending';

        $q = ServiceOrder::query()->with('subscriber.line')
            ->whereIn('subscriber_id', Subscriber::query()->visibleTo($user)->select('subscribers.id'))
            ->when($status !== 'all', fn ($w) => $w->where('status', $status))
            ->when(isset($data['updated_since']), fn ($w) => $w->where('updated_at', '>=', Carbon::parse($data['updated_since'])))
            ->latest('id');

        return ServiceOrderResource::collection($q->paginate(100));
    }

    /** POST collector/service-orders/{order}/done {done_at?, notes?} — idempotent. */
    public function completeOrder(Request $request, ServiceOrder $order, CompleteServiceOrder $action): ServiceOrderResource
    {
        $data = $request->validate([
            'done_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);
        abort_unless($this->onMyLines($request->user(), $order->subscriber_id), 403, __('muwalledi.errors.not_your_line'));

        $order = $action->handle($order, $request->user(), isset($data['done_at']) ? $this->phoneTime($data['done_at']) : null, $data['notes'] ?? null);

        return new ServiceOrderResource($order->load('subscriber.line'));
    }

    /** GET collector/session?day=Y-m-d — preview of the day's cash before closing. */
    public function session(Request $request, CloseSession $action): JsonResponse
    {
        $data = $request->validate(['day' => ['nullable', 'date_format:Y-m-d']]);
        $day = $data['day'] ?? LocalTime::today()->toDateString();
        $totals = $action->cashTotals($request->user(), $day);
        $session = CollectionSession::query()->where('collector_id', $request->user()->id)->whereDate('day', $day)->first();

        return response()->json(['data' => [
            'day' => $day,
            'payments_count' => $totals['count'],
            'collected_cash_minor' => $totals['sum'],
            // Cancelled by the owner: the phone still lists them and must stop counting them.
            'reversed_receipts' => Payment::query()->where('collector_id', $request->user()->id)->whereNotNull('reversed_at')
                ->whereBetween('paid_at', LocalTime::dayBounds($day))->pluck('receipt_no'),
            'session' => $session ? new CollectionSessionResource($session) : null,
        ]]);
    }

    /** POST collector/sessions/close {day, handed_over_minor, client_uuid?, notes?} */
    public function closeSession(Request $request, CloseSession $action): CollectionSessionResource
    {
        $data = $request->validate([
            'day' => ['required', 'date_format:Y-m-d'],
            'handed_over_minor' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'client_uuid' => ['nullable', 'uuid'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        return new CollectionSessionResource($action->handle($request->user(), $data['day'], (int) $data['handed_over_minor'], $data['client_uuid'] ?? null, $data['notes'] ?? null));
    }

    /** A phone clock running ahead must not lose the cash or the reading: a future time is stored as "now". */
    private function phoneTime(string $value): Carbon
    {
        $at = Carbon::parse($value);

        return $at->isFuture() ? now() : $at;
    }

    private function onMyLines(User $user, int $subscriberId): bool
    {
        return Subscriber::query()->whereKey($subscriberId)->whereIn('line_id', Line::query()->forCollector($user)->select('id'))->exists();
    }

    /** Collectors only reach subscribers on lines assigned to them (404 otherwise, no existence leak). */
    private function subscriberOnMyLines(User $user, int $subscriberId): Subscriber
    {
        $subscriber = Subscriber::query()->whereKey($subscriberId)
            ->whereIn('line_id', Line::query()->forCollector($user)->select('id'))->first();
        if (! $subscriber) {
            throw new BusinessRuleException(__('muwalledi.errors.not_your_line'), 'subscriber_id');
        }

        return $subscriber;
    }
}
