<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('leads:check-sla')->everyMinute()->withoutOverlapping();
