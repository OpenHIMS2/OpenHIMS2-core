<?php

namespace Database\Seeders;

use App\Models\TerminologyCategory;
use App\Models\TerminologyTerm;
use Illuminate\Database\Seeder;

/**
 * Base for the seeders that fill a terminology box with terms and their standard
 * codings.
 *
 * Two rules hold everywhere below, and they are the reason this is a base class
 * rather than six copies of the same loop:
 *
 *  1. A code is only written if the box is bound to the system it came from.
 *     Seeding an ICD-10-CM code into a box an admin has rebound to LOINC would
 *     produce a mapping that claims to be LOINC and is not — a lie that travels
 *     out over FHIR. The seeder refuses and says so.
 *
 *  2. A term with no code still seeds. Uncoded is a legitimate state here (see
 *     HasConceptMappings): "Soft, non-tender abdomen" has no ICD-10-CM code
 *     because ICD-10-CM codes disease, not health. It is flagged uncoded in the
 *     admin UI and exported as FHIR `text` with no `coding`, which says exactly
 *     what is true — this was written down, nobody has said what it means.
 */
abstract class CodedTerminologySeeder extends Seeder
{
    /**
     * Seed one box.
     *
     * @param  string  $category  terminology box slug
     * @param  string  $system    the code system the codes below belong to
     * @param  array<int, array{0: string, 1: ?string, 2: ?string}>  $terms  [term, code|null, official display|null]
     */
    protected function seedBox(string $category, string $system, array $terms): void
    {
        $box = TerminologyCategory::where('slug', $category)->first();

        if (! $box) {
            $this->command->error("Terminology box '{$category}' does not exist — run TerminologyCategorySeeder first.");

            return;
        }

        if ($box->code_system !== $system) {
            $this->command->error(
                "'{$box->name}' is bound to " . ($box->code_system ?? 'no code system')
                . ", not {$system} — skipping rather than filing codes under the wrong system."
            );

            return;
        }

        $coded = 0;

        foreach ($terms as [$term, $code, $display]) {
            $model = TerminologyTerm::firstOrCreate([
                'category' => $category,
                'term'     => $term,
            ]);

            if ($code !== null) {
                $model->addMapping($system, $code, $display);
                $coded++;
            }
        }

        $uncoded = count($terms) - $coded;

        $this->command->info(sprintf(
            '%s: %d terms (%d coded to %s%s).',
            $box->name,
            count($terms),
            $coded,
            $box->codeSystemLabel(),
            $uncoded ? ", {$uncoded} left uncoded" : ''
        ));
    }
}
