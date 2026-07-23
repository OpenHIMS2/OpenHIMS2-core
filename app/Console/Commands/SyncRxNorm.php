<?php

namespace App\Console\Commands;

use App\Services\Terminology\RxNormLookup;
use Illuminate\Console\Command;

class SyncRxNorm extends Command
{
    protected $signature = 'rxnorm:sync';

    protected $description = 'Mirror the RxNorm concept list from RxNav so drug coding works offline';

    public function handle(RxNormLookup $rxnorm): int
    {
        $this->info('Fetching concepts from RxNav…');

        try {
            $count = $rxnorm->sync();
        } catch (\Throwable $e) {
            $this->error('Sync failed: ' . $e->getMessage());
            $this->line('The existing mirror (if any) was left untouched.');

            return self::FAILURE;
        }

        $this->info("Mirrored {$count} RxNorm concepts.");

        return self::SUCCESS;
    }
}
