<?php

namespace App\Filament\Resources\Students;

use App\Actions\Students\ActivateAppAccount;
use App\Actions\Students\SyncLoginPhone;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Concerns\RuleGuard;
use App\Models\Student;
use App\Support\Phone;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class StudentResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = Student::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    protected static function labelKey(): string
    {
        return 'student';
    }

    protected static function groupKey(): string
    {
        return 'registration';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(255),
            TextInput::make('phone')->label(__('admin.fields.phone'))->tel()->required()->regex(Phone::ANY_REGEX)->unique(ignoreRecord: true)->extraInputAttributes(['dir' => 'ltr']),
            TextInput::make('email')->label(__('admin.fields.email'))->email()->maxLength(255),
            DatePicker::make('birth_date')->label(__('admin.fields.birth_date'))->maxDate(now()->subYears(10)),
            TextInput::make('city')->label(__('admin.fields.city'))->maxLength(255),
            Textarea::make('notes')->label(__('admin.fields.notes'))->rows(2)->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->label(__('admin.fields.name'))->searchable()->sortable(),
                TextColumn::make('phone')->label(__('admin.fields.phone'))->searchable(),
                TextColumn::make('city')->label(__('admin.fields.city'))->toggleable(),
                TextColumn::make('enrollments_count')->counts('enrollments')->label(__('admin.fields.enrollments_count'))->sortable(),
                IconColumn::make('user_id')->label(__('admin.fields.app_account'))->boolean()->state(fn (Student $s) => $s->hasAppAccount()),
            ])
            ->filters([
                TernaryFilter::make('app')->label(__('admin.fields.app_account'))
                    ->queries(true: fn (Builder $query) => $query->whereNotNull('user_id'), false: fn (Builder $query) => $query->whereNull('user_id')),
            ])
            ->recordActions([
                Action::make('activate')->label(__('admin.actions.activate_app'))->icon(Heroicon::OutlinedDevicePhoneMobile)->color('success')
                    ->authorize(fn (Student $record) => auth()->user()->can('update', $record))
                    ->requiresConfirmation()
                    ->action(function (Student $record, $livewire) {
                        $r = RuleGuard::run(fn () => app(ActivateAppAccount::class)->handle($record));
                        Notification::make()->success()->title(__('admin.actions.app_activated', ['password' => $r['password']]))->persistent()->send();
                        if ($r['link']) {
                            $livewire->js('window.open('.json_encode($r['link']).', "_blank")');
                        }
                    }),
                EditAction::make()->after(function (Student $record) {
                    if (! app(SyncLoginPhone::class)->handle($record)) {
                        Notification::make()->warning()->persistent()->title(__('academia.student.login_phone_kept', ['phone' => $record->user->phone]))->send();
                    }
                }),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageStudents::route('/')];
    }
}
