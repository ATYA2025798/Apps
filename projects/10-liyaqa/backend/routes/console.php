<?php

use App\Actions\Bookings\MarkNoShows;
use Illuminate\Support\Facades\Schedule;

// Spec §3: subscription expiry is refreshed daily (00:05 gym time) + sessions + reminders.
Schedule::command('liyaqa:daily')->dailyAt('00:05')->timezone('Asia/Gaza')->withoutOverlapping();

// Spec §3: after a session starts, remaining "booked" become no_show.
Schedule::call(fn () => app(MarkNoShows::class)->handle())->everyFifteenMinutes()->name('liyaqa:no-shows')->withoutOverlapping();

// Phone reminders (renewal, booked class). Before the queue below, so they leave in the same minute.
Schedule::command('liyaqa:push-reminders')->everyMinute()->withoutOverlapping(5);

// Sends queued phone notifications even where no permanent worker runs (at most a minute late).
Schedule::command('queue:work --stop-when-empty --max-time=50')->everyMinute()->withoutOverlapping(5);
