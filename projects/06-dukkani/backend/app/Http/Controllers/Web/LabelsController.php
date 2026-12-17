<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Support\Ean13;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Printable sheet of shelf labels (name, price, EAN-13 barcode) for selected products. */
class LabelsController extends Controller
{
    public function show(Request $request): View
    {
        $data = $request->validate(['ids' => ['required', 'string', 'max:5000'], 'copies' => ['nullable', 'integer', 'min:1', 'max:20']]);
        $ids = array_filter(array_map('intval', explode(',', $data['ids'])));
        $products = Product::query()->forShop($request->user())->whereIn('id', $ids)->orderBy('name')->get();
        $labels = [];
        foreach ($products as $p) {
            for ($i = 0; $i < ($data['copies'] ?? 1); $i++) {
                $labels[] = [
                    'name' => $p->name,
                    'price' => number_format($p->price_minor / 100, 2),
                    'unit' => $p->unit->label(),
                    'svg' => Ean13::isValid($p->barcode) ? Ean13::svg($p->barcode, 2, 46) : null,
                    'code' => $p->barcode,
                ];
            }
        }

        return view('labels', ['labels' => $labels, 'shop' => $request->user()->shop]);
    }
}
