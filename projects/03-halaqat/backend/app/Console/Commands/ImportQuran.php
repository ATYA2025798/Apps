<?php

namespace App\Console\Commands;

use App\Models\QuranPage;
use App\Models\Surah;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Imports Quran reference data (114 surahs, 604 Madani pages) from database/data/quran-metadata.json.
 * Source: Tanzil Quran Metadata (CC BY 3.0) — see database/data/ATTRIBUTION.md. Safe to re-run.
 */
class ImportQuran extends Command
{
    protected $signature = 'halaqat:import-quran {--path= : Alternative JSON file}';

    protected $description = 'Import surah and page metadata (Tanzil, CC BY 3.0) from the bundled JSON file';

    public function handle(): int
    {
        $path = $this->option('path') ?: database_path('data/quran-metadata.json');
        if (! is_file($path)) {
            $this->error("File not found: {$path}");

            return self::FAILURE;
        }
        $data = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        $surahs = $data['surahs'] ?? [];
        $pages = $data['pages'] ?? [];
        if (count($surahs) !== 114 || count($pages) !== 604) {
            $this->error('Expected 114 surahs and 604 pages, got '.count($surahs).' and '.count($pages).'.');

            return self::FAILURE;
        }
        if (array_sum(array_column($surahs, 'ayah_count')) !== 6236) {
            $this->error('Ayah total must be 6236.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($surahs, $pages) {
            Surah::query()->upsert(array_map(fn ($s) => [
                'id' => $s['number'], 'name_ar' => $s['name_ar'], 'name_en' => $s['name_en'],
                'ayah_count' => $s['ayah_count'], 'start_page' => $s['start_page'], 'end_page' => $s['end_page'],
                'revelation' => $s['revelation'],
            ], $surahs), ['id']);
            foreach (array_chunk($pages, 200) as $chunk) {
                QuranPage::query()->upsert(array_map(fn ($p) => [
                    'id' => $p['page'], 'first_surah' => $p['first_surah'], 'first_ayah' => $p['first_ayah'],
                    'last_surah' => $p['last_surah'], 'last_ayah' => $p['last_ayah'], 'juz' => $p['juz'], 'hizb' => $p['hizb'],
                ], $chunk), ['id']);
            }
        });

        $this->info('Imported '.count($surahs).' surahs and '.count($pages).' pages. Source: '.($data['source'] ?? 'Tanzil'));

        return self::SUCCESS;
    }
}
