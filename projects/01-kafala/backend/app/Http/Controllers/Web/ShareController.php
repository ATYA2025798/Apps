<?php

namespace App\Http\Controllers\Web;

use App\Actions\Sharing\RecordShareView;
use App\Enums\DeliveryStatus;
use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\ShareLink;
use App\Support\OrphanPrivacy;
use App\Support\Period;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Flow 6: public, login-free page for the sponsor (GET /v/{token}). */
class ShareController extends Controller
{
    public function show(Request $request, string $token, RecordShareView $recordView): Response
    {
        $link = $this->resolve($token);
        if ($link->isExpired()) {
            return response()->view('share.expired', ['org' => Setting::get('org_name'), 'orgPhone' => Setting::get('org_phone')], 410);
        }
        if (! $this->isPreview($request) && ! $request->user()?->isStaff()) {
            $recordView->handle($link);
        }
        $delivery = $link->delivery->loadMissing('sponsorship.orphan', 'sponsorship.sponsor', 'video');
        $orphan = $delivery->sponsorship->orphan;

        return response()->view('share.show', [
            'link' => $link,
            'delivery' => $delivery,
            'orphan' => OrphanPrivacy::forSponsor($orphan),
            'sponsorName' => $delivery->sponsorship->sponsor->name,
            'month' => Period::arabicMonth($delivery->period_month),
            'org' => Setting::get('org_name'),
        ])->header('X-Robots-Tag', 'noindex, nofollow')->header('Referrer-Policy', 'no-referrer');
    }

    public function video(string $token): BinaryFileResponse
    {
        $link = $this->resolve($token);
        abort_if($link->isExpired(), 410);
        $video = $link->delivery->video;
        abort_unless($video && $video->path && Storage::disk('local')->exists($video->path), 404);

        return response()->file(Storage::disk('local')->path($video->path), [
            'Content-Type' => $video->mime ?? 'video/mp4',
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    /** WhatsApp and friends fetch the page to draw the link card as soon as the officer pastes it: nobody has watched yet. */
    private function isPreview(Request $request): bool
    {
        return preg_match('/whatsapp|facebookexternalhit|facebot|telegrambot|twitterbot|slackbot|skypeuripreview|bot\b|crawler|spider/i', (string) $request->userAgent()) === 1;
    }

    private function resolve(string $token): ShareLink
    {
        abort_unless(strlen($token) === 32 && ctype_alnum($token), 404);
        $link = ShareLink::query()->with('delivery')->where('token', $token)->first();
        abort_unless($link && $link->delivery && $link->delivery->status === DeliveryStatus::Approved, 404);

        return $link;
    }
}
