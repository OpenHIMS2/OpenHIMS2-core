<?php

namespace App\Console\Commands;

use App\Services\Modules\ModuleInstaller;
use Illuminate\Console\Command;

/**
 * CLI twin of the admin panel's Uninstall button — rolls back the module's
 * migrations (its tables and data are destroyed), deletes its copied files
 * and removes every registration. The package stays on disk for reinstall.
 *
 *   php artisan module:uninstall gp
 */
class ModuleUninstall extends Command
{
    protected $signature = 'module:uninstall {code : Module code (gp, dc, gi, ortho, office)} {--force : Skip the confirmation prompt}';

    protected $description = 'Uninstall a module: roll back its migrations (drops its tables), delete its copied files and deregister it';

    public function handle(ModuleInstaller $installer): int
    {
        $code = $this->argument('code');

        if (! $this->option('force') && ! $this->confirm(
            "Uninstalling '{$code}' DROPS its database tables (data is lost), deletes its copied files, "
            . 'and removes every unit built on its template (with their views and queue records). Continue?'
        )) {
            $this->info('Aborted. Nothing was changed.');

            return self::SUCCESS;
        }

        try {
            $module = $installer->uninstall($code);
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("Module '{$module->name}' uninstalled. Its package remains in modules/ for reinstalling.");

        return self::SUCCESS;
    }
}
