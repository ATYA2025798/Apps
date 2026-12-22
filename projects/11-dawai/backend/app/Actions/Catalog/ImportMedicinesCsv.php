<?php

namespace App\Actions\Catalog;

use App\Enums\MedicineForm;
use App\Models\ActiveIngredient;
use App\Models\Medicine;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Catalog CSV import (UTF-8, comma; header row required). Upserts by barcode when given, otherwise by
 * English name + strength + form. Unknown active ingredients are created. Bad rows are skipped and reported.
 *
 * @return array{created:int, updated:int, skipped:int, errors:list<string>}
 */
class ImportMedicinesCsv
{
    public const HEADER = ['name_ar', 'name_en', 'active_ingredient', 'active_ingredient_ar', 'strength', 'form', 'pack_size', 'barcode', 'prescription_only', 'is_chronic'];

    public function handle(string $path): array
    {
        $out = ['created' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => []];
        $fh = fopen($path, 'r');
        if ($fh === false) {
            $out['errors'][] = __('dawai.import.empty');

            return $out;
        }
        $header = fgetcsv($fh, escape: '\\');
        if (! $header) {
            $out['errors'][] = __('dawai.import.empty');

            return $out;
        }
        $header = array_map(fn ($h) => trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $h)), $header);
        $missing = array_diff(['name_ar', 'name_en', 'active_ingredient', 'strength', 'form'], $header);
        if ($missing) {
            $out['errors'][] = __('dawai.import.missing_columns', ['cols' => implode(', ', $missing)]);

            return $out;
        }

        $line = 1;
        DB::transaction(function () use ($fh, $header, &$line, &$out) {
            while (($row = fgetcsv($fh, escape: '\\')) !== false) {
                $line++;
                if ($row === [null] || count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                    continue;
                }
                $data = array_combine($header, array_pad(array_slice($row, 0, count($header)), count($header), null));
                $data = array_map(fn ($v) => is_string($v) ? trim($v) : $v, $data);
                $data['barcode'] = ($data['barcode'] ?? '') === '' ? null : $data['barcode'];
                $v = Validator::make($data, [
                    'name_ar' => ['required', 'string', 'max:150'],
                    'name_en' => ['required', 'string', 'max:150'],
                    'active_ingredient' => ['required', 'string', 'max:150'],
                    'strength' => ['required', 'string', 'max:40'],
                    'form' => ['required', Rule::enum(MedicineForm::class)],
                    'pack_size' => ['nullable', 'string', 'max:40'],
                    'barcode' => ['nullable', 'regex:/^\d{6,14}$/'],
                ]);
                if ($v->fails()) {
                    $out['skipped']++;
                    $out['errors'][] = __('dawai.import.bad_row', ['line' => $line, 'error' => $v->errors()->first()]);

                    continue;
                }
                $ing = ActiveIngredient::query()->firstOrCreate(['name' => $data['active_ingredient']], ['name_ar' => $data['active_ingredient_ar'] ?? null]);
                $attrs = [
                    'name_ar' => $data['name_ar'], 'name_en' => $data['name_en'], 'active_ingredient_id' => $ing->id,
                    'strength' => $data['strength'], 'form' => $data['form'], 'pack_size' => $data['pack_size'] ?? null,
                    'barcode' => $data['barcode'],
                    'prescription_only' => filter_var($data['prescription_only'] ?? false, FILTER_VALIDATE_BOOLEAN),
                    'is_chronic' => filter_var($data['is_chronic'] ?? false, FILTER_VALIDATE_BOOLEAN),
                ];
                $existing = $data['barcode']
                    ? Medicine::withTrashed()->where('barcode', $data['barcode'])->first()
                    : Medicine::withTrashed()->where('name_en', $data['name_en'])->where('strength', $data['strength'])->where('form', $data['form'])->first();
                if ($existing) {
                    $existing->fill($attrs)->save();
                    if ($existing->trashed()) {
                        $existing->restore();
                    }
                    $out['updated']++;
                } else {
                    Medicine::query()->create($attrs);
                    $out['created']++;
                }
            }
        });
        fclose($fh);

        return $out;
    }
}
