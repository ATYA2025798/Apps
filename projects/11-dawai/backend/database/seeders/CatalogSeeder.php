<?php

namespace Database\Seeders;

use App\Models\ActiveIngredient;
use App\Models\Medicine;
use Database\Support\Catalog;
use Illuminate\Database\Seeder;

/** 300 medicines with invented brand names over ~45 common active ingredients (several brands per presentation). */
class CatalogSeeder extends Seeder
{
    public function run(int $count = 300): void
    {
        $presentations = [];
        foreach (Catalog::INGREDIENTS as [$name, $nameAr, $forms]) {
            $ing = ActiveIngredient::query()->firstOrCreate(['name' => $name], ['name_ar' => $nameAr]);
            foreach ($forms as $f) {
                $presentations[] = [$ing, ...$f];
            }
        }

        $n = count($presentations);
        for ($i = 0; $i < $count; $i++) {
            [$ing, $strength, $form, $chronic, $rx] = $presentations[$i % $n];
            [$ar, $en] = Catalog::brand($i);
            Medicine::query()->firstOrCreate(['barcode' => Catalog::ean13($i)], [
                'name_ar' => $ar,
                'name_en' => $en,
                'active_ingredient_id' => $ing->id,
                'strength' => $strength,
                'form' => $form,
                'pack_size' => Catalog::packSize($form),
                'prescription_only' => $rx,
                'is_chronic' => $chronic,
            ]);
        }
    }
}
