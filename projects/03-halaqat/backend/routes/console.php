<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('halaqat:refresh-due')->dailyAt('00:10')->timezone('Asia/Gaza');
