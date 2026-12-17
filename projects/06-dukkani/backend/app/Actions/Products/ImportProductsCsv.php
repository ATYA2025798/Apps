<?php

namespace App\Actions\Products;

use App\Enums\Unit;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Support\Ean13;
use App\Support\Money;
use App\Support\Qty;
use Illuminate\Support\Facades\DB;

/**
 * Import/update products from CSV (UTF-8, header row). Columns:
 *   name, barcode, category, unit (piece|kg|box), price, cost, stock, low_stock, sold_by_weight (0/1)
 * Existing products are matched by barcode (else by exact name) and updated; stock is only set for new products
 * (stock changes on existing products must go through purchases/adjustments so the movement log stays true).
 */
class ImportProductsCsv
{
    public const HEADER = ['name', 'barcode', 'category', 'unit', 'price', 'cost', 'stock', 'low_stock', 'sold_by_weight'];

    /** @return array{created: int, updated: int, errors: list<string>} */
    public function handle(User $owner, string $path): array
    {
        $fh = fopen($path, 'r');
        $header = fgetcsv($fh, escape: '\\');
        if (! $header) {
            return ['created' => 0, 'updated' => 0, 'errors' => [__('dukkani.import.empty')]];
        }
        $header = array_map(fn ($h) => strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $h))), $header);
        $missing = array_diff(['name', 'price'], $header);
        if ($missing) {
            return ['created' => 0, 'updated' => 0, 'errors' => [__('dukkani.import.missing_columns', ['cols' => implode(', ', $missing)])]];
        }

        $created = $updated = 0;
        $errors = [];
        $line = 1;
        DB::transaction(function () use ($fh, $header, $owner, &$created, &$updated, &$errors, &$line) {
            while (($row = fgetcsv($fh, escape: '\\')) !== false) {
                $line++;
                if (count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                    continue;
                }
                $r = array_combine($header, array_pad(array_slice($row, 0, count($header)), count($header), ''));
                $name = trim((string) $r['name']);
                $barcode = trim((string) ($r['barcode'] ?? '')) ?: null;
                $price = trim((string) $r['price']);
                if ($name === '' || ! preg_match('/^\d+(\.\d{1,2})?$/', $price)) {
                    $errors[] = __('dukkani.import.bad_row', ['line' => $line]);

                    continue;
                }
                if ($barcode !== null && strlen($barcode) === 13 && ! Ean13::isValid($barcode)) {
                    $errors[] = __('dukkani.import.bad_barcode', ['line' => $line, 'code' => $barcode]);

                    continue;
                }
                $unit = Unit::tryFrom(trim((string) ($r['unit'] ?? ''))) ?? Unit::Piece;
                $categoryId = null;
                if (($cat = trim((string) ($r['category'] ?? ''))) !== '') {
                    $categoryId = Category::query()->firstOrCreate(['shop_id' => $owner->shop_id, 'name' => $cat])->id;
                }
                $attrs = [
                    'name' => $name,
                    'barcode' => $barcode,
                    'category_id' => $categoryId,
                    'unit' => $unit,
                    'price_minor' => Money::parse($price),
                    'sold_by_weight' => in_array(strtolower(trim((string) ($r['sold_by_weight'] ?? ''))), ['1', 'yes', 'true', 'نعم'], true) || $unit === Unit::Kilo,
                    'low_stock_milli' => Qty::toMilli(trim((string) ($r['low_stock'] ?? '')) ?: '0'),
                ];
                if (($cost = trim((string) ($r['cost'] ?? ''))) !== '' && preg_match('/^\d+(\.\d{1,2})?$/', $cost)) {
                    $attrs['cost_minor'] = Money::parse($cost);
                }
                $q = Product::query()->where('shop_id', $owner->shop_id);
                $product = $barcode ? (clone $q)->where('barcode', $barcode)->first() : (clone $q)->where('name', $name)->first();
                if ($product) {
                    $product->update($attrs);
                    $updated++;
                } else {
                    Product::query()->create($attrs + [
                        'shop_id' => $owner->shop_id,
                        'stock_milli' => Qty::toMilli(trim((string) ($r['stock'] ?? '')) ?: '0'),
                    ]);
                    $created++;
                }
            }
        });
        fclose($fh);

        return ['created' => $created, 'updated' => $updated, 'errors' => $errors];
    }
}
