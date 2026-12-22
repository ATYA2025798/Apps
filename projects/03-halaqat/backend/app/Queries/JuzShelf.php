<?php

namespace App\Queries;

use App\Enums\PageStatus;
use App\Models\PageProgress;
use App\Models\Student;
use App\Support\Quran\QuranIndex;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/** What a group of students knows, juz by juz: known pages, and which of them are due for review or weak. */
class JuzShelf
{
    public function __construct(private QuranIndex $quran) {}

    /**
     * @param  Builder<Student>  $students
     * @return array{students:int, juz: list<array{juz:int, known:int, review_due:int, weak:int, total:int}>, totals: array{known:int, review_due:int, weak:int}}
     */
    public function for(Builder $students, ?Carbon $today = null): array
    {
        $today ??= today('Asia/Gaza');
        $count = (clone $students)->count();
        $juz = [];
        foreach ($this->quran->pages() as $meta) {
            $juz[$meta['juz']] ??= ['juz' => $meta['juz'], 'known' => 0, 'review_due' => 0, 'weak' => 0, 'total' => 0];
            $juz[$meta['juz']]['total'] += $count;
        }

        PageProgress::query()->whereIn('student_id', (clone $students)->select('id'))->toBase()
            ->selectRaw('page, status, CASE WHEN date(due_on) <= ? THEN 1 ELSE 0 END AS is_due, COUNT(*) AS c', [$today->toDateString()])
            ->groupBy('page', 'status', 'is_due')->get()
            ->each(function ($r) use (&$juz) {
                $j = &$juz[$this->quran->juzOfPage((int) $r->page)];
                $j['known'] += (int) $r->c;
                // Same rule as PageProgress::effectiveStatus(): weak stays weak even when it is also due.
                if ($r->status === PageStatus::Weak->value) {
                    $j['weak'] += (int) $r->c;
                } elseif ($r->is_due) {
                    $j['review_due'] += (int) $r->c;
                }
            });
        $juz = array_values($juz);

        return [
            'students' => $count,
            'juz' => $juz,
            'totals' => array_combine($k = ['known', 'review_due', 'weak'], array_map(fn ($key) => array_sum(array_column($juz, $key)), $k)),
        ];
    }

    /**
     * State of the 3D case (resources/js/scene.js).
     *
     * @param  list<array{juz:int, known:int, review_due:int, total:int}>  $juz
     * @return array{juz: list<array{float, float}>, notes: list<string>}
     */
    public static function scene(array $juz): array
    {
        $share = fn (int $part, int $all) => $all ? round($part / $all, 3) : 0.0;

        return [
            'juz' => array_map(fn ($j) => [$share($j['known'], $j['total']), $share($j['review_due'], $j['total'])], $juz),
            'notes' => array_map(fn ($j) => __('admin.stage.juz', [
                'juz' => $j['juz'], 'known' => round(100 * $share($j['known'], $j['total'])), 'due' => round(100 * $share($j['review_due'], $j['total'])),
            ]), $juz),
        ];
    }
}
