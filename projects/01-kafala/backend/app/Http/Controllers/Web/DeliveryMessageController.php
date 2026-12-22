<?php

namespace App\Http\Controllers\Web;

use App\Actions\Sharing\CreateShareLink;
use App\Enums\DeliveryStatus;
use App\Http\Controllers\Controller;
use App\Models\Delivery;
use App\Services\Messaging\DeliveryMessageComposer;
use App\Services\Messaging\WaMeChannel;
use Illuminate\Http\RedirectResponse;

/** "Send via WhatsApp": renews an expired link, records when it was sent, then opens wa.me with the message ready. */
class DeliveryMessageController extends Controller
{
    public function __invoke(Delivery $delivery, CreateShareLink $links, DeliveryMessageComposer $composer, WaMeChannel $whatsapp): RedirectResponse
    {
        abort_unless((bool) auth()->user()?->isStaff(), 403);
        abort_unless($delivery->status === DeliveryStatus::Approved, 404);

        $link = $links->handle($delivery);
        $link->update(['sent_at' => now()]);
        $delivery->setRelation('shareLink', $link);

        return redirect()->away($whatsapp->url($delivery->sponsorship->sponsor->phone, $composer->compose($delivery)));
    }
}
