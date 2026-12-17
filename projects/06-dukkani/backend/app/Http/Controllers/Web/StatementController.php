<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Queries\CustomerStatement;
use Illuminate\Http\Response;

/** Public statement page for one customer, reached only through his secret token link. */
class StatementController extends Controller
{
    public function show(string $token, CustomerStatement $statement): Response
    {
        $customer = strlen($token) >= 32 ? Customer::query()->with('shop')->where('statement_token', $token)->first() : null;
        if (! $customer) {
            return response()->view('public.statement-missing', [], 404);
        }

        return response()->view('public.statement', ['customer' => $customer] + $statement->for($customer, 100))
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Referrer-Policy', 'no-referrer');
    }
}
