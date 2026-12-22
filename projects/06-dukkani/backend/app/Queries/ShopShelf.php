<?php

namespace App\Queries;

use App\Models\Product;

/** The shelves on the home page: for each category, how many products it holds and how many are about to run out. */
final class ShopShelf
{
    /** What stands on the shelf is only a picture: the first matching word in the category's name picks it. */
    private const array KINDS = [
        'carton' => ['ألبان', 'أجبان', 'حليب', 'dairy', 'milk'],
        'bread' => ['مخبوز', 'خبز', 'bak', 'bread'],
        'can' => ['معلب', 'can', 'tin'],
        'sack' => ['حبوب', 'بقول', 'أرز', 'طحين', 'grain', 'rice', 'flour'],
        'oil' => ['زيوت', 'زيت', 'توابل', 'بهارات', 'oil', 'spice'],
        'drink' => ['مشروب', 'عصير', 'مياه', 'drink', 'water', 'juice'],
        'jug' => ['منظف', 'clean', 'soap'],
        'crisp' => ['سناك', 'حلويات', 'شيبس', 'snack', 'sweet'],
        'fruit' => ['خضار', 'فواكه', 'fruit', 'veg'],
        'box' => ['أطفال', 'baby'],
        'ware' => ['أدوات', 'منزل', 'house', 'tool'],
    ];

    /** @return list<array{id: int, name: string, kind: string, total: int, low: int}> */
    public static function for(int $shopId, int $limit = 11): array
    {
        return Product::query()->where('products.shop_id', $shopId)->where('products.is_active', true)
            ->join('categories', 'categories.id', '=', 'products.category_id')
            ->groupBy('categories.id', 'categories.name', 'categories.sort')
            ->orderBy('categories.sort')->orderBy('categories.id')->limit($limit)->toBase()
            ->selectRaw('categories.id, categories.name, count(*) as total, sum(case when products.stock_milli <= products.low_stock_milli then 1 else 0 end) as low')
            ->get()->map(fn (object $r) => [
                'id' => (int) $r->id, 'name' => (string) $r->name, 'kind' => self::kind((string) $r->name),
                'total' => (int) $r->total, 'low' => (int) $r->low,
            ])->all();
    }

    public static function kind(string $name): string
    {
        foreach (self::KINDS as $kind => $words) {
            foreach ($words as $word) {
                if (mb_stripos($name, $word) !== false) {
                    return $kind;
                }
            }
        }

        return 'box';
    }
}
