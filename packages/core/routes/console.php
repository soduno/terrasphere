<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schedule;

// TerraSphere console commands can be registered here.

// Resets expired demo windows even when nobody visits the admin. Needs the
// scheduler (`php artisan schedule:work` or cron); the command is a no-op
// unless DEMO_LOGIN=true.
Schedule::command('terrasphere:demo-reset')->everyFiveMinutes();
