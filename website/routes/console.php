<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('orders:settle')->everyMinute()->withoutOverlapping(5);
Schedule::command('orders:settle --check')->everyTenMinutes()->withoutOverlapping(5);
Schedule::command('events:remind')->dailyAt('09:00')->withoutOverlapping(30);
Schedule::command('queue:work --stop-when-empty --max-time=50')->everyMinute()->withoutOverlapping(5);
Schedule::command('newsletter:send')->everyMinute()->withoutOverlapping(10); // selepas queue: resit pembeli didahulukan
