<?php

namespace App\Filament\Widgets;

use App\Enums\InstallmentState;
use App\Filament\Resources\Installments\InstallmentResource;
use App\Models\Installment;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** "Needs attention": unpaid installments overdue or due within 3 days, with WhatsApp reminder + pay actions. */
class DueInstallments extends TableWidget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = ['default' => 1, 'xl' => 8];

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
                TextColumn::make('enrollment.student.name')->label(__('admin.fields.student'))->extraAttributes(['class' => 'ui-name'])->description(fn (Installment $i) => $i->enrollment->group->course->title),
                TextColumn::make('amount_minor')->label(__('admin.fields.amount'))->state(fn (Installment $i) => $i->formattedAmount())->extraAttributes(['class' => 'ui-u']),
                TextColumn::make('due_date')->label(__('admin.fields.due_date'))->date('Y-m-d')->description(fn (Installment $i) => $i->state()->label())
                    ->color(fn (Installment $i) => $i->state() === InstallmentState::Overdue ? 'danger' : null),
                TextColumn::make('reminded_at')->label(__('admin.fields.reminded_at'))->since()->placeholder(__('admin.widgets.not_reminded')),
            ])
            ->recordActions([InstallmentResource::remindAction(), InstallmentResource::payAction()])
            ->defaultPaginationPageOption(5);
    }
}
