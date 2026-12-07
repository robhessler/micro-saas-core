<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('billing:renew')->hourly()->withoutOverlapping();
