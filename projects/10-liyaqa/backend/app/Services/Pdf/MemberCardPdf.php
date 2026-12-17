<?php

namespace App\Services\Pdf;

use App\Models\Member;
use App\Models\Setting;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/** Membership cards with QR (spec §5 "Members (بطاقة PDF)"): A4, 8 cards per page (2 × 4) for cutting. */
class MemberCardPdf
{
    public const PER_PAGE = 8;

    public function __construct(private PdfRenderer $renderer) {}

    /** @param Collection<int, Member> $members */
    public function render(Collection $members): string
    {
        $cards = EloquentCollection::make($members->all())->load(['section'])->map(fn (Member $m) => [
            'member' => $m,
            'subscription' => $m->latestSubscription(),
            'qr' => QrCode::png($m->qr_token),
        ]);

        return $this->renderer->render('pdf.member-cards', [
            'pages' => $cards->chunk(self::PER_PAGE),
            'gym' => Setting::get('gym_name'),
            'phone' => Setting::get('gym_phone'),
        ]);
    }
}
