<?php

namespace App\Support;

use App\Models\Setting;

/** Network settings editable from the dashboard, with config defaults. */
final class Settings
{
    public static function defaultRadiusKm(): int
    {
        return (int) Setting::get('default_radius_km', config('dawai.default_radius_km'));
    }

    public static function networkName(): string
    {
        return (string) Setting::get('network_name', 'شبكة دوائي');
    }

    public static function invoiceFooter(): string
    {
        return (string) Setting::get('invoice_footer', __('dawai.invoice.footer'));
    }
}
