<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Queries\SalesReport;
use App\Support\Qty;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ReportController extends Controller
{
    /** GET /api/v1/reports/daily?date=Y-m-d (owner only) — sales, profit, payment split, debts, top products, low stock. */
    public function daily(Request $request, SalesReport $report): JsonResponse
    {
        abort_unless(Gate::allows('view-reports'), 403, __('dukkani.errors.reports_owner_only'));
        $data = $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);
        $date = $data['date'] ?? now('Asia/Gaza')->toDateString();
        $shopId = $request->user()->shop_id;

        return response()->json([
            'summary' => $report->summary($shopId, $date, $date),
            'top_products' => $report->topProducts($shopId, $date, $date, 10),
            'by_hour' => $report->byHour($shopId, $date, $date),
            'outstanding_debt_minor' => $report->outstandingDebtMinor($shopId),
            'low_stock' => Product::query()->forShop($shopId)->lowStock()->orderBy('stock_milli')->limit(20)->get()
                ->map(fn (Product $p) => ['id' => $p->id, 'name' => $p->name, 'stock' => Qty::fromMilli($p->stock_milli), 'low_stock' => Qty::fromMilli($p->low_stock_milli)]),
        ]);
    }
}
