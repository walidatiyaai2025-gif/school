<?php

namespace App\Console\Commands;

use App\Services\DailyFactPushDispatcher;
use Illuminate\Console\Command;

class DispatchDailyFactPushCommand extends Command
{
    protected $signature = 'facts:dispatch-push';

    protected $description = 'Send the FCM push for a daily fact that has become due';

    public function handle(DailyFactPushDispatcher $dispatcher): int
    {
        $sent = $dispatcher->dispatchDue();
        $this->info("Daily fact pushes sent: {$sent}");
        return self::SUCCESS;
    }
}
