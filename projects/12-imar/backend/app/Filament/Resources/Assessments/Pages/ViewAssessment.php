<?php

namespace App\Filament\Resources\Assessments\Pages;

use App\Filament\Resources\Assessments\AssessmentActions;
use App\Filament\Resources\Assessments\AssessmentResource;
use Filament\Resources\Pages\ViewRecord;

/** Spec §5 review screen: data, BOQ and photos side by side, with approve / return / reject. */
class ViewAssessment extends ViewRecord
{
    protected static string $resource = AssessmentResource::class;

    protected function getHeaderActions(): array
    {
        return [AssessmentActions::approve(), AssessmentActions::return(), AssessmentActions::reject()];
    }
}
