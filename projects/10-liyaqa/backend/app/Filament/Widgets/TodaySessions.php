<?php

namespace App\Filament\Widgets;

use App\Enums\BookingStatus;
use App\Models\ClassSession;
use App\Support\Clock;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** Spec §5 Dashboard "حجوزات اليوم": today's sessions with booked seats. */
class TodaySessions extends TableWidget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('admin.widgets.today_sessions'))
            ->query(ClassSession::query()->with(['gymClass.trainer.user', 'gymClass.section'])
                ->withCount(['bookings as booked_count' => fn ($q) => $q->where('status', '!=', BookingStatus::Cancelled->value)])
                ->whereBetween('starts_at', Clock::dayRange(Clock::today()))->orderBy('starts_at'))
            ->paginated(false)
            ->emptyStateHeading(__('admin.widgets.empty'))
            ->columns([
                TextColumn::make('starts_at')->label(__('admin.fields.start_time'))->formatStateUsing(fn (ClassSession $r) => Clock::local($r->starts_at)->format('H:i')),
                TextColumn::make('gymClass.name')->label(__('admin.fields.name')),
                TextColumn::make('gymClass.section.name')->label(__('admin.fields.section'))->badge()->color('gray'),
                TextColumn::make('gymClass.trainer.user.name')->label(__('admin.fields.trainer')),
                TextColumn::make('booked_count')->label(__('admin.fields.booked'))
                    ->formatStateUsing(fn (ClassSession $r) => $r->booked_count.' / '.$r->capacity)
                    ->badge()->color(fn (ClassSession $r) => $r->is_cancelled ? 'gray' : ($r->booked_count >= $r->capacity ? 'danger' : 'success')),
            ]);
    }
}
