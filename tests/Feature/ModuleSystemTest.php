<?php

namespace Tests\Feature;

use App\Models\Institution;
use App\Models\Module;
use App\Models\Unit;
use App\Models\UnitTemplate;
use App\Models\UnitView;
use App\Models\User;
use App\Models\ViewTemplate;
use App\Services\Modules\ModuleInstaller;
use App\Services\Modules\ModuleRegistry;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Module lifecycle: discovery, install, disable, re-enable.
 *
 * DatabaseMigrations (not RefreshDatabase): the installer runs module DDL,
 * and MySQL implicit commits would break a transaction-wrapped test. A full
 * fresh per test keeps module tables from leaking between tests.
 */
class ModuleSystemTest extends TestCase
{
    use DatabaseMigrations;

    private function installGp(): array
    {
        return app(ModuleInstaller::class)->install('gp', null, force: true);
    }

    public function test_packages_are_discovered_as_available(): void
    {
        $all = app(ModuleRegistry::class)->all();

        foreach (['gp', 'dc', 'gi', 'ortho', 'office'] as $code) {
            $this->assertArrayHasKey($code, $all, "Package {$code} not discovered");
            $this->assertSame('available', $all[$code]['status']);
        }

        $this->assertFalse(app(ModuleRegistry::class)->enabled('gp'));
        $this->assertTrue(app(ModuleRegistry::class)->enabled('core'), 'core is always enabled');
    }

    public function test_install_registers_the_whole_module(): void
    {
        $result = $this->installGp();

        $module = Module::where('code', 'gp')->first();
        $this->assertNotNull($module);
        // A fresh install lands switched OFF; activation is an explicit step.
        $this->assertFalse($module->isEnabled());
        $this->assertSame('General Pharmacy', $module->manifest['name']);

        app(ModuleInstaller::class)->enable('gp');
        $this->assertTrue($module->fresh()->isEnabled());

        $this->assertTrue(Schema::hasTable('pharmacy_stock'));
        $this->assertTrue(Schema::hasTable('prescription_dispensings'));
        $this->assertTrue(Schema::hasTable('pharmacy_restock_logs'));

        $template = UnitTemplate::where('code', 'GP')->first();
        $this->assertNotNull($template);
        $this->assertSame($module->id, $template->module_id);
        $this->assertTrue($template->hasCapability('pharmacy_dispense'));
        $this->assertSame(3, ViewTemplate::where('module_id', $module->id)->count());

        $this->assertNotNull($result['plain_key']);
        $this->assertNotNull($module->fresh()->api_key_id);
        $this->assertSame('module', $module->apiKey->type);
        $this->assertContains('core.visits.read', $module->apiKey->scopes);

        $this->assertGreaterThan(0, $module->filesCopied()->count());
        $this->assertSame(3, $module->migrationsRan()->count());

        // Re-install is idempotent, mints no second key, and keeps the
        // module's current on/off state (it was enabled above).
        $again = app(ModuleInstaller::class)->install('gp', null, force: true);
        $this->assertNull($again['plain_key']);
        $this->assertSame(1, Module::where('code', 'gp')->count());
        $this->assertTrue(Module::where('code', 'gp')->first()->isEnabled());
    }

    public function test_disable_hides_the_module_but_keeps_everything(): void
    {
        $this->installGp();
        app(ModuleInstaller::class)->enable('gp');
        app(ModuleInstaller::class)->disable('gp');

        $this->assertFalse(app(ModuleRegistry::class)->enabled('gp'));

        $this->assertTrue(Schema::hasTable('pharmacy_stock'));
        $this->assertNotNull(UnitTemplate::where('code', 'GP')->first());
        $this->assertFalse(UnitTemplate::where('code', 'GP')->first()->isAvailable());

        app(ModuleInstaller::class)->enable('gp');
        $this->assertTrue(app(ModuleRegistry::class)->enabled('gp'));
        $this->assertTrue(UnitTemplate::where('code', 'GP')->first()->isAvailable());
    }

