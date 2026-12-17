<?php

namespace App\Http\Controllers\Api;

use App\Actions\Stock\AdjustStock;
use App\Enums\StockReason;
use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StockController extends Controller
{
    /** POST /api/v1/products/{id}/stock-adjustments {reason: adjust|damage, qty, note?} (owner only) */
    public function adjust(Request $request, Product $product, AdjustStock $adjust): JsonResponse
    {
        $this->authorize('adjustStock', $product);
        $data = $request->validate([
            'reason' => ['required', Rule::in([StockReason::Adjust->value, StockReason::Damage->value])],
            'qty' => ['required', 'regex:/^-?\d+(\.\d{1,3})?$/'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);
        $adjust->handle($product, $request->user(), StockReason::from($data['reason']), $data['qty'], $data['note'] ?? null);

        return response()->json(['product' => new ProductResource($product->refresh())], 201);
    }
}
