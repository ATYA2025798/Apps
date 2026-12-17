<?php

namespace App\Filament\Resources\Sections;

use App\Domain\OpeningHours;
use App\Enums\SectionKind;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\Sections\Pages\ManageSections;
use App\Models\Section;
use BackedEnum;
use Closure;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Sections (men / women / mixed) and their weekly opening hours — the door rule checks them. */
class SectionResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = Section::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static ?int $navigationSort = 2;

    public const DAY_ORDER = ['sat', 'sun', 'mon', 'tue', 'wed', 'thu', 'fri'];

    protected static function labelKey(): string
    {
        return 'section';
    }

    protected static function groupKey(): string
    {
        return 'settings';
    }

    /** "06:00-14:00, 16:00-23:00" → [["06:00","14:00"],["16:00","23:00"]] (null when malformed). */
    public static function parseDay(?string $text): ?array
    {
        $text = trim((string) $text);
        if ($text === '') {
            return [];
        }
        $out = [];
        foreach (preg_split('/[,،]+/u', $text) as $part) {
            if (! preg_match('/^\s*(\d{1,2}:\d{2})\s*[-–]\s*(\d{1,2}:\d{2})\s*$/u', $part, $m)) {
                return null;
            }
            $out[] = [str_pad($m[1], 5, '0', STR_PAD_LEFT), str_pad($m[2], 5, '0', STR_PAD_LEFT)];
        }

        return OpeningHours::isValid(['sat' => $out]) ? $out : null;
    }

    public static function form(Schema $schema): Schema
    {
        $days = array_map(fn (string $day) => TextInput::make("opening_hours.$day")->label(__("admin.days.$day"))
            ->placeholder('06:00-23:00')->extraInputAttributes(['dir' => 'ltr'])
            ->formatStateUsing(fn ($state) => is_array($state) ? implode(', ', array_map(fn ($i) => $i[0].'-'.$i[1], $state)) : $state)
            ->dehydrateStateUsing(fn ($state) => self::parseDay($state) ?? [])
            ->rule(fn () => function (string $attribute, $value, Closure $fail) {
                if (self::parseDay(is_array($value) ? null : $value) === null) {
                    $fail(__('admin.messages.invalid_hours'));
                }
            }), self::DAY_ORDER);

        return $schema->columns(2)->components([
            TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(80),
            Select::make('kind')->label(__('admin.fields.kind'))->options(SectionKind::class)->required(),
            Toggle::make('is_active')->label(__('admin.fields.is_active'))->default(true),
            Fieldset::make(__('admin.fields.opening_hours'))->columns(2)->columnSpanFull()->schema([
                ...$days,
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('admin.fields.name')),
                TextColumn::make('kind')->label(__('admin.fields.kind'))->badge(),
                TextColumn::make('hours')->label(__('admin.fields.opening_hours'))->wrap()
                    ->state(fn (Section $r) => collect(self::DAY_ORDER)->map(fn ($d) => __("admin.days.$d").': '.($r->hours()->describeDay($d) ?? '—'))->implode(' · ')),
                TextColumn::make('members_count')->counts('members')->label(__('admin.resources.member.many')),
                IconColumn::make('is_active')->label(__('admin.fields.is_active'))->boolean(),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageSections::route('/')];
    }
}
