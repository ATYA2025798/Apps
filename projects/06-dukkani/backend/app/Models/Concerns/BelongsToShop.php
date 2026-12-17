<?php

namespace App\Models\Concerns;

use App\Models\Shop;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Records owned by one shop: users only ever see their own shop's rows. */
trait BelongsToShop
{
    /** New records default to the signed-in user's shop (dashboard forms never ask for it). */
    protected static function bootBelongsToShop(): void
    {
        static::creating(function ($model) {
            if ($model->getAttribute('shop_id') === null && ($id = auth()->user()?->shop_id)) {
                $model->setAttribute('shop_id', $id);
            }
        });
    }

    /** @return BelongsTo<Shop, $this> */
    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function scopeForShop(Builder $query, User|Shop|int|null $shop): Builder
    {
        $id = match (true) {
            $shop instanceof User => $shop->shop_id,
            $shop instanceof Shop => $shop->id,
            default => $shop,
        };

        return $id === null ? $query->whereRaw('1 = 0') : $query->where($this->qualifyColumn('shop_id'), $id);
    }

    public function sameShopAs(User $user): bool
    {
        return $user->shop_id !== null && (int) $this->shop_id === (int) $user->shop_id;
    }
}
