<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AgentDeliveryResource;
use App\Http\Resources\AgentOrphanResource;
use App\Http\Resources\DuePaymentResource;
use App\Http\Resources\SessionResource;
use App\Models\Delivery;
use App\Models\DeliverySession;
use App\Models\Orphan;
use App\Queries\DueDeliveriesQuery;
use App\Support\Period;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * GET /sync/changes?since=ISO8601 — pull step of the mobile outbox sync (the app pushes its outbox first, then pulls).
 * Returns everything changed for the agent since `since`, plus the full current list of due payments
 * (small, and lets the app drop items delivered from another device). `server_time` is the next `since`.
 */
class SyncController extends Controller
{
    public function changes(Request $request, DueDeliveriesQuery $due): JsonResponse
    {
        $data = $request->validate(['since' => ['nullable', 'date']]);
        $since = $data['since'] ?? null;
        $agent = $request->user();
        $serverTime = now();

        $orphans = Orphan::query()->with('guardian')->assignedTo($agent)
            ->when($since, fn ($q) => $q->where('updated_at', '>', $since))->get();
        $sessions = DeliverySession::query()->where('agent_id', $agent->id)
            ->when($since, fn ($q) => $q->where('updated_at', '>', $since))->get();
        $deliveries = Delivery::query()->with(['session', 'video', 'sponsorship'])
            ->whereHas('session', fn ($q) => $q->where('agent_id', $agent->id))
            ->when($since, fn ($q) => $q->where('updated_at', '>', $since))->get();

        $month = Period::currentMonth();
        $previous = Period::startOfMonth($month)->subMonth()->format('Y-m');
        $duePayments = $due->build($previous, $agent)->get()->concat($due->build($month, $agent)->get());

        return response()->json([
            'server_time' => $serverTime->toIso8601String(),
            'orphans' => AgentOrphanResource::collection($orphans),
            'sessions' => SessionResource::collection($sessions),
            'deliveries' => AgentDeliveryResource::collection($deliveries),
            'due_payments' => DuePaymentResource::collection($duePayments),
        ]);
    }
}
