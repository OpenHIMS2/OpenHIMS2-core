<?php

namespace App\Console\Commands;

use App\Services\Modules\ModuleInstaller;
use Illuminate\Console\Command;

/**
 * CLI twin of the admin panel's Install button — same installer, same result.
 *
 *   php artisan module:install gp
 *   php artisan module:install ortho --force   (re-copy files of an installed module)
 */
class ModuleInstall extends Command
{
    protected $signature = 'module:install {code : Module code (gp, dc, gi, ortho, office)} {--force : Reinstall / re-copy files if already installed} {--enable : Also enable the module right after installing}';

    protected $description = 'Install a module package (switched off): copy its files, run its migrations, register its templates and issue its service API key';

    public function handle(ModuleInstaller $installer): int
    {
        try {
            $result = $installer->install($this->argument('code'), null, (bool) $this->option('force'));

            if ($this->option('enable')) {
                $installer->enable($this->argument('code'));
                $result['module']->refresh();
            }
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("Module '{$result['module']->name}' installed" . ($result['module']->isEnabled() ? ' and enabled.' : '.'));
        $this->line("  files copied:   {$result['copied']}");
        $this->line('  migrations run: ' . count($result['migrations']));

        if (! $result['module']->isEnabled()) {
            $this->comment('  The module is switched OFF. Enable it from /admin/modules or re-run with --enable.');
        }

        if ($result['plain_key']) {
            $this->newLine();
            $this->warn('Service API key (shown once, only a hash is stored):');
            $this->line('  ' . $result['plain_key']);
        }

        return self::SUCCESS;
    }
}
