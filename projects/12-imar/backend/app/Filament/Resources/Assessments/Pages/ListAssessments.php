<?php

namespace App\Filament\Resources\Assessments\Pages;

use App\Enums\AssessmentStatus;
use App\Filament\Resources\Assessments\AssessmentResource;
use App\Models\Assessment;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListAssessments extends ListRecords
{
    protected static string $resource = AssessmentResource::class;

    public function getTabs(): array
    {
        $count = fn (?AssessmentStatus $s) => Assessment::query()->visibleTo(auth()->user())->when($s, fn ($q) => $q->where('status', $s->value))->count();

        return [
            'queue' => Tab::make(__('admin.tabs.awaiting_review'))->badge($count(AssessmentStatus::Submitted))
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', AssessmentStatus::Submitted->value)),
            'returned' => Tab::make(AssessmentStatus::Returned->label())->modifyQueryUsing(fn (Builder $query) => $query->where('status', AssessmentStatus::Returned->value)),
            'approved' => Tab::make(AssessmentStatus::Approved->label())->modifyQueryUsing(fn (Builder $query) => $query->where('status', AssessmentStatus::Approved->value)),
            'all' => Tab::make(__('admin.tabs.all')),
        ];
    }
}
