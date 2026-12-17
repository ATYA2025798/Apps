<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Members\MemberResource;
use App\Filament\Support\Fmt;
use App\Filament\Support\SubscriptionActions;
use App\Models\Subscription;
use App\Queries\GymStats;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** Spec §5 + §8: "تنتهي خلال 7 أيام" with a WhatsApp button (wa.me + ready Arabic text). */
class ExpiringSoon extends TableWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('admin.widgets.expiring'))
            ->query(GymStats::expiringSoon()->with(['member', 'plan', 'payments'])->orderBy('end_date'))
            ->paginated([5, 10, 25])
            ->emptyStateHeading(__('admin.widgets.empty'))
            ->recordUrl(fn (Subscription $r) => $r->member ? MemberResource::getUrl('edit', ['record' => $r->member]) : null)
            ->columns([
                TextColumn::make('member.name')->label(__('admin.fields.member'))->description(fn (Subscription $r) => $r->member?->phone),
                TextColumn::make('plan.name')->label(__('admin.fields.plan')),
                TextColumn::make('end_date')->label(__('admin.fields.end_date')),
                TextColumn::make('days_left')->label(__('admin.fields.days_left'))->badge()
                    ->state(fn (Subscription $r) => $r->daysLeft())->color(fn ($state) => $state <= 3 ? 'danger' : 'warning'),
                TextColumn::make('reminded_at')->label(__('admin.fields.reminded_at'))->formatStateUsing(fn (Subscription $r) => Fmt::local($r->reminded_at))->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([SubscriptionActions::whatsapp(), SubscriptionActions::subscribe()]);
    }
}
