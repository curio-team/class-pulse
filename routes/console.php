<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('classpulse:prune')->daily();
