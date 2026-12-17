<?php

namespace App\Actions\Patient;

use App\Models\AvailabilityAlert;
use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Notifications\MedicineAvailable;
use App\Support\Geo;
use Illuminate\Database\Eloquent\Builder;

/**
 * After stock arrives in a pharmacy: every active alert for this medicine (or its active ingredient) whose area
 * covers the pharmacy gets ONE notification, then the alert closes. Hidden pharmacies never trigger alerts.
 *
 * @return int alerts notified
 */
class NotifyAvailability
{
    public function handle(Pharmacy $pharmacy, Medicine $medicine): int
    {
        if (! $pharmacy->is_active || ! $pharmacy->public_listing) {
            return 0;
        }
        if ((Stock::sellableByPharmacy([$medicine->id])[$pharmacy->id] ?? 0) <= 0) {
            return 0;
        }

        $alerts = AvailabilityAlert::query()->active()
            ->where(fn (Builder $w) => $w->where('medicine_id', $medicine->id)
                ->orWhere(fn (Builder $i) => $i->whereNull('medicine_id')->where('active_ingredient_id', $medicine->active_ingredient_id)))
            ->with('user')->get();

        $sent = 0;
        foreach ($alerts as $alert) {
            if (! $this->covers($alert, $pharmacy)) {
                continue;
            }
            $closed = AvailabilityAlert::query()->whereKey($alert->id)->whereNull('notified_at')
                ->update(['notified_at' => now(), 'notified_pharmacy_id' => $pharmacy->id]);
            if ($closed === 1 && $alert->user) {
                $alert->user->notify(new MedicineAvailable($medicine, $pharmacy, $alert->id));
                $sent++;
            }
        }

        return $sent;
    }

    public function covers(AvailabilityAlert $alert, Pharmacy $pharmacy): bool
    {
        if ($alert->lat !== null && $alert->lng !== null && $alert->radius_km) {
            return Geo::distanceKm($alert->lat, $alert->lng, $pharmacy->lat, $pharmacy->lng) <= $alert->radius_km;
        }
        if ($alert->district) {
            return $alert->district === $pharmacy->district;
        }

        return true; // no area → anywhere in the network
    }
}
