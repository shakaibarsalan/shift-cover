<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('cover:check')->everyFiveMinutes()->withoutOverlapping()->onOneServer();
