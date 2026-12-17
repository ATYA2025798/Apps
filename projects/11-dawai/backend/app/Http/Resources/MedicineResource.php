<?php

namespace App\Http\Resources;

use App\Models\Medicine;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Medicine */
class MedicineResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name_ar' => $this->name_ar,
            'name_en' => $this->name_en,
            'active_ingredient' => [
                'id' => $this->active_ingredient_id,
                'name' => $this->activeIngredient?->name,
                'name_ar' => $this->activeIngredient?->name_ar,
            ],
            'strength' => $this->strength,
            'form' => $this->form->value,
            'form_label' => $this->form->label(),
            'pack_size' => $this->pack_size,
            'barcode' => $this->barcode,
            'prescription_only' => $this->prescription_only,
            'is_chronic' => $this->is_chronic,
            'same_form' => $this->when($this->getAttribute('same_form') !== null, fn () => (bool) $this->getAttribute('same_form')),
            'pharmacies_count' => $this->when($this->getAttribute('pharmacies_count') !== null, fn () => (int) $this->getAttribute('pharmacies_count')),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'deleted' => $this->deleted_at !== null,
        ];
    }
}