    public function test_a_disabled_module_view_renders_the_disabled_notice(): void
    {
        $this->installGp();
        app(ModuleInstaller::class)->enable('gp');

        $institution = Institution::create(['name' => 'Test Hospital', 'code' => 'TH']);
        $template    = UnitTemplate::where('code', 'GP')->first();
        $unit        = Unit::create(['name' => 'Pharmacy', 'institution_id' => $institution->id, 'unit_template_id' => $template->id]);
        $view        = UnitView::create(['name' => 'Pharmacist', 'unit_id' => $unit->id,
            'view_template_id' => ViewTemplate::where('code', 'gp-pharmacist')->value('id')]);

        $user = User::create([
            'name' => 'Pharm', 'email' => 'pharm@test.lk', 'password' => Hash::make('secret-pass'),
            'role' => 'user', 'institution_id' => $institution->id,
        ]);
        $user->views()->attach($view->id);

        $this->actingAs($user)->get("/clinical/{$view->id}")->assertOk();

        app(ModuleInstaller::class)->disable('gp');

        $this->actingAs($user)->get("/clinical/{$view->id}")
            ->assertStatus(403)
            ->assertSee('This module is disabled');
    }

    public function test_uninstall_reverses_the_install_and_reinstall_works(): void
    {
        $this->installGp();
        app(ModuleInstaller::class)->uninstall('gp');

        // Registry row, templates and service key gone; tables dropped.
        $this->assertNull(Module::where('code', 'gp')->first());
        $this->assertNull(UnitTemplate::where('code', 'GP')->first());
        $this->assertSame(0, ViewTemplate::where('code', 'like', 'gp-%')->count());
        $this->assertFalse(Schema::hasTable('pharmacy_stock'));
        $this->assertFalse(Schema::hasTable('prescription_dispensings'));

        // Copied files removed — the package under modules/GP is untouched.
        $this->assertFileDoesNotExist(base_path('routes/modules/gp.php'));
        $this->assertDirectoryDoesNotExist(base_path('app/Modules/GP'));
        $this->assertDirectoryDoesNotExist(base_path('resources/views/clinical/gp'));
        $this->assertFileExists(base_path('modules/GP/module.json'));

        // Back to "available", and a fresh install rebuilds everything —
        // including a brand-new service key shown once.
        $this->assertSame('available', app(ModuleRegistry::class)->all()['gp']['status']);

        $result = $this->installGp();
        $this->assertNotNull($result['plain_key']);
        $this->assertTrue(Schema::hasTable('pharmacy_stock'));
        $this->assertNotNull(UnitTemplate::where('code', 'GP')->first());
        $this->assertFileExists(base_path('routes/modules/gp.php'));
    }

    public function test_uninstall_removes_the_units_built_on_the_template(): void
    {
        $this->installGp();

        $institution = Institution::create(['name' => 'Test Hospital', 'code' => 'TH']);
        $unit        = Unit::create([
            'name'             => 'Pharmacy',
            'institution_id'   => $institution->id,
            'unit_template_id' => UnitTemplate::where('code', 'GP')->value('id'),
        ]);
        $view = UnitView::create([
            'name'             => 'Pharmacist',
            'unit_id'          => $unit->id,
            'view_template_id' => ViewTemplate::where('code', 'gp-pharmacist')->value('id'),
        ]);

        app(ModuleInstaller::class)->uninstall('gp');

        // The module, its template AND the instances built on it are gone;
        // the institution (core) stays.
        $this->assertNull(Module::where('code', 'gp')->first());
        $this->assertNull(Unit::find($unit->id));
        $this->assertNull(UnitView::find($view->id));
        $this->assertNotNull(Institution::find($institution->id));
        $this->assertFalse(Schema::hasTable('pharmacy_stock'));
    }
}
