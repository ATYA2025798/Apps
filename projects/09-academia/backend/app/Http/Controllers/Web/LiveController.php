<?php

namespace App\Http\Controllers\Web;

use App\Domain\Attendance\QrToken;
use App\Http\Controllers\Controller;
use App\Models\GroupSession;
use App\Support\Clock;
use App\Support\QrSvg;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

/** Full-screen hall display: rotating QR (new signed payload every 30 s) + live counter. */
class LiveController extends Controller
{
    public function show(GroupSession $session): View
    {
        $this->authorize('run', $session);

        return view('public.live', [
            's' => $session->load('group.course', 'group.room', 'group.trainer'),
            'rotate' => (int) config('academia.qr_rotate_seconds'),
        ]);
    }

    /** JSON polled by the display: QR SVG (fresh when `fresh=1`), counts and latest arrivals. */
    public function frame(GroupSession $session, QrToken $tokens): JsonResponse
    {
        $this->authorize('run', $session);
        $open = $session->isOpen();
        $data = [
            'open' => $open,
            'present' => $session->presentCount(),
            'enrolled' => $session->group->attendingEnrollments()->count(),
            'recent' => $session->attendances()->whereIn('status', ['present', 'late'])->with('student')->latest('scanned_at')->limit(6)->get()
                ->map(fn ($a) => ['name' => $a->student->name, 'time' => $a->scanned_at?->setTimezone(Clock::TZ)->format('H:i')])->all(),
        ];
        if ($open && request()->boolean('fresh', true)) {
            $qr = $tokens->issue($session->id, CarbonImmutable::now());
            $data['svg'] = QrSvg::render($qr->payload);
            $data['expires_at'] = $qr->expiresAt->toIso8601String();
        }

        return response()->json($data)->header('Cache-Control', 'no-store');
    }
}
