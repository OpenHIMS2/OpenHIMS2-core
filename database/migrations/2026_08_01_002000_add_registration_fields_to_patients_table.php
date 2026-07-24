<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Brings an already-migrated database up to the FHIR-aligned patient record.
 *
 * The canonical definition lives in the create migration, per this project's
 * one-create-per-table convention — but editing a create migration only reaches
 * a database that is rebuilt from scratch, and a deployment with real patients
 * in it cannot be. So every step here is guarded and this migration is a no-op
 * on a fresh install, where the create already made the columns.
 */
return new class extends Migration
{
    /** @var array<string, callable(Blueprint): void> */
    private function columns(): array
    {
        return [
            'family_name'           => fn (Blueprint $t) => $t->string('family_name')->nullable()->after('name'),
            'given_name'            => fn (Blueprint $t) => $t->string('given_name')->nullable()->after('family_name'),
            'passport_no'           => fn (Blueprint $t) => $t->string('passport_no')->nullable()->after('nic'),
            'phone_home'            => fn (Blueprint $t) => $t->string('phone_home')->nullable()->after('mobile'),
            'email'                 => fn (Blueprint $t) => $t->string('email')->nullable()->after('phone_home'),
            'address_city'          => fn (Blueprint $t) => $t->string('address_city')->nullable()->after('address'),
            'address_district'      => fn (Blueprint $t) => $t->string('address_district')->nullable()->after('address_city'),
            'address_postal_code'   => fn (Blueprint $t) => $t->string('address_postal_code', 20)->nullable()->after('address_district'),
            'address_country'       => fn (Blueprint $t) => $t->char('address_country', 2)->nullable()->default('LK')->after('address_postal_code'),
            'marital_status'        => fn (Blueprint $t) => $t->string('marital_status', 8)->nullable()->after('address_country'),
            'preferred_language'    => fn (Blueprint $t) => $t->string('preferred_language', 8)->nullable()->after('marital_status'),
            'deceased_date'         => fn (Blueprint $t) => $t->date('deceased_date')->nullable()->after('preferred_language'),
            'guardian_name'         => fn (Blueprint $t) => $t->string('guardian_name')->nullable()->after('deceased_date'),
            'guardian_relationship' => fn (Blueprint $t) => $t->string('guardian_relationship', 16)->nullable()->after('guardian_name'),
            'registered_at'         => fn (Blueprint $t) => $t->timestamp('registered_at')->nullable(),
        ];
    }

    public function up(): void
    {
        $add = array_filter(
            $this->columns(),
            fn ($_, $column) => ! Schema::hasColumn('patients', $column),
            ARRAY_FILTER_USE_BOTH
        );

        if ($add) {
            Schema::table('patients', function (Blueprint $table) use ($add) {
                foreach ($add as $definition) {
                    $definition($table);
                }
            });
        }

        // Foreign keys are added separately — constrained() on an existing table
        // fails if the column is already there from a partial earlier run.
        Schema::table('patients', function (Blueprint $table) {
            if (! Schema::hasColumn('patients', 'institution_id')) {
                $table->foreignId('institution_id')->nullable()->constrained('institutions')->nullOnDelete();
            }
            if (! Schema::hasColumn('patients', 'registered_unit_id')) {
                $table->foreignId('registered_unit_id')->nullable()->constrained('units')->nullOnDelete();
            }
            if (! Schema::hasColumn('patients', 'registered_by')) {
                $table->foreignId('registered_by')->nullable()->constrained('users')->nullOnDelete();
            }
        });

        // FHIR's administrative-gender value set includes `unknown`, and it is
        // not the same as a blank: it records that the question was asked and
        // not answered. Raw SQL because doctrine/dbal is not installed.
        if (Schema::hasColumn('patients', 'gender')) {
            DB::statement("ALTER TABLE `patients` MODIFY `gender` ENUM('male','female','other','unknown') NOT NULL");
        }

        // Existing rows were all registered before this column existed; their
        // creation timestamp is the closest true answer available.
        DB::table('patients')->whereNull('registered_at')->update([
            'registered_at' => DB::raw('created_at'),
        ]);
    }

    public function down(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            foreach (['institution_id', 'registered_unit_id', 'registered_by'] as $fk) {
                if (Schema::hasColumn('patients', $fk)) {
                    $table->dropConstrainedForeignId($fk);
                }
            }

            $drop = array_values(array_filter(
                array_keys($this->columns()),
                fn ($column) => Schema::hasColumn('patients', $column)
            ));

            if ($drop) {
                $table->dropColumn($drop);
            }
        });

        DB::statement("ALTER TABLE `patients` MODIFY `gender` ENUM('male','female','other') NOT NULL");
    }
};
