<?php

namespace App\Http\Controllers\Api;

use App\Actions\Cash\CloseCashSession;
use App\Actions\Cash\CurrentSession;
use App\Actions\Cash\OpenCashSession;
use App\Http\Controllers\Controller;
use App\Http\Resources\CashSessionResource;
use App\Models\CashSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CashSessionController extends Controller
{
    public function current(Request $request, CurrentSession $current): JsonResponse
    {
        $s = $current->for($request->user());

        return response()->json(['session' => $s ? new CashSessionResource($s) : null]);
    }

    public function open(Request $request, OpenCashSession $open): JsonResponse
    {
        $this->authorize('create', CashSession::class);
        $data = $request->validate([
            'opening_minor' => ['required', 'integer', 'min:0'],
            'client_uuid' => ['nullable', 'uuid'],
        ]);

        return response()->json(['session' => new CashSessionResource($open->handle($request->user(), $data['opening_minor'], $data['client_uuid'] ?? null))], 201);
    }

    public function close(Request $request, CloseCashSession $close): JsonResponse
    {
        $this->authorize('create', CashSession::class);
        $data = $request->validate([
            'counted_minor' => ['required', 'integer', 'min:0'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        return response()->json(['session' => new CashSessionResource($close->handle($request->user(), $data['counted_minor'], $data['note'] ?? null))]);
    }
}
