<?php

namespace App\Console\Commands;

use App\Services\CommunityRequestService;
use Illuminate\Console\Command;

class MaintainCommunityRequests extends Command
{
    protected $signature = 'community-requests:maintain';

    protected $description = 'Close community requests after 30 days and anonymise them after 12 months';

    public function handle(CommunityRequestService $service): int
    {
        $this->info("Closed {$service->closeExpired()}, anonymised {$service->anonymizeOld()}.");

        return self::SUCCESS;
    }
}
