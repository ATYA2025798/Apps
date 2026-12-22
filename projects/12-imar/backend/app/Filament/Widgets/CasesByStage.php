<?php

namespace App\Filament\Widgets;

use App\Enums\CaseStage;
use App\Filament\Resources\Cases\CaseFileResource;
use App\Queries\Stats;
use Filament\Widgets\Widget;

/** Where the files stand on their road, from the survey to the key. */
class CasesByStage extends Widget
{
    protected static ?int $sort = 3;

    protected string $view = 'filament.widgets.cases-by-stage';

    protected int|string|array $columnSpan = ['default' => 'full', 'xl' => 7];

    protected function getViewData(): array
    {
        $by = Stats::for(auth()->user())->casesByStage();

        return [
            'by' => $by,
            'top' => max(1, ...array_values($by)),
            'stages' => CaseStage::cases(),
            'url' => fn (CaseStage $s) => CaseFileResource::getUrl('index', ['filters' => ['stage' => ['values' => [$s->value]]]]),
        ];
    }
}
