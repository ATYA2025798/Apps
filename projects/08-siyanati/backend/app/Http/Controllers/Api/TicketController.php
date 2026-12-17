<?php

namespace App\Http\Controllers\Api;

use App\Actions\Tickets\AddPart;
use App\Actions\Tickets\AddPhoto;
use App\Actions\Tickets\ChangeStatus;
use App\Actions\Tickets\RevealLockCode;
use App\Actions\Tickets\SendQuote;
use App\Enums\PhotoStage;
use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\AddPartRequest;
use App\Http\Requests\AddPhotoRequest;
use App\Http\Requests\ChangeStatusRequest;
use App\Http\Requests\SendQuoteRequest;
use App\Http\Resources\TicketResource;
use App\Models\Ticket;
use App\Models\TicketPart;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

class TicketController extends Controller
{
    private const DETAIL = ['device', 'customer', 'technician', 'photos', 'parts.part', 'latestQuote', 'events.user', 'invoice'];

    /**
     * The signed-in technician's tickets, highest priority first.
     * `scope=open` (default) or `all`; `status` filter; `updated_since` (ISO 8601) for incremental refresh.
     */
    public function mine(Request $request): AnonymousResourceCollection
    {
        $data = $request->validate([
            'scope' => ['sometimes', 'in:open,all'],
            'status' => ['sometimes', 'string'],
            'updated_since' => ['sometimes', 'date'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
        $q = Ticket::query()->where('technician_id', $request->user()->id)->with(['device', 'customer', 'technician'])->byPriority();
        if (($data['scope'] ?? 'open') === 'open') {
            $q->open();
        }
        if (! empty($data['status']) && TicketStatus::tryFrom($data['status'])) {
            $q->where('status', $data['status']);
        }
        if (! empty($data['updated_since'])) {
            $q->where('updated_at', '>', Carbon::parse($data['updated_since']));
        }

        return TicketResource::collection($q->paginate($data['per_page'] ?? 50));
    }

    public function show(Request $request, Ticket $ticket): TicketResource
    {
        Gate::authorize('view', $ticket);

        return (new TicketResource($ticket->load(self::DETAIL)))->detailed();
    }

    /** Open a ticket from its receipt QR (the QR holds the tracking URL; the app sends the token). */
    public function byToken(Request $request, string $token): TicketResource
    {
        $ticket = Ticket::query()->where('tracking_token', $token)->firstOrFail();
        Gate::authorize('view', $ticket);

        return (new TicketResource($ticket->load(self::DETAIL)))->detailed();
    }

    /** Move the ticket (state machine). Returns the ticket and, for waiting_approval/ready, a wa.me link. */
    public function status(ChangeStatusRequest $request, Ticket $ticket, ChangeStatus $action): JsonResponse
    {
        Gate::authorize('work', $ticket);
        $r = $action->handle($ticket, TicketStatus::from($request->validated('status')), $request->user(),
            $request->validated('note'), (bool) $request->validated('is_public', true));

        return response()->json([
            'data' => (new TicketResource($r['ticket']->load(self::DETAIL)))->detailed()->resolve($request),
            'whatsapp_url' => $r['whatsapp'],
        ]);
    }

    /** Send a price quote to the customer (diagnosing → waiting_approval). */
    public function quote(SendQuoteRequest $request, Ticket $ticket, SendQuote $action): JsonResponse
    {
        Gate::authorize('work', $ticket);
        $r = $action->handle($ticket, $request->validated('items'), $request->user(), $request->validated('note'));

        return response()->json([
            'data' => (new TicketResource($r['ticket']->load(self::DETAIL)))->detailed()->resolve($request),
            'whatsapp_url' => $r['whatsapp'],
        ], 201);
    }

    /** Before/after photo (multipart). Idempotent with client_uuid: a repeat returns 200 with the same photo. */
    public function photo(AddPhotoRequest $request, Ticket $ticket, AddPhoto $action): JsonResponse
    {
        Gate::authorize('work', $ticket);
        $r = $action->handle($ticket, $request->file('photo'), PhotoStage::from($request->validated('stage')), $request->user(),
            $request->validated('client_uuid'), $request->validated('caption'));

        return response()->json(['data' => [
            'id' => $r['photo']->id, 'stage' => $r['photo']->stage->value, 'url' => $r['photo']->url(), 'client_uuid' => $r['photo']->client_uuid,
        ]], $r['created'] ? 201 : 200);
    }

    /** Use a spare part (stock decremented). Idempotent with client_uuid. */
    public function addPart(AddPartRequest $request, Ticket $ticket, AddPart $action): JsonResponse
    {
        Gate::authorize('work', $ticket);
        $r = $action->handle($ticket, (int) $request->validated('part_id'), (int) $request->validated('quantity', 1), $request->user(), $request->validated('client_uuid'));
        $line = $r['line']->load('part');

        return response()->json(['data' => [
            'id' => $line->id, 'part' => ['id' => $line->part_id, 'name' => $line->part?->name], 'quantity' => $line->quantity,
            'unit_price' => $line->unit_price, 'total' => $line->lineTotal(), 'client_uuid' => $line->client_uuid,
        ]], $r['created'] ? 201 : 200);
    }

    public function removePart(Request $request, Ticket $ticket, TicketPart $line, AddPart $action): JsonResponse
    {
        Gate::authorize('work', $ticket);
        abort_unless($line->ticket_id === $ticket->id, 404);
        $action->remove($line);

        return response()->json(['message' => 'ok']);
    }

    /** Assigned technician only; every call is written to the activity log. The code is never cached by the app. */
    public function revealLock(Request $request, Ticket $ticket, RevealLockCode $action): JsonResponse
    {
        Gate::authorize('view', $ticket);

        return response()->json([
            'lock_type' => $ticket->lock_type->value,
            'lock_code' => $action->handle($ticket, $request->user()),
        ])->header('Cache-Control', 'no-store');
    }
}
