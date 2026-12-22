<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Appointments\AppointmentResource;
use App\Filament\Resources\Patients\PatientResource;
use App\Queries\DashboardStats;
use Filament\Widgets\Widget;

/** The four figures of spec §5, as one ruled strip under the hall. */
class TodayStats extends Widget
{
    protected static ?int $sort = 2;

    protected string $view = 'filament.widgets.today-stats';

    protected int|string|array $columnSpan = 'full';

    protected function getViewData(): array
    {
        $s = DashboardStats::for(auth()->user());

        return [
            'patients' => $s->patientsToday(),
            'wait' => $s->avgWaitToday(),
            'noShow' => $s->noShowRate(),
            'booked' => $s->appointmentsToday(),
            'urls' => [
                'patients' => PatientResource::canAccess() ? PatientResource::getUrl('index') : null,
                'appointments' => AppointmentResource::canAccess() ? AppointmentResource::getUrl('index') : null,
            ],
        ];
    }
}
