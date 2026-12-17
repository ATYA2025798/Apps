<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Installments\InstallmentResource;
use App\Models\Installment;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** "Needs attention": unpaid installments overdue or due within 3 days, with WhatsApp reminder + pay actions. */
class DueInstallments extends TableWidget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->isOffice();
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('admin.widgets.due_soon'))
            ->query(Installment::query()->needsReminder()->with(['enrollment.student', 'enrollment.group.course'])->orderBy('due_date'))
            ->columns([
                TextColumn::make('enrollment.student.name')->label(__('admin.fields.student'))->description(fn (Installment $i) => $i->enrollment->student->phone),
                TextColumn::make('enrollment.group.course.title')->label(__('admin.fields.course'))->wrap(),
                TextColumn::make('amount_minor')->label(__('admin.fields.amount'))->state(fn (Installment $i) => $i->formattedAmount()),
                TextColumn::make('due_date')->label(__('admin.fields.due_date'))->date('Y-m-d'),
                TextColumn::make('state')->label(__('admin.fields.state'))->badge()->state(fn (Installment $i) => $i->state()),
                TextColumn::make('reminded_at')->label(__('admin.fields.reminded_at'))->since()->placeholder('—'),
            ])
            ->recordActions([InstallmentResource::remindAction(), InstallmentResource::payAction()])
            ->defaultPaginationPageOption(5);
    }
}
