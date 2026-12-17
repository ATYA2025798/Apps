<?php

namespace App\Queries;

use App\Actions\Patient\Stock;
use App\Enums\Availability;
use App\Models\Batch;
use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Models\SearchLog;
use App\Support\Geo;
use Illuminate\Support\Collection;

/**
 * What a patient (or anyone) may see. Only active pharmacies that opted into public listing, and only an
 * indicator (available / limited) — never quantities, purchase prices or hidden pharmacies.
 */
class PublicAvailability
{
    /**
     * Pharmacies that have the medicine, nearest first when coordinates are given.
     *
     * @return list<array{pharmacy: Pharmacy, availability: Availability, distance_km: ?float}>
     */
    public function forMedicine(Medicine $medicine, ?float $lat = null, ?float $lng = null, ?float $radiusKm = null, ?string $district = null, bool $log = true): array
    {
        $rows = $this->rows([$medicine->id], $lat, $lng, $radiusKm, $district);
        if ($log) {
            SearchLog::query()->create(['medicine_id' => $medicine->id, 'query' => null, 'district' => $district ?? $this->nearestDistrict($lat, $lng), 'found' => $rows !== []]);
        }

        return $rows;
    }

    /**
     * @param  list<int>  $medicineIds
     * @return list<array{pharmacy: Pharmacy, availability: Availability, distance_km: ?float}>
     */
    public function rows(array $medicineIds, ?float $lat = null, ?float $lng = null, ?float $radiusKm = null, ?string $district = null): array
    {
        $stock = Stock::sellableByPharmacy($medicineIds);
        if ($stock->isEmpty()) {
            return [];
        }
        $pharmacies = Pharmacy::query()->publiclyListed()->whereIn('id', $stock->keys())
            ->when($district, fn ($q) => $q->where('district', $district))->get();

        $rows = $pharmacies->map(function (Pharmacy $p) use ($stock, $lat, $lng) {
            $distance = ($lat !== null && $lng !== null) ? round(Geo::distanceKm($lat, $lng, $p->lat, $p->lng), 2) : null;

            return ['pharmacy' => $p, 'availability' => Availability::fromQuantity($stock[$p->id]), 'distance_km' => $distance];
        });
        if ($lat !== null && $lng !== null && $radiusKm) {
            $rows = $rows->filter(fn ($r) => $r['distance_km'] <= $radiusKm);
        }

        return $rows->sortBy([
            fn ($a, $b) => ($a['distance_km'] ?? PHP_FLOAT_MAX) <=> ($b['distance_km'] ?? PHP_FLOAT_MAX),
            fn ($a, $b) => $a['availability'] === Availability::Available ? -1 : ($b['availability'] === Availability::Available ? 1 : 0),
            fn ($a, $b) => $a['pharmacy']->name <=> $b['pharmacy']->name,
        ])->values()->all();
    }

    /** How many public pharmacies have each medicine (for search result badges). @param list<int> $ids @return Collection<int,int> */
    public function pharmacyCounts(array $ids): Collection
    {
        if ($ids === []) {
            return collect();
        }
        $public = Pharmacy::query()->publiclyListed()->pluck('id');

        return Batch::query()->whereIn('medicine_id', $ids)->whereIn('pharmacy_id', $public)->unexpired()
            ->selectRaw('medicine_id, pharmacy_id, SUM(quantity - reserved_qty) as qty')
            ->groupBy('medicine_id', 'pharmacy_id')->havingRaw('SUM(quantity - reserved_qty) > 0')
            ->get()->groupBy('medicine_id')->map->count();
    }

    /**
     * Same active ingredient + same strength. Same form first; other forms flagged (same_form = false).
     *
     * @return Collection<int, Medicine>
     */
    public function alternatives(Medicine $medicine): Collection
    {
        $norm = fn (string $s) => mb_strtolower(preg_replace('/\s+/u', '', $s));

        return Medicine::query()->where('active_ingredient_id', $medicine->active_ingredient_id)
            ->whereKeyNot($medicine->id)->with('activeIngredient')->get()
            ->filter(fn (Medicine $m) => $norm($m->strength) === $norm($medicine->strength))
            ->each(fn (Medicine $m) => $m->setAttribute('same_form', $m->form === $medicine->form))
            ->sortBy([fn ($a, $b) => (int) $b->same_form <=> (int) $a->same_form, fn ($a, $b) => $a->name_ar <=> $b->name_ar])
            ->values();
    }

    private function nearestDistrict(?float $lat, ?float $lng): ?string
    {
        if ($lat === null || $lng === null) {
            return null;
        }

        return Pharmacy::query()->where('is_active', true)->get(['district', 'lat', 'lng'])
            ->sortBy(fn (Pharmacy $p) => Geo::distanceKm($lat, $lng, $p->lat, $p->lng))->first()?->district;
    }
}
