<?php

namespace App\Filament\Resources\Orphans\RelationManagers;

use App\Filament\Resources\Sponsorships\SponsorshipResource;
use App\Filament\Support\Fmt;
use App\Models\Sponsorship;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class SponsorshipsRelationManager extends RelationManager
{
    protected static string $relationship = 'sponsorships';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.resources.sponsorship.many');
    }

    protected static function getModelLabel(): ?string
    {
        return __('admin.resources.sponsorship.one');
    }

    protected static function getPluralModelLabel(): ?string
    {
        return __('admin.resources.sponsorship.many');
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('sponsor.name')->label(__('admin.fields.sponsor')),
                TextColumn::make('amount_minor')->label(__('admin.fields.amount'))
                    ->formatStateUsing(fn (Sponsorship $record) => Fmt::money($record->amount_minor, $record->currency)),
                TextColumn::make('frequency')->label(__('admin.fields.frequency'))->badge(),
                TextColumn::make('share_percent')->label(__('admin.fields.share_percent'))->suffix('%'),
                TextColumn::make('start_date')->label(__('admin.fields.start_date'))->date(),
                TextColumn::make('status')->label(__('admin.fields.status'))->badge(),
            ])
            ->headerActions([
                Action::make('new')->label(__('filament-actions::create.single.label', ['label' => __('admin.resources.sponsorship.one')]))
                    ->url(fn () => SponsorshipResource::getUrl('create', ['orphan' => $this->getOwnerRecord()->getKey()])),
            ])
            ->recordActions([
                Action::make('open')->label(__('filament-actions::view.single.label'))
                    ->url(fn (Sponsorship $record) => SponsorshipResource::getUrl('view', ['record' => $record])),
            ]);
    }
}
