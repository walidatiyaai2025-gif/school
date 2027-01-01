<?php
use Illuminate\Support\Facades\Schedule;
Schedule::command('model:prune')->daily();
// Daily-fact push: fires when a scheduled fact becomes due. The command is
// idempotent, so overlapping or repeated runs never double-send.
Schedule::command('facts:dispatch-push')->everyMinute()->withoutOverlapping();
