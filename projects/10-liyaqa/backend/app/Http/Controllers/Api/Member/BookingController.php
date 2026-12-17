<?php

namespace App\Http\Controllers\Api\Member;

use App\Actions\Bookings\BookSession;
use App\Actions\Bookings\CancelBooking;
use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Models\ClassSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class BookingController extends Controller
{
    use CurrentMember;

    /** GET /me/bookings?scope=upcoming|past */
    public function index(Request $request): AnonymousResourceCollection
    {
        $member = $this->member($request);
        $past = $request->query('scope') === 'past';

        $bookings = $member->bookings()
            ->with(['session.gymClass.trainer.user', 'session.gymClass.section'])
            ->whereHas('session', fn ($q) => $past ? $q->where('starts_at', '<', now()) : $q->where('starts_at', '>=', now()))
            ->get()
            ->sortBy(fn (Booking $b) => $b->session->starts_at->getTimestamp() * ($past ? -1 : 1))
            ->values();

        return BookingResource::collection($bookings->take(100));
    }

    /** POST /bookings {class_session_id, client_uuid} — 201 created, 200 when the same client_uuid is repeated. */
    public function store(Request $request, BookSession $book): JsonResponse
    {
        $data = $request->validate([
            'class_session_id' => ['required', 'integer', 'exists:class_sessions,id'],
            'client_uuid' => ['required', 'uuid'],
        ]);
        [$booking, $created] = $book->handle($this->member($request), ClassSession::findOrFail($data['class_session_id']), $data['client_uuid']);

        return (new BookingResource($booking->load('session.gymClass.trainer.user', 'session.gymClass.section')))
            ->response()->setStatusCode($created ? 201 : 200);
    }

    /** DELETE /bookings/{id} — idempotent: cancelling an already-cancelled booking returns it unchanged. */
    public function destroy(Request $request, Booking $booking, CancelBooking $cancel): BookingResource
    {
        abort_unless($booking->member_id === $this->member($request)->id, 404);

        return new BookingResource($cancel->handle($booking)->load('session.gymClass.trainer.user', 'session.gymClass.section'));
    }
}
