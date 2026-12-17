<?php

namespace App\Actions\Tickets;

use App\Models\Warranty;
use Illuminate\Database\Eloquent\Builder;

/**
 * Spec §3: a device that comes back during an earlier warranty on the same IMEI (or serial) → "تحت الضمان".
 * Matches across customers: the device may have been sold or handed to someone else.
 */
class FindActiveWarranty
{
    public function handle(?string $imei, ?string $serial = null): ?Warranty
    {
        $imei = self::normalize($imei);
        $serial = $serial !== null ? trim($serial) : null;
        if (! $imei && ! $serial) {
            return null;
        }

        return Warranty::query()->active()
            ->whereHas('device', function (Builder $q) use ($imei, $serial) {
                $q->withTrashed()->where(function (Builder $w) use ($imei, $serial) {
                    if ($imei) {
                        $w->orWhere('imei', $imei);
                    }
                    if ($serial) {
                        $w->orWhere('serial', $serial);
                    }
                });
            })
            ->with(['ticket', 'device'])
            ->latest('ends_at')
            ->first();
    }

    /** IMEI digits only (spaces, dashes and slashes removed). */
    public static function normalize(?string $imei): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $imei);

        return $digits === '' ? null : $digits;
    }
}
