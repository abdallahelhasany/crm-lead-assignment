<?php

namespace App\Console\Commands;

use App\Services\SlaMonitor;
use Illuminate\Console\Command;

class CheckSlaCommand extends Command
{
    protected $signature = 'leads:check-sla';

    protected $description = 'Escalate leads whose first-contact SLA ran out, then reassign them to an eligible rep';

    public function handle(SlaMonitor $monitor): int
    {
        $result = $monitor->sweep();

        $this->info('SLA sweep finished: '.$result->summary());

        return self::SUCCESS;
    }
}
