<?php

namespace App\Console\Commands;

use App\Services\Push\OwnerWatch;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/**
 * Sends the owners' notifications (see OwnerWatch). The scheduler runs it
 * every minute; the cPanel cron only has to run `php artisan schedule:run`.
 */
class PushNotify extends Command
{
    protected $signature = 'oppah:notify';

    protected $description = 'Send Oppah app notifications for new events';

    const LAST_RUN = 'oppah_notify_last_run';

    public function handle()
    {
        // The portal's App Notifications page shows this to prove the cron runs.
        Cache::forever(self::LAST_RUN, now()->toDateTimeString());

        foreach ((new OwnerWatch())->run() as $line) {
            $this->line($line);
        }

        return 0;
    }
}
