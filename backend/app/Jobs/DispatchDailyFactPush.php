<?php

namespace App\Jobs;

use App\Services\DailyFactPushDispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class DispatchDailyFactPush implements ShouldQueue
{
    use Queueable;

    public $timeout = 300;
    public $tries = 1;

    public function handle(DailyFactPushDispatcher $dispatcher): void
    {
        $dispatcher->dispatchDue();
    }
}
