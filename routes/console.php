<?php

use Illuminate\Support\Facades\Schedule;

/*
| Shared Hosting (z. B. netcup) hat keinen dauerhaften Queue-Worker.
| Der Scheduler (Cronjob jede Minute) arbeitet die Queue ab – z. B. Passwort-Reset-Mails.
*/
Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3')
    ->everyMinute()
    ->withoutOverlapping();
