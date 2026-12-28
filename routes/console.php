<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('monitor:ping')->everyMinute()->withoutOverlapping(5);
