<?php

use App\Exceptions\BusinessRuleException;
use App\Models\QuranPage;
use App\Models\Surah;
use App\Support\Quran\QuranIndex;

beforeEach(fn () => $this->q = app(QuranIndex::class));

it('imports 114 surahs, 604 pages and 6236 ayahs (acceptance: data imported by artisan from a file in the repo)', function () {
    expect(Surah::count())->toBe(114)
        ->and(QuranPage::count())->toBe(604)
        ->and((int) Surah::sum('ayah_count'))->toBe(6236)
        ->and(file_exists(database_path('data/quran-metadata.json')))->toBeTrue()
        ->and(file_exists(database_path('data/ATTRIBUTION.md')))->toBeTrue()
        ->and(file_get_contents(database_path('data/ATTRIBUTION.md')))->toContain('CC BY 3.0')->toContain('Tanzil');
});

it('is idempotent when the import runs twice', function () {
    $this->artisan('halaqat:import-quran')->assertSuccessful();
    expect(Surah::count())->toBe(114)->and(QuranPage::count())->toBe(604);
});

it('computes Al-Baqarah 1 – Al-Baqarah 141 as pages 2–21 (acceptance)', function () {
    expect($this->q->pagesForRange(2, 1, 2, 141))->toBe(['from' => 2, 'to' => 21, 'count' => 20]);
});

it('maps well-known ayahs to their Madani mushaf pages', function (int $s, int $a, int $page) {
    expect($this->q->pageOf($s, $a))->toBe($page);
})->with([
    'Al-Fatiha 1' => [1, 1, 1],
    'Al-Baqarah 1' => [2, 1, 2],
    'Al-Baqarah 142 (juz 2 starts)' => [2, 142, 22],
    'Ayat al-Kursi 2:255' => [2, 255, 42],
    'Al-Baqarah 286' => [2, 286, 49],
    'Aal-Imran 1' => [3, 1, 50],
    'Al-Kahf 1' => [18, 1, 293],
    'Ya-Sin 1' => [36, 1, 440],
    'Al-Mulk 1' => [67, 1, 562],
    'An-Naba 1 (juz 30 starts)' => [78, 1, 582],
    'An-Nas 6' => [114, 6, 604],
]);

it('counts a partially touched page as covered', function () {
    // Al-Baqarah 140–143 spans the end of page 21 and the start of page 22.
    expect($this->q->pagesForRange(2, 140, 2, 143))->toBe(['from' => 21, 'to' => 22, 'count' => 2]);
});

it('handles ranges across surahs and the whole of juz 30', function () {
    expect($this->q->pagesForRange(78, 1, 114, 6))->toBe(['from' => 582, 'to' => 604, 'count' => 23])
        ->and($this->q->pagesForRange(112, 1, 114, 6)['count'])->toBe(1);
});

it('rejects reversed ranges and ayahs that do not exist', function (array $args) {
    $this->q->pagesForRange(...$args);
})->with([
    'reversed' => [[2, 141, 2, 1]],
    'ayah 0' => [[2, 0, 2, 5]],
    'beyond surah length' => [[1, 1, 1, 8]],
    'surah 115' => [[115, 1, 115, 2]],
])->throws(BusinessRuleException::class);

it('knows the juz of pages and the pages of a juz', function () {
    expect($this->q->juzOfPage(1))->toBe(1)
        ->and($this->q->juzOfPage(22))->toBe(2)
        ->and($this->q->juzOfPage(604))->toBe(30)
        ->and($this->q->pagesOfJuz(30))->toBe(range(582, 604))
        ->and(count($this->q->pagesOfJuz(1)))->toBe(21);
});
