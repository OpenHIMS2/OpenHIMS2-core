<?php

namespace Database\Seeders;

use App\Services\Components\ComponentRegistry;
use App\Services\Components\ComponentScanner;
use Illuminate\Database\Seeder;

/**
 * Registers the core components and records their call sites, so a fresh
 * install opens /admin/components on a populated page rather than an empty one.
 */
class ComponentSeeder extends Seeder
{
    public function run(): void
    {
        $catalogue = app(ComponentRegistry::class)->sync();
        $scan      = app(ComponentScanner::class)->sync();

        $this->command?->info(
            "Components: {$catalogue['created']} registered, {$scan['usages']} call sites found "
                . "in {$scan['scanned']} blades."
        );
    }
}
