<?php

namespace App\Services\Messaging;

use App\Models\Delivery;
use App\Models\Setting;
use App\Support\OrphanPrivacy;
use App\Support\Period;

class DeliveryMessageComposer
{
    public function compose(Delivery $delivery): string
    {
        $delivery->loadMissing('sponsorship.sponsor', 'sponsorship.orphan', 'shareLink');
        $template = (string) Setting::get('whatsapp_template');

        return strtr($template, [
            '{sponsor}' => $delivery->sponsorship->sponsor->name,
            '{orphan}' => OrphanPrivacy::name($delivery->sponsorship->orphan),
            '{month}' => Period::arabicMonth($delivery->period_month),
            '{link}' => $delivery->shareLink?->url() ?? '',
            '{org}' => (string) Setting::get('org_name'),
        ]);
    }
}
