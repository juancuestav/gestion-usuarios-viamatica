<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('sesiones:sincronizar')->everyMinute()->withoutOverlapping();
Schedule::command('usuarios:inactivar-pendientes')->everyMinute()->withoutOverlapping();
