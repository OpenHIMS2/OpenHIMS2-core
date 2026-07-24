<?php

namespace Tests\Feature;

use App\Facades\ModuleApi;
use App\Models\ApiKey;
use App\Models\ClinicVisit;
use App\Models\Institution;
use App\Models\Patient;
use App\Models\Unit;
use App\Models\UnitTemplate;
use App\Models\UnitView;
use App\Models\ViewTemplate;
use App\Services\Modules\ModuleInstaller;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\TestCase;

/**
 * The inter-module API: in-process calls, the HTTP gateway, auth and scopes,
 * and the concrete GMC-GP drug-availability flow.
 *
 * DatabaseMigrations (not RefreshDatabase): the installer runs module DDL,
 * and MySQL implicit commits would break a transaction-wrapped test.
 */
class ModuleGatewayTest extends TestCase
{
    use DatabaseMigrations;

    private Institution $institution;
    private Unit $unit;

    protected function setUp(): void
    {
        parent::setUp();

        $this->institution = Institution::create(['name' => 'Test Hospital', 'code' => 'TH']);
        $gmc = UnitTemplate::where('code', 'GMC')->first()
            ?? UnitTemplate::create(['name' => 'General Medical Clinic', 'code' => 'GMC', 'capabilities' => ['queue'], 'is_system' => true]);
        $this->unit = Unit::create(['name' => 'GMC', 'institution_id' => $this->institution->id, 'unit_template_id' => $gmc->id]);
    }

    private function makeVisit(string $status = 'visited'): ClinicVisit
    {
        $patient = Patient::create(['name' => 'Test Patient', 'gender' => 'male', 'nic' => '901234567V']);

        return ClinicVisit::create([
            'patient_id'   => $patient->id,
            'unit_id'      => $this->unit->id,
            'visit_date'   => now()->toDateString(),
            'visit_number' => 1,
            'category'     => 'opd',
            'status'       => $status,
        ]);
    }

    public function test_core_endpoints_answer_in_process(): void
    {
        $visit = $this->makeVisit();

        $result = ModuleApi::call('core', 'visits.queue', [
            'institution_id' => $this->institution->id,
        ]);

        $this->assertCount(1, $result['visits']);
        $this->assertSame($visit->id, $result['visits'][0]['id']);
        $this->assertSame('Test Patient', $result['visits'][0]['patient_name']);
    }

    public function test_mark_dispensed_flips_the_visit_once(): void
    {
        $visit = $this->makeVisit();

        $this->assertTrue(ModuleApi::call('core', 'visits.mark-dispensed', ['id' => $visit->id])['ok']);
        $this->assertSame('dispensed', $visit->fresh()->status);

        $this->assertFalse(ModuleApi::call('core', 'visits.mark-dispensed', ['id' => $visit->id])['ok']);
    }

    public function test_calling_an_absent_module_fails_soft(): void
    {
        $this->assertNull(ModuleApi::callSoft('gp', 'stock.availability', ['drug' => 'Aspirin']));
    }

    public function test_gp_stock_availability_roundtrip(): void
    {
        app(ModuleInstaller::class)->install('gp', null, force: true);
        app(ModuleInstaller::class)->enable('gp');   // installs land switched off

        $view = UnitView::create([
            'name'             => 'Pharmacist',
            'unit_id'          => $this->unit->id,
            'view_template_id' => ViewTemplate::where('code', 'gp-pharmacist')->value('id'),
        ]);

        \App\Modules\GP\Models\PharmacyStock::create([
            'unit_view_id'   => $view->id,
            'drug_name'      => 'Aspirin',
            'initial_amount' => 100,
            'remaining'      => 40,
        ]);

        $result = ModuleApi::call('gp', 'stock.availability', [
            'drug'           => 'aspirin',
            'institution_id' => $this->institution->id,
        ]);

        $this->assertTrue($result['in_stock']);
        $this->assertSame(40, $result['remaining']);
    }

    public function test_gateway_requires_a_key_and_the_endpoint_scope(): void
    {
        $this->makeVisit();

        $this->getJson("/api/modules/core/visits.queue?institution_id={$this->institution->id}")
            ->assertStatus(401);

        [, $wrongScope] = ApiKey::generate(['name' => 'No scope', 'scopes' => ['core.drugs.read']]);
        $this->withHeader('X-API-Key', $wrongScope)
            ->getJson("/api/modules/core/visits.queue?institution_id={$this->institution->id}")
            ->assertStatus(403);

        [, $goodScope] = ApiKey::generate(['name' => 'Visits reader', 'scopes' => ['core.visits.read']]);
        $this->withHeader('X-API-Key', $goodScope)
            ->getJson("/api/modules/core/visits.queue?institution_id={$this->institution->id}")
            ->assertOk()
            ->assertJsonCount(1, 'visits');

        $this->withHeader('X-API-Key', $goodScope)
            ->getJson('/api/modules/nowhere/nothing')
            ->assertStatus(404);
    }
}
