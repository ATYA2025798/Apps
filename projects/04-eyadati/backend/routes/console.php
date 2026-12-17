<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('eyadati:housekeeping')->everyMinute()->withoutOverlapping();
