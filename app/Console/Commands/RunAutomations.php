<?php

namespace App\Console\Commands;

use App\Support\Automations\AutomationEngine;
use Illuminate\Console\Command;

/**
 * Advances every tenant's marketing automations: enrols new donors and delivers
 * any steps that have come due. Runs hourly via the scheduler.
 */
class RunAutomations extends Command
{
    protected $signature = 'automations:run';

    protected $description = 'Enrol donors and send due marketing-automation steps';

    public function handle(AutomationEngine $engine): int
    {
        tenancy()->runForMultiple(null, function () use ($engine): void {
            $engine->run();
        });

        return self::SUCCESS;
    }
}
