<?php

namespace App\Http\Controllers\Api\Sponsor;

use App\Models\Sponsor;
use Illuminate\Http\Request;

trait Concerns
{
    protected function sponsor(Request $request): Sponsor
    {
        $sponsor = $request->user()->sponsor;
        abort_unless($sponsor !== null, 403);

        return $sponsor;
    }
}
