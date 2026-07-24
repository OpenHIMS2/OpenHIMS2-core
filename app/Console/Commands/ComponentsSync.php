<?php

namespace App\Console\Commands;

use App\Services\Components\ComponentRegistry;
use App\Services\Components\ComponentScanner;
use Illuminate\Console\Command;

/**
 * CLI twin of the "Rescan blades" button on /admin/components.
 *
 * Run it after adding a component to config/components.php, after installing a
 * module that ships components, or after adding a <x-ohims.* /> tag to a view.
 */
class ComponentsSync extends Command
{
    protected $signature = 'components:sync
                            {--scan-only : Rebuild the usage table without touching the catalogue}';

    protected $description = 'Sync the component catalogue and rescan the blades for call sites';

    public function handle(ComponentRegistry $registry, ComponentScanner $scanner): int
    {
        if (! $this->option('scan-only')) {
            $result = $registry->sync();

            $this->info(sprintf(
                'Catalogue: %d added, %d updated, %d removed.',
                $result['created'],
                $result['updated'],
                $result['removed'],
            ));
        }

        $scan = $scanner->sync();

        $this->info(sprintf(
            'Scanned %d blades — %d call sites recorded.',
            $scan['scanned'],
            $scan['usages'],
        ));

        // An unregistered tag is a silent no-op at render time, so surface it here.
        foreach ($scan['unknown'] as $slug) {
            $this->warn("Tag <x-ohims.{$slug} /> is used but no component declares that slug.");
        }

        if ($scan['usages'] === 0) {
            $this->line('No call sites found. Components are called as <x-ohims.{slug} /> in the clinical blades.');
        }

        return self::SUCCESS;
    }
}
