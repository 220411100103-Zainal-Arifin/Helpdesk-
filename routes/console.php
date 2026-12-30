<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('monitor:ping')->everyMinute()->withoutOverlapping(5);
Schedule::command('tickets:close-resolved')->hourly();
Schedule::command('tickets:archive')->daily();