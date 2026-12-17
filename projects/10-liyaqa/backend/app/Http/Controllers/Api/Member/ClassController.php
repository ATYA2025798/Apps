<?php

namespace App\Http\Controllers\Api\Member;

use App\Enums\BookingStatus;
use App\Enums\SectionKind;
use App\Http\Controllers\Controller;
use App\Http\Resources\SessionResource;
use App\Models\ClassSession;
use App\Support\Clock;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** GET /classes?from=&to= — sessions of the member's section (and mixed sections) in a local date range (max 31 days). */
class ClassController extends Controller
{
    use CurrentMember;

    public function index(Request $request): AnonymousResourceCollection
    {
        $data = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        $member = $this->member($request);
        $from = $data['from'] ?? Clock::today();
        $to = $data['to'] ?? Clock::addDays($from, 6);
        abort_if(Clock::daysBetween($from, $to) > 31, 422, 'Range too long');

        $sessions = ClassSession::query()
            ->with(['gymClass.trainer.user', 'gymClass.section', 'bookings' => fn ($q) => $q->where('member_id', $member->id)])
            ->withCount(['bookings as booked_count' => fn ($q) => $q->where('status', '!=', BookingStatus::Cancelled->value)])
            ->whereBetween('starts_at', [Clock::dayRange($from)[0], Clock::dayRange($to)[1]])
            ->whereHas('gymClass', fn ($c) => $c->where('is_active', true)->whereHas('section', fn ($s) => $s
                ->whereKey($member->section_id)->orWhere('kind', SectionKind::Mixed->value)))
            ->orderBy('starts_at')->get()
            ->each(fn (ClassSession $s) => $s->setAttribute('my_booking', $s->bookings->first()));

        return SessionResource::collection($sessions);
    }
}
