<?php

namespace Tests\Feature;

use App\Models\DrugName;
use App\Models\RxNormConcept;
use App\Models\TerminologyCategory;
use App\Models\TerminologyTerm;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ConceptMappingTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);

        TerminologyCategory::create([
            'slug' => 'working_diagnosis', 'name' => 'Working Diagnosis',
            'code_system' => 'icd10cm', 'is_system' => true, 'sort_order' => 1,
        ]);

        TerminologyCategory::create([
            'slug' => 'general_instructions', 'name' => 'General Instructions',
            'code_system' => null, 'is_system' => true, 'sort_order' => 2,
        ]);

        // No test should reach a terminology server.
        Http::preventStrayRequests();
    }

    public function test_a_drug_saved_with_an_rxnorm_code_is_mapped(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.drugs.store'), [
                'name'           => 'Metformin',
                'rxnorm_code'    => '6809',
                'rxnorm_display' => 'metformin',
            ])
            ->assertRedirect();

        $drug = DrugName::with('mappings')->firstWhere('name', 'Metformin');

        $this->assertTrue($drug->isCoded());
        $this->assertSame('6809', $drug->rxnorm()->code);
        $this->assertSame('rxnorm', $drug->rxnorm()->system);
    }

    public function test_a_drug_can_be_saved_without_a_code(): void
    {
        // The terminology server may be unreachable, or the drug may have no
        // RxNorm concept at all. Neither may block the admin.
        $this->actingAs($this->admin)
            ->post(route('admin.drugs.store'), ['name' => 'Ayurvedic Paste'])
            ->assertRedirect();

        $drug = DrugName::with('mappings')->firstWhere('name', 'Ayurvedic Paste');

        $this->assertFalse($drug->isCoded());
    }

    public function test_an_uncoded_drug_can_be_mapped_afterwards(): void
    {
        $drug = DrugName::create(['name' => 'Aspirin']);

        $this->actingAs($this->admin)
            ->postJson(route('admin.drugs.mapping.store', $drug), [
                'rxnorm_code'    => '1191',
                'rxnorm_display' => 'aspirin',
            ])
            ->assertOk();

        $this->assertSame('1191', $drug->fresh()->load('mappings')->rxnorm()->code);
    }

    public function test_remapping_a_drug_leaves_exactly_one_primary_coding(): void
    {
        $drug = DrugName::create(['name' => 'Paracetamol']);
        $drug->addMapping('rxnorm', '111', 'wrong');
        $drug->addMapping('rxnorm', '161', 'acetaminophen');

        $drug->load('mappings');

        // Both codings are kept for audit, but only the newest is authoritative —
        // an ambiguous mapping is worse than none for a downstream system.
        $this->assertCount(1, $drug->mappings->where('is_primary', true));
        $this->assertSame('161', $drug->rxnorm()->code);
    }

    public function test_a_term_in_a_coded_box_stores_its_icd10_code(): void
    {
        $this->actingAs($this->admin)
            ->postJson(route('admin.terminology.store'), [
                'category' => 'working_diagnosis',
                'term'     => 'Bronchial Asthma',
                'code'     => 'J45.909',
                'display'  => 'Unspecified asthma, uncomplicated',
            ])
            ->assertOk();

        $term = TerminologyTerm::with('mappings')->firstWhere('term', 'Bronchial Asthma');

        $this->assertSame('icd10cm', $term->mappings->first()->system);
        $this->assertSame('J45.909', $term->mappings->first()->code);
    }

    public function test_a_code_posted_to_a_free_text_box_is_refused(): void
    {
        // Nothing stops a caller posting a code at a box with no bound system;
        // the server must not staple it on regardless.
        $this->actingAs($this->admin)
            ->postJson(route('admin.terminology.store'), [
                'category' => 'general_instructions',
                'term'     => 'Rest at home',
                'code'     => 'BOGUS',
                'display'  => 'nonsense',
            ])
            ->assertOk();

        $term = TerminologyTerm::with('mappings')->firstWhere('term', 'Rest at home');

        $this->assertFalse($term->isCoded());
    }

    public function test_deleting_a_concept_deletes_its_codings(): void
    {
        $drug = DrugName::create(['name' => 'Ibuprofen']);
        $drug->addMapping('rxnorm', '5640', 'ibuprofen');

        $drug->delete();

        // A polymorphic relation has no FK, so nothing cascades for us. If these
        // survive, the next drug to take this id silently inherits them.
        $this->assertDatabaseCount('concept_mappings', 0);
    }

    public function test_a_mapping_exports_as_a_fhir_codeable_concept(): void
    {
        $drug = DrugName::create(['name' => 'Metformin']);
        $drug->addMapping('rxnorm', '6809', 'metformin');

        $this->assertSame([
            'coding' => [[
                'system'  => 'http://www.nlm.nih.gov/research/umls/rxnorm',
                'code'    => '6809',
                'display' => 'metformin',
            ]],
            'text' => 'Metformin',
        ], $drug->load('mappings')->toCodeableConcept());
    }

    public function test_rxnorm_search_matches_prefixes_first(): void
    {
        RxNormConcept::insert([
            ['rxcui' => '1', 'name' => 'metformin',               'tty' => 'IN'],
            ['rxcui' => '2', 'name' => 'metformin hydrochloride', 'tty' => 'PIN'],
            ['rxcui' => '3', 'name' => 'saxagliptin and metformin', 'tty' => 'MIN'],
        ]);

        $results = $this->app->make(\App\Services\Terminology\RxNormLookup::class)->search('metformin');

        $this->assertSame('metformin', $results[0]['display']);
        $this->assertSame('metformin hydrochloride', $results[1]['display']);
        // The contains-match still appears, but below the prefix matches.
        $this->assertSame('saxagliptin and metformin', $results[2]['display']);
    }

    public function test_a_terminology_server_outage_does_not_break_the_lookup(): void
    {
        Http::fake(['clinicaltables.nlm.nih.gov/*' => Http::response('', 500)]);

        $this->actingAs($this->admin)
            ->getJson(route('admin.terminology.code-search', ['category' => 'working_diagnosis', 'q' => 'asthma']))
            ->assertOk()
            ->assertJson(['results' => []]);
    }

    public function test_a_free_text_box_reports_no_code_system(): void
    {
        $this->actingAs($this->admin)
            ->getJson(route('admin.terminology.code-search', ['category' => 'general_instructions', 'q' => 'rest']))
            ->assertOk()
            ->assertJson(['system' => null, 'results' => []]);
    }
}
