<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\AttendanceLive;
use App\Filament\Pages\SessionAttendance;
use App\Queries\HallsToday;
use Filament\Widgets\Widget;

/** The halls of the centre as they are right now: who is teaching where, and who has arrived. */
class TodayHalls extends Widget
{
    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected string $view = 'filament.widgets.today-halls';

    protected int|string|array $columnSpan = 'full';

    protected function getViewData(): array
    {
        $today = new HallsToday(auth()->user());
        $halls = $today->halls();

        return [
            'total' => $today->sessions->count(),
            'open' => $today->openCount(),
            'present' => $today->presentNow(),
            'live' => AttendanceLive::getUrl(),
            'halls' => $halls->map(function (array $h) {
                $s = $h['session'];
                $status = $s?->status->value;

                return $h + [
                    'status' => $status,
                    'url' => match ($status) {
                        null => null,
                        'scheduled' => AttendanceLive::getUrl(),
                        default => SessionAttendance::getUrl(['session' => $s->id]),
                    },
                ];
            }),
            'scene' => $halls->isEmpty()
                ? [['id' => 0, 'cap' => 24, 'enrolled' => 0, 'present' => 0, 'status' => 'none']]
                : $halls->map(fn (array $h) => [
                    'id' => $h['id'],
                    'cap' => min(60, $h['capacity']),
                    'enrolled' => min(60, (int) $h['session']?->group->attending_count),
                    'present' => min(60, (int) $h['session']?->present_count, (int) $h['session']?->group->attending_count),
                    'status' => $h['session']?->status->value ?? 'none',
                ])->all(),
        ];
    }
}
