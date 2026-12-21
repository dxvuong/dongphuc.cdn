<?php

use Illuminate\Support\Facades\Schedule;

// Cần cron trên cPanel: * * * * * cd /home/USER/cdn && php artisan schedule:run >> /dev/null 2>&1
Schedule::command('cdn:cleanup')->hourly()->withoutOverlapping();
