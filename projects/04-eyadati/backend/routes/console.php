<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('eyadati:housekeeping')->everyMinute()->withoutOverlapping();

// Sends queued phone notifications even where no permanent worker runs (at most a minute late).
Schedule::command('queue:work --stop-when-empty --max-time=50')->everyMinute()->withoutOverlapping(5);
