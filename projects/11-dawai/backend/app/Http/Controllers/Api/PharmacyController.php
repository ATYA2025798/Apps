<?php

namespace App\Http\Controllers\Api;

use App\Actions\Dispense\SyncDispensesBatch;
use App\Actions\Stock\ReceiveBatch;
use App\Http\Controllers\Controller;
use App\Http\Resources\BatchResource;
use App\Http\Resources\DispenseResource;
use App\Http\Resources\MedicineResource;
use App\Models\Batch;
use App\Models\Dispense;
use App\Models\Medicine;
use App\Models\StockConflict;
use App\Queries\ExpiryReport;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Pharmacy staff endpoints — everything is scoped to the signed-in user's own pharmacy. */
class PharmacyController extends Controller
{
    /**
     * GET /pharmacy/catalog?updated_since= — the shared catalog + this pharmacy's batches for the offline POS.
     * Incremental: pass back `next_since`; keep pulling while `has_more` is true. Upserts on the client are idempotent.
     */
    public function catalog(Request $request): JsonResponse
    {
        $data = $request->validate(['updated_since' => ['nullable', 'date'], 'limit' => ['nullable', 'integer', 'min:50', 'max:2000']]);
        $since = isset($data['updated_since']) ? CarbonImmutable::parse($data['updated_since']) : null;
        $limit = $data['limit'] ?? 1000;
        $serverTime = now();

        $medicines = Medicine::withTrashed()->with('activeIngredient')
            ->when($since, fn ($q) => $q->where('updated_at', '>=', $since))
            ->orderBy('updated_at')->orderBy('id')->limit($limit + 1)->get();
        $batches = Batch::withTrashed()->forPharmacy($request->user())
            ->when($since, fn ($q) => $q->where('updated_at', '>=', $since))
            ->orderBy('updated_at')->orderBy('id')->limit($limit + 1)->get();

        $more = $medicines->count() > $limit || $batches->count() > $limit;
        $medicines = $medicines->take($limit);
        $batches = $batches->take($limit);
        $next = $more
            ? collect([$medicines->last()?->updated_at, $batches->last()?->updated_at])->filter()->min()
            : $serverTime;

        return response()->json([
            'medicines' => MedicineResource::collection($medicines),
            'batches' => BatchResource::collection($batches),
            'has_more' => $more,
            'next_since' => $next?->toIso8601String(),
            'server_time' => $serverTime->toIso8601String(),
        ]);
    }

    /** POST /pharmacy/dispenses/batch {dispenses: [...]} — idempotent by client_uuid, per-item results. */
    public function syncDispenses(Request $request, SyncDispensesBatch $sync): JsonResponse
    {
        $data = $request->validate(['dispenses' => ['required', 'array', 'min:1', 'max:'.config('dawai.sync_batch_max')]]);

        return response()->json(['results' => $sync->handle($request->user(), $data['dispenses'])]);
    }

    /** GET /pharmacy/dispenses?updated_since=&conflict=1 */
    public function dispenses(Request $request): AnonymousResourceCollection
    {
        $data = $request->validate(['updated_since' => ['nullable', 'date'], 'conflict' => ['nullable', 'boolean']]);

        return DispenseResource::collection(
            Dispense::query()->forPharmacy($request->user())->with(['items.medicine', 'items.batch', 'conflicts', 'pharmacist'])
                ->when($data['updated_since'] ?? null, fn ($q, $s) => $q->where('updated_at', '>=', CarbonImmutable::parse($s)))
                ->when($request->boolean('conflict'), fn ($q) => $q->where('has_conflict', true))
                ->latest('dispensed_at')->paginate(30)
        );
    }

    /** GET /pharmacy/dispenses/{id} */
    public function dispense(Request $request, Dispense $dispense): DispenseResource
    {
        $this->authorize('view', $dispense);

        return new DispenseResource($dispense->load(['items.medicine', 'items.batch', 'conflicts', 'pharmacist']));
    }

    /** POST /pharmacy/receipts — receive goods (a batch). Idempotent by client_uuid. */
    public function receive(Request $request, ReceiveBatch $receive): JsonResponse
    {
        $this->authorize('create', Batch::class);
        $data = $request->validate([
            'medicine_id' => ['required', 'integer', 'exists:medicines,id'],
            'batch_no' => ['required', 'string', 'max:40'],
            'expiry_date' => ['required', 'date_format:Y-m-d'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'purchase_price_minor' => ['required', 'integer', 'min:0', 'max:100000000'],
            'sale_price_minor' => ['required', 'integer', 'min:0', 'max:100000000'],
            'supplier' => ['nullable', 'string', 'max:120'],
            'client_uuid' => ['nullable', 'uuid'],
        ]);
        ['batch' => $batch, 'duplicate' => $dup] = $receive->handle($request->user(), $data);

        return (new BatchResource($batch->load('medicine')))->additional(['duplicate' => $dup])
            ->response()->setStatusCode($dup ? 200 : 201);
    }

    /** GET /pharmacy/batches?medicine_id= — own batches (FEFO order). */
    public function batches(Request $request): AnonymousResourceCollection
    {
        $data = $request->validate(['medicine_id' => ['nullable', 'integer'], 'in_stock' => ['nullable', 'boolean']]);

        return BatchResource::collection(
            Batch::query()->forPharmacy($request->user())->with('medicine')
                ->when($data['medicine_id'] ?? null, fn ($q, $m) => $q->where('medicine_id', $m))
                ->when($request->boolean('in_stock'), fn ($q) => $q->where('quantity', '>', 0))
                ->orderBy('expiry_date')->orderBy('id')->paginate(100)
        );
    }

    /** GET /pharmacy/expiry-alerts?days=90 — own batches with stock expiring within N days (+ value at risk). */
    public function expiryAlerts(Request $request, ExpiryReport $report): JsonResponse
    {
        $days = (int) ($request->validate(['days' => ['nullable', 'integer', 'min:1', 'max:365']])['days'] ?? 90);
        $user = $request->user();
        $rows = $report->rows($user, $days);

        return response()->json([
            'summary' => $report->summary($user, $days),
            'data' => BatchResource::collection($rows),
        ]);
    }

    /** GET /pharmacy/conflicts — open stock conflicts from offline sync. */
    public function conflicts(Request $request): JsonResponse
    {
        $rows = StockConflict::query()->forPharmacy($request->user())->open()->with(['medicine', 'batch', 'dispense'])->latest('id')->limit(100)->get();

        return response()->json(['data' => $rows->map(fn (StockConflict $c) => [
            'id' => $c->id, 'kind' => $c->kind->value, 'kind_label' => $c->kind->label(),
            'medicine' => $c->medicine?->displayName(), 'batch_no' => $c->batch?->batch_no,
            'dispense_number' => $c->dispense?->number, 'requested_qty' => $c->requested_qty,
            'fulfilled_qty' => $c->fulfilled_qty, 'note' => $c->note, 'created_at' => $c->created_at?->toIso8601String(),
        ])->values()]);
    }
}
