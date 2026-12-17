<?php

namespace App\Actions\Sharing;

use App\Models\ShareLink;
use Illuminate\Support\Facades\DB;

/** Flow 6: first_viewed_at is set once; every view increments the counter atomically. */
class RecordShareView
{
    public function handle(ShareLink $link): ShareLink
    {
        DB::transaction(function () use ($link) {
            $now = now();
            ShareLink::query()->whereKey($link->id)->increment('views_count', 1, ['last_viewed_at' => $now]);
            ShareLink::query()->whereKey($link->id)->whereNull('first_viewed_at')->update(['first_viewed_at' => $now]);
        });

        return $link->refresh();
    }
}
