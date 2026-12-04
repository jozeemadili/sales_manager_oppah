<?php

namespace App\Console\Commands;

use App\Services\Push\OwnerWatch;
use Illuminate\Console\Command;

/**
 * Sends the owners' notifications (see OwnerWatch). The scheduler runs it
 * every minute; the cPanel cron only has to run `php artisan schedule:run`.
 */
class PushNotify extends Command
{
    protected $signature = 'oppah:notify';

    protected $description = 'Send Oppah app notifications for new events';

    public function handle()
    {
        foreach ((new OwnerWatch())->run() as $line) {
            $this->line($line);
        }

        return 0;
    }
}
