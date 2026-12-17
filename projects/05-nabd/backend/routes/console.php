<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('nabd:tick')->everyMinute()->withoutOverlapping();
