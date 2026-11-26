<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('sesiones:sincronizar')->everyMinute()->withoutOverlapping();
