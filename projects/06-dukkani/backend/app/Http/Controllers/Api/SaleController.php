<?php

namespace App\Http\Controllers\Api;

use App\Actions\Sales\SyncSalesBatch;
use App\Http\Controllers\Controller;
use App\Http\Resources\SaleResource;
use App\Models\Sale;
use App\Queries\SalesReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SaleController extends Controller
{
    /** POST /api/v1/sales/batch {sales: [...]} — idempotent on each sale's client_uuid. */
    public function batch(Request $request, SyncSalesBatch $sync): JsonResponse
    {
        $this->authorize('create', Sale::class);
        $data = $request->validate(['sales' => ['required', 'array', 'min:1', 'max:200']]);

        return response()->json(['results' => $sync->handle($request->user(), array_values($data['sales']))]);
    }

    /** GET /api/v1/sales?since=&date= — the owner sees the shop's receipts, a cashier only his own. */
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Sale::class);
        $request->validate(['since' => ['nullable', 'date'], 'date' => ['nullable', 'date_format:Y-m-d']]);
        $user = $request->user();
        $q = Sale::query()->forShop($user)->with(['items', 'customer'])
            ->when(! $user->isOwner(), fn ($q) => $q->where('cashier_id', $user->id))
            ->when($request->filled('since'), fn ($q) => $q->where('updated_at', '>', $request->date('since')))
            ->when($request->filled('date'), function ($q) use ($request) {
                [$a, $b] = SalesReport::bounds($request->string('date'), $request->string('date'));
                $q->where('sold_at', '>=', $a)->where('sold_at', '<', $b);
            })
            ->latest('sold_at');

        return SaleResource::collection($q->paginate(min(100, (int) $request->input('per_page', 50))));
    }

    public function show(Request $request, Sale $sale): SaleResource
    {
        $this->authorize('view', $sale);

        return new SaleResource($sale->load(['items', 'customer']));
    }
}
