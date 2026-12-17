<?php

namespace App\Filament\Resources\Groups\RelationManagers;

use App\Models\Enrollment;
use App\Queries\EnrollmentProgress;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** Roster with attendance %, grade and certificate eligibility (read-only; enrollment changes live in Enrollments). */
class EnrollmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'enrollments';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.resources.enrollment.many');
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['student', 'group.course']))
            ->columns([
                TextColumn::make('student.name')->label(__('admin.fields.student'))->searchable(),
                TextColumn::make('status')->label(__('admin.fields.status'))->badge(),
                TextColumn::make('attendance')->label(__('admin.fields.attendance_pct'))->state(fn (Enrollment $e) => EnrollmentProgress::for($e)->attendancePct().'%'),
                TextColumn::make('grade')->label(__('admin.fields.grade_pct'))->state(fn (Enrollment $e) => ($g = EnrollmentProgress::for($e)->gradePct()) !== null ? $g.'%' : '—'),
                TextColumn::make('balance')->label(__('admin.fields.balance'))->state(fn (Enrollment $e) => $e->currency->format($e->balanceMinor())),
                IconColumn::make('eligible')->label(__('admin.fields.eligible'))->boolean()
                    ->state(fn (Enrollment $e) => EnrollmentProgress::for($e)->eligibility()->eligible() || $e->activeCertificate()->exists())
                    ->tooltip(fn (Enrollment $e) => implode('، ', EnrollmentProgress::for($e)->eligibility()->reasonLabels())),
            ]);
    }
}
