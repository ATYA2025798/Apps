<?php

namespace App\Actions\Tickets;

use App\Models\Warranty;
use Illuminate\Database\Eloquent\Builder;

/**
 * Spec §3: a device that comes back during an earlier warranty on the same IMEI (or serial) → "تحت الضمان".
 * A device picked from the customer's list is matched by itself too: many are received without an IMEI.
 * Matches across customers: the device may have been sold or handed to someone else.
 */
class FindActiveWarranty
{
    public function handle(?string $imei, ?string $serial = null, ?int $deviceId = null): ?Warranty
    {
        $imei = self::normalize($imei);
        $serial = $serial !== null ? trim($serial) : null;
        if (! $imei && ! $serial && ! $deviceId) {
            return null;
        }

        return Warranty::query()->active()
            ->whereHas('device', function (Builder $q) use ($imei, $serial, $deviceId) {
                $q->withTrashed()->where(function (Builder $w) use ($imei, $serial, $deviceId) {
                    if ($deviceId) {
                        $w->orWhere($w->qualifyColumn('id'), $deviceId);
                    }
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
