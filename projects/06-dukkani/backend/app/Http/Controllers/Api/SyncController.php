<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Category;
use App\Models\ExchangeRate;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * GET /api/v1/sync/catalog?since=ISO — everything the till needs offline: categories, products
 * (changed since `since`, soft-deleted ones included with deleted=true so the app can drop them), today's USD rate.
 * Without `since` it is a full download.
 */
class SyncController extends Controller
{
    public function catalog(Request $request): JsonResponse
    {
        $request->validate(['since' => ['nullable', 'date']]);
        $user = $request->user();
        $since = $request->filled('since') ? Carbon::parse($request->string('since'))->utc() : null;
        // cursor a few seconds in the past: rows written during this request are sent again next time (upserts are harmless)
        $serverTime = now()->subSeconds(5);

        $products = Product::withTrashed()->forShop($user)
            ->when($since, fn ($q) => $q->where(fn ($w) => $w->where('updated_at', '>', $since)->orWhere('deleted_at', '>', $since)))
            ->orderBy('id')->get();
        $categories = Category::withTrashed()->forShop($user)
            ->when($since, fn ($q) => $q->where(fn ($w) => $w->where('updated_at', '>', $since)->orWhere('deleted_at', '>', $since)))
            ->orderBy('sort')->get();

        return response()->json([
            'server_time' => $serverTime->toIso8601String(),
            'full' => $since === null,
            'categories' => $categories->map(fn (Category $c) => [
                'id' => $c->id, 'name' => $c->name, 'sort' => $c->sort, 'deleted' => $c->deleted_at !== null,
            ]),
            'products' => ProductResource::collection($products),
            'exchange_rate' => [
                'currency' => 'USD',
                'rate' => ExchangeRate::rateOn($user->shop_id, now('Asia/Gaza')->toDateString()),
            ],
        ]);
    }
}
