<?php

namespace Tests\Feature;

use App\Models\ApiKey;
use App\Models\ClinicVisit;
use App\Models\DrugName;
use App\Models\Institution;
use App\Models\Patient;
use App\Models\PatientAllergy;
use App\Models\TerminologyTerm;
use App\Models\Unit;
use App\Models\UnitTemplate;
use App\Models\VisitDrug;
use App\Models\VisitNote;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FhirApiTest extends TestCase
{
    use RefreshDatabase;

    private Patient $patient;
    private ClinicVisit $visit;
    private string $key;

    protected function setUp(): void
    {
        parent::setUp();

        $institution = Institution::create(['name' => 'Test Hospital']);
        $template    = UnitTemplate::create(['name' => 'General Medical Clinic', 'code' => 'GMC']);
        $unit        = Unit::create([
            'name' => 'Test Clinic', 'institution_id' => $institution->id, 'unit_template_id' => $template->id,
        ]);

        $drug = DrugName::create(['name' => 'Metformin']);
        $drug->addMapping('rxnorm', '6809', 'metformin');

        $term = TerminologyTerm::create(['category' => 'past_medical_history', 'term' => 'Bronchial Asthma']);
        $term->addMapping('icd10cm', 'J45.909', 'Unspecified asthma, uncomplicated');

        $this->patient = Patient::create([
            'name' => 'Test Patient', 'dob' => '1985-04-12', 'gender' => 'Male',
            'nic'  => '198512345678', 'phn' => 'PHN001',
        ]);

        PatientAllergy::create(['patient_id' => $this->patient->id, 'allergen' => 'Penicillin']);

        $this->visit = ClinicVisit::create([
            'patient_id' => $this->patient->id, 'unit_id' => $unit->id, 'institution_id' => $institution->id,
            'visit_date' => '2026-07-01', 'status' => 'visited', 'visit_number' => 1,
            'queue_session' => 1, 'category' => 'new_clinic_visit', 'height' => 172, 'weight' => 78.5,
        ]);

        VisitNote::create([
            'visit_id'             => $this->visit->id,
            'past_medical_history' => ['Bronchial Asthma'],
        ]);

        VisitDrug::create([
            'visit_id' => $this->visit->id, 'section' => 'clinic', 'type' => 'Oral',
            'name' => 'Metformin', 'dose' => '500', 'unit' => 'mg', 'frequency' => 'bd', 'duration' => '30 days',
        ]);

        [, $this->key] = ApiKey::generate([
            'name' => 'Test key', 'scopes' => array_keys(ApiKey::SCOPES),
        ]);
    }

    private function auth(?string $key = null): array
    {
        return ['Authorization' => 'Bearer ' . ($key ?? $this->key)];
    }

    // ── Discovery ────────────────────────────────────────────────────────────

    public function test_the_capability_statement_is_public(): void
    {
        // A client must be able to discover the server before it holds a key.
        $this->getJson('/fhir/metadata')
            ->assertOk()
            ->assertJsonPath('resourceType', 'CapabilityStatement')
            ->assertJsonPath('fhirVersion', '4.0.1');
    }

    // ── Authentication ───────────────────────────────────────────────────────

    public function test_a_request_without_a_key_is_refused(): void
    {
        $this->getJson('/fhir/Patient')
            ->assertStatus(401)
            ->assertJsonPath('resourceType', 'OperationOutcome');
    }

    public function test_an_unknown_key_is_refused(): void
    {
        $this->getJson('/fhir/Patient', $this->auth('ohims_aaaaaaaa_nonsense'))
            ->assertStatus(401);
    }

    public function test_a_revoked_key_is_refused(): void
    {
        [$key, $plain] = ApiKey::generate(['name' => 'Doomed', 'scopes' => ['patient.read']]);
        $key->update(['revoked_at' => now()]);

        $this->getJson('/fhir/Patient', $this->auth($plain))->assertStatus(401);
    }

    public function test_an_expired_key_is_refused(): void
    {
        [, $plain] = ApiKey::generate([
            'name' => 'Stale', 'scopes' => ['patient.read'], 'expires_at' => now()->subDay(),
        ]);

        $this->getJson('/fhir/Patient', $this->auth($plain))->assertStatus(401);
    }

    public function test_a_key_without_the_scope_is_refused(): void
    {
        [, $plain] = ApiKey::generate(['name' => 'Narrow', 'scopes' => ['patient.read']]);

        // Holding patient.read must not imply reading their conditions.
        $this->getJson("/fhir/Condition?patient={$this->patient->id}", $this->auth($plain))
            ->assertStatus(403)
            ->assertJsonPath('issue.0.code', 'forbidden');
    }

    public function test_using_a_key_records_when_it_was_last_used(): void
    {
        [$key, $plain] = ApiKey::generate(['name' => 'Tracked', 'scopes' => ['patient.read']]);

        $this->assertNull($key->last_used_at);

        $this->getJson('/fhir/Patient', $this->auth($plain))->assertOk();

        $this->assertNotNull($key->fresh()->last_used_at);
    }

    public function test_only_a_hash_of_the_key_is_stored(): void
    {
        [$key, $plain] = ApiKey::generate(['name' => 'Secret', 'scopes' => ['patient.read']]);

        // A stolen database must not yield working credentials.
        $this->assertNotSame($plain, $key->key_hash);
        $this->assertDatabaseMissing('api_keys', ['key_hash' => $plain]);
        $this->assertSame($key->id, ApiKey::findByPlaintext($plain)->id);
    }

    // ── Patient ──────────────────────────────────────────────────────────────

    public function test_a_patient_can_be_found_by_nic(): void
    {
        $this->getJson('/fhir/Patient?identifier=198512345678', $this->auth())
            ->assertOk()
            ->assertJsonPath('resourceType', 'Bundle')
            ->assertJsonPath('total', 1)
            ->assertJsonPath('entry.0.resource.name.0.text', 'Test Patient')
            ->assertJsonPath('entry.0.resource.gender', 'male')
            ->assertJsonPath('entry.0.resource.birthDate', '1985-04-12');
    }

    public function test_an_unknown_patient_returns_an_operation_outcome(): void
    {
        $this->getJson('/fhir/Patient/99999', $this->auth())
            ->assertStatus(404)
            ->assertJsonPath('resourceType', 'OperationOutcome');
    }

    // ── Codings survive the trip ─────────────────────────────────────────────

    public function test_a_prescription_carries_its_rxnorm_code(): void
    {
        $this->getJson("/fhir/MedicationRequest?patient={$this->patient->id}", $this->auth())
            ->assertOk()
            ->assertJsonPath('entry.0.resource.medicationCodeableConcept.coding.0.system', 'http://www.nlm.nih.gov/research/umls/rxnorm')
            ->assertJsonPath('entry.0.resource.medicationCodeableConcept.coding.0.code', '6809')
            ->assertJsonPath('entry.0.resource.medicationCodeableConcept.text', 'Metformin');
    }

    public function test_a_condition_carries_its_icd10_code(): void
    {
        $this->getJson("/fhir/Condition?patient={$this->patient->id}", $this->auth())
            ->assertOk()
            ->assertJsonPath('entry.0.resource.code.coding.0.system', 'http://hl7.org/fhir/sid/icd-10-cm')
            ->assertJsonPath('entry.0.resource.code.coding.0.code', 'J45.909');
    }

    public function test_an_unmapped_concept_is_returned_as_text_without_a_coding(): void
    {
        DrugName::create(['name' => 'Ayurvedic Paste']);   // deliberately unmapped

        VisitDrug::create([
            'visit_id' => $this->visit->id, 'section' => 'clinic', 'type' => 'Oral',
            'name' => 'Ayurvedic Paste', 'dose' => '1', 'unit' => 'item', 'frequency' => 'nocte',
        ]);

        $body = $this->getJson("/fhir/MedicationRequest?patient={$this->patient->id}", $this->auth())
            ->assertOk()
            ->json();

        $unmapped = collect($body['entry'])
            ->pluck('resource.medicationCodeableConcept')
            ->firstWhere('text', 'Ayurvedic Paste');

        // Honest, not broken: "this is what was written, nobody has said what it means".
        $this->assertSame('Ayurvedic Paste', $unmapped['text']);
        $this->assertArrayNotHasKey('coding', $unmapped);
    }

    public function test_vitals_carry_static_loinc_codes(): void
    {
        $codes = collect($this->getJson("/fhir/Observation?patient={$this->patient->id}", $this->auth())
            ->assertOk()
            ->json('entry'))
            ->pluck('resource.code.coding.0.code');

        $this->assertContains('8302-2', $codes);    // body height
        $this->assertContains('29463-7', $codes);   // body weight
    }

    // ── $everything ──────────────────────────────────────────────────────────

    public function test_everything_returns_the_whole_record_in_one_bundle(): void
    {
        $types = collect($this->getJson("/fhir/Patient/{$this->patient->id}/\$everything", $this->auth())
            ->assertOk()
            ->assertJsonPath('resourceType', 'Bundle')
            ->json('entry'))
            ->pluck('resource.resourceType')
            ->unique();

        foreach (['Patient', 'Encounter', 'Condition', 'Observation', 'MedicationRequest', 'AllergyIntolerance'] as $type) {
            $this->assertContains($type, $types, "\$everything omitted {$type}");
        }
    }

    // ── Search contracts ─────────────────────────────────────────────────────

    public function test_condition_search_demands_a_patient(): void
    {
        // Conditions are derived from visit notes, so an unscoped search would
        // have to walk every note in the system.
        $this->getJson('/fhir/Condition', $this->auth())
            ->assertStatus(400)
            ->assertJsonPath('issue.0.code', 'required');
    }

    public function test_a_drug_can_be_resolved_from_its_rxnorm_code(): void
    {
        // The reverse lookup an importer needs: "which of your drugs is 6809?"
        $this->getJson('/fhir/Medication?code=6809', $this->auth())
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('entry.0.resource.code.text', 'Metformin');
    }

    public function test_a_search_is_paged_and_reports_the_true_total(): void
    {
        foreach (range(1, 5) as $i) {
            Patient::create(['name' => "Extra {$i}", 'gender' => 'Female']);
        }

        $body = $this->getJson('/fhir/Patient?_count=2', $this->auth())->assertOk()->json();

        // total is every match, not the size of this page — a client needs it to
        // know whether to keep paging.
        $this->assertSame(6, $body['total']);
        $this->assertCount(2, $body['entry']);
        $this->assertNotNull(collect($body['link'])->firstWhere('relation', 'next'));
    }
}
