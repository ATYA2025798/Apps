<?php

namespace App\Filament\Resources\Groups\RelationManagers;

use App\Actions\Sessions\CloseSession;
use App\Actions\Sessions\OpenSession;
use App\Enums\SessionStatus;
use App\Filament\Concerns\RuleGuard;
use App\Filament\Pages\SessionAttendance;
use App\Messaging\MessagingChannel;
use App\Models\GroupSession;
use App\Models\Student;
use App\Notifications\SessionPush;
use App\Push\FcmClient;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class SessionsRelationManager extends RelationManager
{
    protected static string $relationship = 'sessions';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.resources.session.many');
    }

    /** Editable on the view page too (trainers cannot open the edit page); policies still guard each action. */
    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('topic')->label(__('admin.fields.topic'))->maxLength(255),
            Select::make('status')->label(__('admin.fields.status'))
                ->options([SessionStatus::Scheduled->value => SessionStatus::Scheduled->label(), SessionStatus::Cancelled->value => SessionStatus::Cancelled->label()])
                ->disabled(fn (?GroupSession $record) => $record && ! in_array($record->status, [SessionStatus::Scheduled, SessionStatus::Cancelled], true)),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount(['attendances as present_count' => fn ($a) => $a->whereIn('status', ['present', 'late'])]))
            ->columns([
                TextColumn::make('number')->label(__('admin.fields.number')),
                TextColumn::make('date')->label(__('admin.fields.date'))->date('Y-m-d (l)'),
                TextColumn::make('start_time')->label(__('admin.fields.time'))->state(fn (GroupSession $s) => substr((string) $s->start_time, 0, 5).' – '.substr((string) $s->end_time, 0, 5)),
                TextColumn::make('topic')->label(__('admin.fields.topic'))->wrap()->placeholder('—'),
                TextColumn::make('present_count')->label(__('admin.fields.present')),
                TextColumn::make('status')->label(__('admin.fields.status'))->badge(),
            ])
            ->recordActions([
                Action::make('open')->label(__('admin.actions.open'))->icon(Heroicon::OutlinedPlay)->color('success')
                    ->visible(fn (GroupSession $s) => $s->status === SessionStatus::Scheduled)
                    ->authorize(fn (GroupSession $record) => auth()->user()->can('run', $record))
                    ->action(function (GroupSession $record) {
                        RuleGuard::run(fn () => app(OpenSession::class)->handle($record, auth()->user()));
                        Notification::make()->success()->title(__('academia.session.opened'))->send();
                    }),
                Action::make('live')->label(__('admin.actions.live'))->icon(Heroicon::OutlinedQrCode)->color('primary')
                    ->visible(fn (GroupSession $s) => $s->status === SessionStatus::Open)
                    ->url(fn (GroupSession $s) => route('live.show', $s), shouldOpenInNewTab: true),
                Action::make('close')->label(__('admin.actions.close'))->icon(Heroicon::OutlinedStop)->color('danger')->requiresConfirmation()
                    ->visible(fn (GroupSession $s) => $s->status === SessionStatus::Open)
                    ->authorize(fn (GroupSession $record) => auth()->user()->can('run', $record))
                    ->action(function (GroupSession $record) {
                        $n = RuleGuard::run(fn () => app(CloseSession::class)->handle($record, auth()->user()));
                        Notification::make()->success()->title(__('academia.session.closed', ['count' => $n]))->send();
                    }),
                Action::make('attendance')->label(__('admin.actions.attendance'))->icon(Heroicon::OutlinedClipboardDocumentCheck)->color('gray')
                    ->visible(fn (GroupSession $s) => in_array($s->status, [SessionStatus::Open, SessionStatus::Closed], true))
                    ->url(fn (GroupSession $s) => SessionAttendance::getUrl(['session' => $s->id])),
                EditAction::make()->authorize(fn (GroupSession $record) => auth()->user()->can('update', $record))
                    ->after(function (GroupSession $record) {
                        if (! $record->wasChanged('status')) {
                            return;
                        }
                        $cancelled = $record->status === SessionStatus::Cancelled;
                        if ($record->startsAt()->isFuture()) {
                            $record->group->ringStudents(new SessionPush($record, $cancelled ? SessionPush::CANCELLED : SessionPush::RESTORED));
                        }
                        if ($cancelled) {
                            static::notifyCancelled($record);
                        }
                    }),
            ])
            ->paginated([10, 25, 50]);
    }

    /** Not every student has the app, and a push may not arrive: the names and WhatsApp links stay on screen for the office. */
    private static function notifyCancelled(GroupSession $session): void
    {
        $students = $session->group->attendingEnrollments()->with('student')->get()->pluck('student')->filter();
        if ($students->isEmpty()) {
            return;
        }
        // Buttons, not links in the body: Filament removes the address of a link whose message has line breaks.
        $links = $students->map(function (Student $s) use ($session) {
            $url = app(MessagingChannel::class)->send($s->phone, __('academia.session.cancelled_message', [
                'name' => $s->name, 'course' => $session->group->course->title, 'date' => $session->date->format('Y/m/d'),
                'time' => substr((string) $session->start_time, 0, 5), 'academy' => config('academia.academy_name'),
            ], 'ar'));

            return Action::make('tell'.$s->id)->link()->label($s->name.' '.$s->phone)->url($url ?? 'tel:'.$s->phone, shouldOpenInNewTab: true);
        });
        Notification::make()->warning()->persistent()->title(__(FcmClient::enabled() ? 'academia.session.tell_students_push' : 'academia.session.tell_students'))->actions($links->values()->all())->send();
    }
}
