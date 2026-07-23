<?php

use App\Models\TerminologyCategory;
use Illuminate\Database\Migrations\Migration;

/**
 * Binds the boxes that were left as free text — surgical history, menstrual
 * history and the examination findings — to the code systems they can now be
 * coded against.
 *
 * Only boxes still unbound are touched: an admin who has deliberately rebound
 * (or unbound) a box outranks a default, and silently overwriting that choice
 * would recode their terms under a system they did not pick.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (config('terminology.category_defaults') as $slug => $system) {
            TerminologyCategory::where('slug', $slug)
                ->whereNull('code_system')
                ->update(['code_system' => $system]);
        }
    }

    public function down(): void
    {
        // The boxes added here were free text before; put them back that way and
        // drop the codings that only exist because they were bound.
        $slugs = [
            'past_surgical_history', 'menstrual_history', 'general_looking',
            'cardiology_findings', 'respiratory_findings', 'abdominal_findings',
            'neurological_findings', 'dermatological_findings',
        ];

        TerminologyCategory::whereIn('slug', $slugs)->update(['code_system' => null]);
    }
};
