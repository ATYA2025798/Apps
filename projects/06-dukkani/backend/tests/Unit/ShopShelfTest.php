<?php

use App\Models\Category;
use App\Models\Product;
use App\Queries\ShopShelf;

it('counts products per category for one shop and marks the ones running out', function () {
    $s = store();
    store();
    $c = Category::create(['shop_id' => $s['shop']->id, 'name' => 'ألبان وأجبان', 'sort' => 1]);
    Product::query()->where('shop_id', $s['shop']->id)->update(['category_id' => $c->id]);
    $low = Product::query()->where('shop_id', $s['shop']->id)->lowStock()->count();

    $bays = ShopShelf::for($s['shop']->id);

    expect($bays)->toHaveCount(1)->and($bays[0])->toMatchArray(['id' => $c->id, 'kind' => 'carton', 'low' => $low,
        'total' => Product::query()->where('shop_id', $s['shop']->id)->where('is_active', true)->count()]);
});

it('gives an unknown category plain boxes', function () {
    expect(ShopShelf::kind('قرطاسية'))->toBe('box')->and(ShopShelf::kind('Dairy'))->toBe('carton');
});
