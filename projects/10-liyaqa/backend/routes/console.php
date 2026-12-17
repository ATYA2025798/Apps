<?php

use App\Actions\Bookings\MarkNoShows;
use Illuminate\Support\Facades\Schedule;

// Spec §3: subscription expiry is refreshed daily (00:05 gym time) + sessions + reminders.
Schedule::command('liyaqa:daily')->dailyAt('00:05')->timezone('Asia/Gaza')->withoutOverlapping();

// Spec §3: after a session starts, remaining "booked" become no_show.
Schedule::call(fn () => app(MarkNoShows::class)->handle())->everyFifteenMinutes()->name('liyaqa:no-shows')->withoutOverlapping();
