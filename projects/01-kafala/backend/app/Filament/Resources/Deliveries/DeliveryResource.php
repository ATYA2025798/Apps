<?php

namespace App\Filament\Resources\Deliveries;

use App\Actions\Deliveries\ReviewDelivery;
use App\Enums\DeliveryStatus;
use App\Enums\PrivacyLevel;
use App\Enums\Role;
use App\Exceptions\BusinessRuleException;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\Deliveries\Pages\ListDeliveries;
use App\Filament\Resources\Deliveries\Pages\ViewDelivery;
use App\Filament\Support\Fmt;
use App\Models\Delivery;
use App\Models\User;
use App\Support\Period;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class DeliveryResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = Delivery::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedVideoCamera;

    protected static ?int $navigationSort = 1;

    protected static function labelKey(): string
    {
        return 'delivery';
    }

    protected static function groupKey(): string
    {
        return 'deliveries';
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['sponsorship.orphan', 'sponsorship.sponsor', 'session.agent', 'video', 'shareLink']);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(3)->columnSpanFull()->schema([
                Section::make(__('admin.sections.video'))->columnSpan(2)->schema([
                    Callout::make(__('admin.messages.hidden_face_hint'))->warning()
                        ->visible(fn (Delivery $record) => $record->sponsorship->orphan->privacy_level === PrivacyLevel::HiddenFace),
                    ViewEntry::make('video')->hiddenLabel()->view('filament.delivery-video'),
                    TextEntry::make('video.duration_seconds')->label(__('admin.fields.duration'))
                        ->formatStateUsing(fn ($state) => $state ? gmdate('i:s', (int) $state) : '-')->inlineLabel(),
                ]),
                Section::make(__('admin.sections.delivery'))->columnSpan(1)->schema([
                    TextEntry::make('status')->label(__('admin.fields.status'))->badge(),
                    TextEntry::make('sponsorship.orphan.full_name')->label(__('admin.fields.orphan')),
                    TextEntry::make('sponsorship.sponsor.name')->label(__('admin.fields.sponsor')),
                    TextEntry::make('period_month')->label(__('admin.fields.period_month'))
                        ->formatStateUsing(fn (string $state) => Period::label($state)),
                    TextEntry::make('amount_ils_minor')->label(__('admin.fields.amount_ils'))
                        ->formatStateUsing(fn (Delivery $record) => Fmt::money($record->amount_ils_minor, 'ILS')),
                    TextEntry::make('session.agent.name')->label(__('admin.fields.agent')),
                    TextEntry::make('delivered_at')->label(__('admin.fields.delivered_at'))
                        ->formatStateUsing(fn (Delivery $record) => Fmt::local($record->delivered_at)),
                    TextEntry::make('location')->label(__('admin.fields.location'))->placeholder('-')
                        ->getStateUsing(fn (Delivery $record) => $record->lat ? $record->lat.', '.$record->lng : null)
                        ->url(fn (Delivery $record) => $record->lat ? "https://www.openstreetmap.org/?mlat={$record->lat}&mlon={$record->lng}#map=17/{$record->lat}/{$record->lng}" : null, true),
                    ImageEntry::make('signature')->label(__('admin.fields.signature'))
                        ->getStateUsing(fn (Delivery $record) => $record->signature_path ? route('admin.media.signature', $record) : null)
                        ->imageHeight(100)->extraImgAttributes(['style' => 'background:#fff;border-radius:8px']),
                ]),
            ]),
            Section::make(__('admin.sections.review'))->columns(3)->columnSpanFull()
                ->visible(fn (Delivery $record) => $record->reviewed_at !== null)
                ->schema([
                    TextEntry::make('reviewer.name')->label(__('admin.fields.reviewed_by')),
                    TextEntry::make('reviewed_at')->label(__('admin.fields.reviewed_at'))
                        ->formatStateUsing(fn (Delivery $record) => Fmt::local($record->reviewed_at)),
                    TextEntry::make('rejection_reason')->label(__('admin.fields.rejection_reason'))->placeholder('-'),
                ]),
            Section::make(__('admin.sections.share'))->columns(4)->columnSpanFull()
                ->visible(fn (Delivery $record) => $record->shareLink !== null)
                ->schema([
                    TextEntry::make('shareLink.url')->label(__('admin.fields.share_link'))
                        ->getStateUsing(fn (Delivery $record) => $record->shareLink?->url())->copyable()->limit(60),
                    TextEntry::make('shareLink.sent_at')->label(__('admin.fields.sent_at'))->placeholder(__('admin.messages.not_sent'))
                        ->formatStateUsing(fn (Delivery $record) => Fmt::local($record->shareLink?->sent_at)),
                    TextEntry::make('shareLink.views_count')->label(__('admin.fields.views')),
                    TextEntry::make('shareLink.first_viewed_at')->label(__('admin.fields.first_viewed_at'))->placeholder('-')
                        ->formatStateUsing(fn (Delivery $record) => Fmt::local($record->shareLink?->first_viewed_at)),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->emptyStateHeading(static::getEmptyStateHeading())->emptyStateDescription(null)
            ->defaultSort('delivered_at', 'desc')
            ->columns([
                TextColumn::make('sponsorship.orphan.full_name')->label(__('admin.fields.orphan'))->searchable()->extraAttributes(['class' => 'ui-name']),
                TextColumn::make('sponsorship.sponsor.name')->label(__('admin.fields.sponsor'))->searchable()->toggleable(),
                TextColumn::make('period_month')->label(__('admin.fields.period_month'))->sortable()
                    ->formatStateUsing(fn (string $state) => Period::label($state)),
                TextColumn::make('amount_ils_minor')->label(__('admin.fields.amount_ils'))
                    ->formatStateUsing(fn (Delivery $record) => Fmt::money($record->amount_ils_minor, 'ILS')),
                TextColumn::make('session.agent.name')->label(__('admin.fields.agent'))->toggleable(),
                TextColumn::make('delivered_at')->label(__('admin.fields.delivered_at'))->dateTime('Y-m-d')->sortable(),
                TextColumn::make('status')->label(__('admin.fields.status'))->badge(),
                TextColumn::make('shareLink.views_count')->label(__('admin.fields.views'))->placeholder('-')->toggleable(),
            ])
            ->filters([
                SelectFilter::make('period_month')->label(__('admin.fields.period_month'))
                    ->options(fn () => Delivery::query()->distinct()->orderByDesc('period_month')->pluck('period_month', 'period_month')->all()),
                TernaryFilter::make('watched')->label(__('admin.filters.watched'))->queries(
                    true: fn (Builder $q) => $q->whereHas('shareLink', fn (Builder $l) => $l->whereNotNull('first_viewed_at')),
                    false: fn (Builder $q) => $q->whereDoesntHave('shareLink', fn (Builder $l) => $l->whereNotNull('first_viewed_at')),
                ),
                SelectFilter::make('agent')->label(__('admin.fields.agent'))
                    ->options(fn () => User::role(Role::Agent->value)->pluck('name', 'id'))
                    ->query(fn (Builder $q, array $data) => $data['value'] ? $q->whereHas('session', fn ($s) => $s->where('agent_id', $data['value'])) : $q),
            ])
            ->recordActions([
                ViewAction::make()->label(fn (Delivery $record) => $record->status === DeliveryStatus::Uploaded ? __('admin.actions.review') : null),
                static::whatsappAction(),
            ]);
    }

    public static function approveAction(): Action
    {
        return Action::make('approve')->label(__('admin.actions.approve'))->color('success')->icon(Heroicon::OutlinedCheckCircle)
            ->visible(fn (Delivery $record) => auth()->user()?->can('review', $record))
            ->requiresConfirmation()
            ->action(function (Delivery $record) {
                try {
                    app(ReviewDelivery::class)->approve($record, auth()->user());
                    Notification::make()->title(__('admin.messages.approved'))->success()->send();
                } catch (BusinessRuleException $e) {
                    Notification::make()->title($e->getMessage())->danger()->send();
                }
            });
    }

    public static function rejectAction(): Action
    {
        return Action::make('reject')->label(__('admin.actions.reject'))->color('danger')->icon(Heroicon::OutlinedXCircle)
            ->visible(fn (Delivery $record) => auth()->user()?->can('reject', $record))
            ->modalDescription(fn (Delivery $record) => $record->status === DeliveryStatus::PendingUpload ? __('admin.messages.reject_without_video') : __('admin.messages.reject_hint'))
            ->schema([Textarea::make('reason')->label(__('admin.fields.rejection_reason'))->required()->maxLength(255)])
            ->action(function (Delivery $record, array $data) {
                try {
                    app(ReviewDelivery::class)->reject($record, auth()->user(), $data['reason']);
                    Notification::make()->title(__('admin.messages.rejected'))->warning()->send();
                } catch (BusinessRuleException $e) {
                    Notification::make()->title($e->getMessage())->danger()->send();
                }
            });
    }

    /** Goes through DeliveryMessageController: wa.me with the pre-filled message, and the time it was (last) sent. */
    public static function whatsappAction(): Action
    {
        return Action::make('whatsapp')->label(__('admin.actions.whatsapp'))->color('success')
            ->icon(Heroicon::OutlinedChatBubbleLeftEllipsis)
            ->visible(fn (Delivery $record) => $record->status === DeliveryStatus::Approved && $record->shareLink !== null)
            ->url(fn (Delivery $record) => route('admin.deliveries.whatsapp', $record), shouldOpenInNewTab: true);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDeliveries::route('/'),
            'view' => ViewDelivery::route('/{record}'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        $n = Delivery::query()->where('status', DeliveryStatus::Uploaded)->count();

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }
}
