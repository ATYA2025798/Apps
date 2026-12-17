<?php

namespace App\Support\Quran;

use App\Exceptions\BusinessRuleException;
use App\Models\QuranPage;
use App\Models\Surah;

/**
 * In-memory index over the imported Tanzil metadata (604 pages, 114 surahs).
 * Positions are compared as (surah, ayah) pairs in mushaf order.
 */
class QuranIndex
{
    public const TOTAL_PAGES = 604;

    public const TOTAL_JUZ = 30;

    /** @var array<int, array{first_surah:int, first_ayah:int, last_surah:int, last_ayah:int, juz:int, hizb:int}>|null */
    private ?array $pages = null;

    /** @var array<int, array{name_ar:string, name_en:string, ayah_count:int, start_page:int, end_page:int}>|null */
    private ?array $surahs = null;

    /** @return array<int, array{first_surah:int, first_ayah:int, last_surah:int, last_ayah:int, juz:int, hizb:int}> */
    public function pages(): array
    {
        if ($this->pages === null) {
            $this->pages = QuranPage::query()->orderBy('id')->get()
                ->mapWithKeys(fn (QuranPage $p) => [(int) $p->id => [
                    'first_surah' => (int) $p->first_surah, 'first_ayah' => (int) $p->first_ayah,
                    'last_surah' => (int) $p->last_surah, 'last_ayah' => (int) $p->last_ayah,
                    'juz' => (int) $p->juz, 'hizb' => (int) $p->hizb,
                ]])->all();
            if (count($this->pages) !== self::TOTAL_PAGES) {
                throw new BusinessRuleException(__('halaqat.errors.quran_not_imported'));
            }
        }

        return $this->pages;
    }

    /** @return array<int, array{name_ar:string, name_en:string, ayah_count:int, start_page:int, end_page:int}> */
    public function surahs(): array
    {
        if ($this->surahs === null) {
            $this->surahs = Surah::query()->orderBy('id')->get()
                ->mapWithKeys(fn (Surah $s) => [(int) $s->id => [
                    'name_ar' => $s->name_ar, 'name_en' => $s->name_en, 'ayah_count' => (int) $s->ayah_count,
                    'start_page' => (int) $s->start_page, 'end_page' => (int) $s->end_page,
                ]])->all();
        }

        return $this->surahs;
    }

    public function ayahCount(int $surah): int
    {
        return $this->surahs()[$surah]['ayah_count'] ?? 0;
    }

    public function isValidAyah(int $surah, int $ayah): bool
    {
        return $surah >= 1 && $surah <= 114 && $ayah >= 1 && $ayah <= $this->ayahCount($surah);
    }

    /** Page (1..604) on which the given ayah is printed. */
    public function pageOf(int $surah, int $ayah): int
    {
        if (! $this->isValidAyah($surah, $ayah)) {
            throw new BusinessRuleException(__('halaqat.errors.invalid_ayah', ['surah' => $surah, 'ayah' => $ayah]));
        }
        // Binary search for the last page whose first ayah is <= (surah, ayah).
        $pages = $this->pages();
        $lo = 1;
        $hi = self::TOTAL_PAGES;
        $key = self::key($surah, $ayah);
        while ($lo < $hi) {
            $mid = intdiv($lo + $hi + 1, 2);
            if (self::key($pages[$mid]['first_surah'], $pages[$mid]['first_ayah']) <= $key) {
                $lo = $mid;
            } else {
                $hi = $mid - 1;
            }
        }

        return $lo;
    }

    /**
     * Pages covered by a recitation range (inclusive). A page counts as covered when any ayah of the
     * range is printed on it — e.g. Al-Baqarah 1 → Al-Baqarah 141 = pages 2..21.
     *
     * @return array{from:int, to:int, count:int}
     */
    public function pagesForRange(int $fromSurah, int $fromAyah, int $toSurah, int $toAyah): array
    {
        if (self::key($fromSurah, $fromAyah) > self::key($toSurah, $toAyah)) {
            throw new BusinessRuleException(__('halaqat.errors.range_reversed'));
        }
        $from = $this->pageOf($fromSurah, $fromAyah);
        $to = $this->pageOf($toSurah, $toAyah);

        return ['from' => $from, 'to' => $to, 'count' => $to - $from + 1];
    }

    public function juzOfPage(int $page): int
    {
        return $this->pages()[$page]['juz'];
    }

    /** @return list<int> pages of a juz (1..30) */
    public function pagesOfJuz(int $juz): array
    {
        return array_keys(array_filter($this->pages(), fn ($p) => $p['juz'] === $juz));
    }

    /** "البقرة 142" style label of the first ayah on a page. */
    public function pageLabel(int $page, ?string $locale = null): string
    {
        $p = $this->pages()[$page];
        $s = $this->surahs()[$p['first_surah']];
        $name = ($locale ?? app()->getLocale()) === 'en' ? $s['name_en'] : $s['name_ar'];

        return $name.' '.$p['first_ayah'];
    }

    private static function key(int $surah, int $ayah): int
    {
        return $surah * 1000 + $ayah;
    }
}
