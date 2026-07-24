<?php

namespace Database\Seeders;

use App\Models\BloodPressureReading;
use App\Models\ClinicVisit;
use App\Models\DrugName;
use App\Models\DrugNameDefault;
use App\Models\Institution;
use App\Models\Investigation;
use App\Models\Patient;
use App\Models\PatientAllergy;
use App\Models\TerminologyTerm;
use App\Models\Unit;
use App\Models\UnitTemplate;
use App\Models\UnitView;
use App\Models\User;
use App\Models\ViewTemplate;
use App\Models\VisitDrug;
use App\Models\VisitNote;
use App\Services\Modules\ModuleRegistry;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class DemoSeeder extends Seeder
{
    /**
     * Seeds a full demo dataset for the GMC core, then whatever demo data each
     * enabled module ships (its manifest's demo_seeder). Works with zero, some
     * or all modules installed — units and users for absent modules are simply
     * skipped.
     */
    public function run(): void
    {
        $this->clearData();

        [$institutions, $units, $unitViews] = $this->seedHierarchy();
        $users = $this->seedUsers($institutions, $units, $unitViews);
        $this->seedDrugs();
        $this->seedTerminology();
        $this->seedPatientsAndVisits($units, $unitViews, $users);

        foreach (app(ModuleRegistry::class)->installed() as $module) {
            $seeder = $module->manifest['demo_seeder'] ?? null;

            if ($module->isEnabled() && $seeder && class_exists($seeder)) {
                $this->call($seeder);
            }
        }

        $this->command->info('Demo data seeded successfully.');
    }

    // -------------------------------------------------------------------------
    // 1. CLEAR
    // -------------------------------------------------------------------------

    private function clearData(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0');

        // Module tables exist only when their module has been installed —
        // clear them first (they point at patients/units truncated below) but
        // never assume they are there.
        foreach (['surgery_cases', 'pharmacy_restock_logs', 'prescription_dispensings', 'pharmacy_stock'] as $moduleTable) {
            if (Schema::hasTable($moduleTable)) {
                DB::table($moduleTable)->truncate();
            }
        }

        DB::table('visit_drug_changes')->truncate();
        DB::table('visit_drugs')->truncate();
        DB::table('investigations')->truncate();
        DB::table('blood_pressure_readings')->truncate();
        DB::table('visit_notes')->truncate();
        DB::table('clinic_visits')->truncate();
        DB::table('patient_allergies')->truncate();
        DB::table('patients')->truncate();
        DB::table('user_views')->truncate();
        DB::table('user_units')->truncate();
        DB::table('unit_views')->truncate();
        DB::table('units')->truncate();
        DB::table('drug_name_defaults')->truncate();
        DB::table('drug_names')->truncate();
        DB::table('terminology_terms')->truncate();
        // Truncate bypasses the model's deleting hook, so the codings of the
        // drugs and terms above would survive them — and the next row to take a
        // recycled id would silently inherit someone else's code.
        DB::table('concept_mappings')->truncate();
        DB::table('users')->where('role', '!=', 'admin')->delete();
        DB::table('institutions')->truncate();

        DB::statement('SET FOREIGN_KEY_CHECKS=1');

        $this->command->info('Cleared existing demo data.');
    }

    // -------------------------------------------------------------------------
    // 2. INSTITUTION HIERARCHY + UNITS + UNIT VIEWS
    // -------------------------------------------------------------------------

    private function seedHierarchy(): array
    {
        // --- Institutions ---
        $moh  = Institution::create(['name' => 'National Department of Health',       'code' => 'NH']);
        $cphd = Institution::create(['name' => 'Northern Regional Health Authority',  'code' => 'NR', 'parent_id' => $moh->id]);
        $thk  = Institution::create(['name' => 'St. George\'s General Hospital',      'code' => 'GH', 'parent_id' => $cphd->id]);
        $bha  = Institution::create(['name' => 'Riverside Community Hospital',        'code' => 'RC', 'parent_id' => $cphd->id]);
        $wphd = Institution::create(['name' => 'Southern Regional Health Authority',  'code' => 'SR', 'parent_id' => $moh->id]);
        $csth = Institution::create(['name' => 'Westfield Teaching Hospital',         'code' => 'WT', 'parent_id' => $wphd->id]);

        $institutions = compact('moh', 'cphd', 'thk', 'bha', 'wphd', 'csth');

        // --- Units and views, driven by which templates actually exist ---
        // GMC is always present (core); every other template exists only when
        // its module is installed. Units/views for absent templates are skipped
        // and seedUsers skips the staff that would have worked in them.
        $units     = [];
        $unitViews = [];

        // [unitKey, template code, unit name, unit no, institution, views: [viewKey, view-template code, view name]]
        $unitDefs = [
            ['thkGmc',   'GMC',   'General Medical Clinic',               1, $thk, [
                ['vThkGmcDoc', 'gmc-doctor', 'General Medical Clinic – Doctor'],
                ['vThkGmcClk', 'gmc-clerk',  'General Medical Clinic – Clerk'],
                ['vThkGmcNrs', 'gmc-nurse',  'General Medical Clinic – Nurse'],
            ]],
            ['thkDc',    'DC',    'Dental Clinic',                        2, $thk, [
                ['vThkDcDoc', 'dc-doctor', 'Dental Clinic – Doctor'],
                ['vThkDcClk', 'dc-clerk',  'Dental Clinic – Clerk'],
                ['vThkDcNrs', 'dc-nurse',  'Dental Clinic – Nurse'],
            ]],
            ['thkGi',    'GI',    'General Inward Ward B',                3, $thk, [
                ['vThkGiDoc', 'gi-doctor', 'General Inward – Doctor'],
                ['vThkGiClk', 'gi-clerk',  'General Inward – Clerk'],
                ['vThkGiNrs', 'gi-nurse',  'General Inward – Nurse'],
            ]],
            ['thkGp',    'GP',    'General Pharmacy OPD',                 4, $thk, [
                ['vThkGpDoc',  'gp-doctor',     'GP OPD – Doctor'],
                ['vThkGpPhar', 'gp-pharmacist', 'GP OPD – Pharmacist'],
                ['vThkGpClk',  'gp-clerk',      'GP OPD – Clerk'],
            ]],
            ['thkOrtho', 'ORTHO', 'Orthopedic Clinic - surgery register', 5, $thk, [
                ['vThkOrthoDoc', 'ortho-doctor', 'Ortho Register – Doctor'],
                ['vThkOrthoNrs', 'ortho-nurse',  'Ortho Register – Nurse'],
            ]],
            ['bhaGmc',   'GMC',   'General Medical Clinic',               1, $bha, [
                ['vBhaGmcDoc', 'gmc-doctor', 'General Medical Clinic – Doctor'],
                ['vBhaGmcClk', 'gmc-clerk',  'General Medical Clinic – Clerk'],
                ['vBhaGmcNrs', 'gmc-nurse',  'General Medical Clinic – Nurse'],
            ]],
            ['bhaGp',    'GP',    'General Pharmacy OPD',                 2, $bha, [
                ['vBhaGpPhar', 'gp-pharmacist', 'General Pharmacy OPD – Pharmacist'],
                ['vBhaGpClk',  'gp-clerk',      'General Pharmacy OPD – Clerk'],
            ]],
            ['csthGmc',  'GMC',   'General Medical Clinic',               1, $csth, [
                ['vCsthGmcDoc', 'gmc-doctor', 'General Medical Clinic – Doctor'],
                ['vCsthGmcClk', 'gmc-clerk',  'General Medical Clinic – Clerk'],
                ['vCsthGmcNrs', 'gmc-nurse',  'General Medical Clinic – Nurse'],
            ]],
            ['csthGp',   'GP',    'General Pharmacy',                     2, $csth, [
                ['vCsthGpPhar', 'gp-pharmacist', 'General Pharmacy – Pharmacist'],
                ['vCsthGpClk',  'gp-clerk',      'General Pharmacy – Clerk'],
            ]],
        ];

        $templates     = UnitTemplate::pluck('id', 'code');
        $viewTemplates = ViewTemplate::pluck('id', 'code');
        $skipped       = [];

        foreach ($unitDefs as [$unitKey, $templateCode, $unitName, $unitNo, $institution, $viewDefs]) {
            if (! isset($templates[$templateCode])) {
                $skipped[$templateCode] = true;
                continue;
            }

            $unit = Unit::create([
                'name'             => $unitName,
                'unit_number'      => $unitNo,
                'institution_id'   => $institution->id,
                'unit_template_id' => $templates[$templateCode],
            ]);
            $units[$unitKey] = $unit;

            foreach ($viewDefs as [$viewKey, $viewTemplateCode, $viewName]) {
                if (! isset($viewTemplates[$viewTemplateCode])) {
                    continue;
                }

                $unitViews[$viewKey] = UnitView::create([
                    'name'             => $viewName,
                    'unit_id'          => $unit->id,
                    'view_template_id' => $viewTemplates[$viewTemplateCode],
                ]);
            }
        }

        $this->command->info('Institution hierarchy, units and views created.'
            . ($skipped ? ' Skipped (module not installed): ' . implode(', ', array_keys($skipped)) . '.' : ''));

        return [$institutions, $units, $unitViews];
    }

    // -------------------------------------------------------------------------
    // 3. USERS
    // -------------------------------------------------------------------------

    private function seedUsers(array $institutions, array $units, array $unitViews): array
    {
        $thk  = $institutions['thk'];
        $bha  = $institutions['bha'];
        $csth = $institutions['csth'];

        $users = [];

        $defs = [
            // St. George's – General Medical Clinic
            ['key' => 'thkGmcDoc', 'name' => 'Dr. Sarah Mitchell',    'email' => 'sarah.mitchell@stgeorges.nhs',  'gender' => 'female', 'designation' => 'Senior Registrar',      'specialty' => 'General Medicine',  'qualification' => 'MBChB, MD (Medicine)', 'reg' => 'GMC-112345', 'inst' => $thk,  'unit' => 'thkGmc', 'view' => 'vThkGmcDoc'],
            ['key' => 'thkGmcClk', 'name' => 'Mr. James Harrison',    'email' => 'james.harrison@stgeorges.nhs',  'gender' => 'male',   'designation' => 'Medical Records Officer', 'specialty' => null,                'qualification' => null,                   'reg' => null,         'inst' => $thk,  'unit' => 'thkGmc', 'view' => 'vThkGmcClk'],
            ['key' => 'thkGmcNrs', 'name' => 'Nurse Emily Clarke',    'email' => 'emily.clarke@stgeorges.nhs',    'gender' => 'female', 'designation' => 'Staff Nurse',            'specialty' => null,                'qualification' => 'BSc Nursing',          'reg' => null,         'inst' => $thk,  'unit' => 'thkGmc', 'view' => 'vThkGmcNrs'],
            // St. George's – Dental Clinic
            ['key' => 'thkDcDoc',  'name' => 'Dr. Robert Anderson',   'email' => 'robert.anderson@stgeorges.nhs', 'gender' => 'male',   'designation' => 'Dental Surgeon',         'specialty' => 'Dentistry',         'qualification' => 'BDS, MDS',             'reg' => 'GDC-223456', 'inst' => $thk,  'unit' => 'thkDc',  'view' => 'vThkDcDoc'],
            ['key' => 'thkDcClk',  'name' => 'Ms. Laura Thompson',    'email' => 'laura.thompson@stgeorges.nhs',  'gender' => 'female', 'designation' => 'Clinic Clerk',           'specialty' => null,                'qualification' => null,                   'reg' => null,         'inst' => $thk,  'unit' => 'thkDc',  'view' => 'vThkDcClk'],
            ['key' => 'thkDcNrs',  'name' => 'Nurse Patricia White',  'email' => 'patricia.white@stgeorges.nhs',  'gender' => 'female', 'designation' => 'Staff Nurse',            'specialty' => null,                'qualification' => 'BSc Nursing',          'reg' => null,         'inst' => $thk,  'unit' => 'thkDc',  'view' => 'vThkDcNrs'],
            // St. George's – GP OPD
            ['key' => 'thkGpDoc',  'name' => 'Dr. Michael Roberts',   'email' => 'michael.roberts@stgeorges.nhs', 'gender' => 'male',   'designation' => 'Medical Officer',        'specialty' => 'General Medicine',  'qualification' => 'MBChB, MRCGP',         'reg' => 'GMC-334567', 'inst' => $thk,  'unit' => 'thkGp',  'view' => 'vThkGpDoc'],
            ['key' => 'thkGpPhar', 'name' => 'Mr. David Collins',     'email' => 'david.collins@stgeorges.nhs',   'gender' => 'male',   'designation' => 'Pharmacist',             'specialty' => null,                'qualification' => 'MPharm',               'reg' => null,         'inst' => $thk,  'unit' => 'thkGp',  'view' => 'vThkGpPhar'],
            ['key' => 'thkGpClk',  'name' => 'Ms. Jennifer Baker',    'email' => 'jennifer.baker@stgeorges.nhs',  'gender' => 'female', 'designation' => 'OPD Clerk',              'specialty' => null,                'qualification' => null,                   'reg' => null,         'inst' => $thk,  'unit' => 'thkGp',  'view' => 'vThkGpClk'],
            // St. George's – Orthopedic surgery register
            ['key' => 'thkOrthoDoc', 'name' => 'Dr. Charles Bennett', 'email' => 'charles.bennett@stgeorges.nhs', 'gender' => 'male',   'designation' => 'Consultant Orthopaedic Surgeon', 'specialty' => 'Orthopaedic Surgery', 'qualification' => 'MBChB, FRCS (Orth)', 'reg' => 'GMC-667890', 'inst' => $thk, 'unit' => 'thkOrtho', 'view' => 'vThkOrthoDoc'],
            ['key' => 'thkOrthoNrs', 'name' => 'Nurse Olivia Reed',   'email' => 'olivia.reed@stgeorges.nhs',     'gender' => 'female', 'designation' => 'Theatre Nurse',          'specialty' => null,                'qualification' => 'BSc Nursing',          'reg' => null,         'inst' => $thk,  'unit' => 'thkOrtho','view' => 'vThkOrthoNrs'],
            // Riverside Community Hospital
            ['key' => 'bhaGmcDoc', 'name' => 'Dr. William Turner',    'email' => 'william.turner@riverside.nhs',  'gender' => 'male',   'designation' => 'Medical Officer',        'specialty' => 'General Medicine',  'qualification' => 'MBChB',                'reg' => 'GMC-445678', 'inst' => $bha,  'unit' => 'bhaGmc', 'view' => 'vBhaGmcDoc'],
            ['key' => 'bhaGmcNrs', 'name' => 'Nurse Catherine Evans', 'email' => 'catherine.evans@riverside.nhs', 'gender' => 'female', 'designation' => 'Staff Nurse',            'specialty' => null,                'qualification' => 'BSc Nursing',          'reg' => null,         'inst' => $bha,  'unit' => 'bhaGmc', 'view' => 'vBhaGmcNrs'],
            // Westfield Teaching Hospital
            ['key' => 'csthGmcDoc','name' => 'Dr. Thomas Hughes',     'email' => 'thomas.hughes@westfield.nhs',   'gender' => 'male',   'designation' => 'Registrar',              'specialty' => 'General Medicine',  'qualification' => 'MBChB, MD',            'reg' => 'GMC-556789', 'inst' => $csth, 'unit' => 'csthGmc','view' => 'vCsthGmcDoc'],
            ['key' => 'csthGmcNrs','name' => 'Nurse Margaret Hall',   'email' => 'margaret.hall@westfield.nhs',   'gender' => 'female', 'designation' => 'Staff Nurse',            'specialty' => null,                'qualification' => 'BSc Nursing',          'reg' => null,         'inst' => $csth, 'unit' => 'csthGmc','view' => 'vCsthGmcNrs'],
        ];

        foreach ($defs as $d) {
            // Staff of a unit whose module is not installed are skipped with it.
            if (! isset($units[$d['unit']]) || ! isset($unitViews[$d['view']])) {
                continue;
            }

            $user = User::create([
                'name'            => $d['name'],
                'email'           => $d['email'],
                'password'        => Hash::make('password'),
                'role'            => 'user',
                'institution_id'  => $d['inst']->id,
                'gender'          => $d['gender'],
                'designation'     => $d['designation'],
                'specialty'       => $d['specialty'],
                'qualification'   => $d['qualification'],
                'registration_no' => $d['reg'],
            ]);

            $user->units()->attach($units[$d['unit']]->id);
            $user->views()->attach($unitViews[$d['view']]->id);

            $users[$d['key']] = $user;
        }

        // --- Unit administrators ---
        // A unit admin manages the clinical staff inside their own units (their
        // user_units), so they get unit assignments but no clinical view. Each
        // one is scoped to the units of a single institution.
        $unitAdminDefs = [
            ['key' => 'thkUnitAdmin',  'name' => 'Dr. Angela Foster', 'email' => 'angela.foster@stgeorges.nhs', 'gender' => 'female', 'designation' => 'Unit Administrator', 'inst' => $thk,  'units' => ['thkGmc', 'thkDc', 'thkGi', 'thkGp', 'thkOrtho']],
            ['key' => 'bhaUnitAdmin',  'name' => 'Mr. Nigel Brooks',  'email' => 'nigel.brooks@riverside.nhs',  'gender' => 'male',   'designation' => 'Unit Administrator', 'inst' => $bha,  'units' => ['bhaGmc', 'bhaGp']],
            ['key' => 'csthUnitAdmin', 'name' => 'Ms. Rachel Green',  'email' => 'rachel.green@westfield.nhs',   'gender' => 'female', 'designation' => 'Unit Administrator', 'inst' => $csth, 'units' => ['csthGmc', 'csthGp']],
        ];

        foreach ($unitAdminDefs as $d) {
            $user = User::create([
                'name'           => $d['name'],
                'email'          => $d['email'],
                'password'       => Hash::make('password'),
                'role'           => 'unit_admin',
                'institution_id' => $d['inst']->id,
                'gender'         => $d['gender'],
                'designation'    => $d['designation'],
            ]);

            foreach ($d['units'] as $u) {
                if (isset($units[$u])) {
                    $user->units()->attach($units[$u]->id);
                }
            }

            $users[$d['key']] = $user;
        }

        $this->command->info('Users created and assigned (' . (count($users) - count($unitAdminDefs)) . ' clinical, ' . count($unitAdminDefs) . ' unit admins).');

        return $users;
    }

    // -------------------------------------------------------------------------
    // 4. DRUGS
    // -------------------------------------------------------------------------

    private function seedDrugs(): void
    {
        $drugs = [
            // Antidiabetics
            ['name' => 'Metformin',        'type' => 'Oral',  'dose' => '500',   'unit' => 'mg',   'frequency' => 'bd',    'duration' => '30 days'],
            ['name' => 'Glibenclamide',    'type' => 'Oral',  'dose' => '5',     'unit' => 'mg',   'frequency' => 'mane',  'duration' => '30 days'],
            ['name' => 'Glipizide',        'type' => 'Oral',  'dose' => '5',     'unit' => 'mg',   'frequency' => 'mane',  'duration' => '30 days'],
            ['name' => 'Sitagliptin',      'type' => 'Oral',  'dose' => '100',   'unit' => 'mg',   'frequency' => 'mane',  'duration' => '30 days'],
            ['name' => 'Empagliflozin',    'type' => 'Oral',  'dose' => '10',    'unit' => 'mg',   'frequency' => 'mane',  'duration' => '30 days'],
            // Antihypertensives
            ['name' => 'Amlodipine',       'type' => 'Oral',  'dose' => '5',     'unit' => 'mg',   'frequency' => 'mane',  'duration' => '30 days'],
            ['name' => 'Lisinopril',       'type' => 'Oral',  'dose' => '5',     'unit' => 'mg',   'frequency' => 'mane',  'duration' => '30 days'],
            ['name' => 'Enalapril',        'type' => 'Oral',  'dose' => '5',     'unit' => 'mg',   'frequency' => 'bd',    'duration' => '30 days'],
            ['name' => 'Losartan',         'type' => 'Oral',  'dose' => '50',    'unit' => 'mg',   'frequency' => 'mane',  'duration' => '30 days'],
            ['name' => 'Valsartan',        'type' => 'Oral',  'dose' => '80',    'unit' => 'mg',   'frequency' => 'mane',  'duration' => '30 days'],
            ['name' => 'Metoprolol',       'type' => 'Oral',  'dose' => '25',    'unit' => 'mg',   'frequency' => 'bd',    'duration' => '30 days'],
            ['name' => 'Hydrochlorothiazide','type'=>'Oral',  'dose' => '25',    'unit' => 'mg',   'frequency' => 'mane',  'duration' => '30 days'],
            ['name' => 'Furosemide',       'type' => 'Oral',  'dose' => '40',    'unit' => 'mg',   'frequency' => 'mane',  'duration' => '14 days'],
            ['name' => 'Spironolactone',   'type' => 'Oral',  'dose' => '25',    'unit' => 'mg',   'frequency' => 'mane',  'duration' => '30 days'],
            // Statins
            ['name' => 'Atorvastatin',     'type' => 'Oral',  'dose' => '20',    'unit' => 'mg',   'frequency' => 'nocte', 'duration' => '30 days'],
            ['name' => 'Simvastatin',      'type' => 'Oral',  'dose' => '20',    'unit' => 'mg',   'frequency' => 'nocte', 'duration' => '30 days'],
            ['name' => 'Rosuvastatin',     'type' => 'Oral',  'dose' => '10',    'unit' => 'mg',   'frequency' => 'nocte', 'duration' => '30 days'],
            // Antiplatelets / Anticoagulants
            ['name' => 'Aspirin',          'type' => 'Oral',  'dose' => '75',    'unit' => 'mg',   'frequency' => 'mane',  'duration' => '30 days'],
            ['name' => 'Clopidogrel',      'type' => 'Oral',  'dose' => '75',    'unit' => 'mg',   'frequency' => 'mane',  'duration' => '30 days'],
            ['name' => 'Warfarin',         'type' => 'Oral',  'dose' => '5',     'unit' => 'mg',   'frequency' => 'mane',  'duration' => '30 days'],
            ['name' => 'Digoxin',          'type' => 'Oral',  'dose' => '0.25',  'unit' => 'mg',   'frequency' => 'mane',  'duration' => '30 days'],
            // Respiratory
            ['name' => 'Salbutamol',       'type' => 'MDI',   'dose' => '100',   'unit' => 'mcg',  'frequency' => 'SOS',   'duration' => null],
            ['name' => 'Beclomethasone',   'type' => 'MDI',   'dose' => '200',   'unit' => 'mcg',  'frequency' => 'bd',    'duration' => '30 days'],
            ['name' => 'Theophylline',     'type' => 'Oral',  'dose' => '200',   'unit' => 'mg',   'frequency' => 'bd',    'duration' => '30 days'],
            // GI
            ['name' => 'Omeprazole',       'type' => 'Oral',  'dose' => '20',    'unit' => 'mg',   'frequency' => 'bd',    'duration' => '14 days'],
            ['name' => 'Pantoprazole',     'type' => 'Oral',  'dose' => '40',    'unit' => 'mg',   'frequency' => 'mane',  'duration' => '14 days'],
            ['name' => 'Ranitidine',       'type' => 'Oral',  'dose' => '150',   'unit' => 'mg',   'frequency' => 'bd',    'duration' => '14 days'],
            ['name' => 'Domperidone',      'type' => 'Oral',  'dose' => '10',    'unit' => 'mg',   'frequency' => 'tds',   'duration' => '7 days'],
            ['name' => 'Ondansetron',      'type' => 'Oral',  'dose' => '4',     'unit' => 'mg',   'frequency' => 'tds',   'duration' => '5 days'],
            ['name' => 'Metronidazole',    'type' => 'Oral',  'dose' => '400',   'unit' => 'mg',   'frequency' => 'tds',   'duration' => '7 days'],
            // Analgesics / Anti-inflammatory
            ['name' => 'Paracetamol',      'type' => 'Oral',  'dose' => '500',   'unit' => 'mg',   'frequency' => 'tds',   'duration' => '5 days'],
            ['name' => 'Ibuprofen',        'type' => 'Oral',  'dose' => '400',   'unit' => 'mg',   'frequency' => 'tds',   'duration' => '5 days'],
            ['name' => 'Tramadol',         'type' => 'Oral',  'dose' => '50',    'unit' => 'mg',   'frequency' => 'tds',   'duration' => '5 days'],
            ['name' => 'Prednisolone',     'type' => 'Oral',  'dose' => '5',     'unit' => 'mg',   'frequency' => 'mane',  'duration' => '14 days'],
            ['name' => 'Dexamethasone',    'type' => 'IM',    'dose' => '4',     'unit' => 'mg',   'frequency' => 'SOS',   'duration' => null],
            ['name' => 'Colchicine',       'type' => 'Oral',  'dose' => '0.5',   'unit' => 'mg',   'frequency' => 'bd',    'duration' => '5 days'],
            ['name' => 'Allopurinol',      'type' => 'Oral',  'dose' => '100',   'unit' => 'mg',   'frequency' => 'mane',  'duration' => '30 days'],
            // Antibiotics
            ['name' => 'Amoxicillin',      'type' => 'Oral',  'dose' => '500',   'unit' => 'mg',   'frequency' => 'tds',   'duration' => '7 days'],
            ['name' => 'Ciprofloxacin',    'type' => 'Oral',  'dose' => '500',   'unit' => 'mg',   'frequency' => 'bd',    'duration' => '7 days'],
            ['name' => 'Cotrimoxazole',    'type' => 'Oral',  'dose' => '960',   'unit' => 'mg',   'frequency' => 'bd',    'duration' => '7 days'],
            ['name' => 'Doxycycline',      'type' => 'Oral',  'dose' => '100',   'unit' => 'mg',   'frequency' => 'bd',    'duration' => '7 days'],
            ['name' => 'Azithromycin',     'type' => 'Oral',  'dose' => '500',   'unit' => 'mg',   'frequency' => 'mane',  'duration' => '5 days'],
            ['name' => 'Ceftriaxone',      'type' => 'IV',    'dose' => '1',     'unit' => 'g',    'frequency' => 'mane',  'duration' => '7 days'],
            // Thyroid
            ['name' => 'Levothyroxine',    'type' => 'Oral',  'dose' => '50',    'unit' => 'mcg',  'frequency' => 'mane',  'duration' => '30 days'],
            // Neuro / Psych
            ['name' => 'Amitriptyline',    'type' => 'Oral',  'dose' => '25',    'unit' => 'mg',   'frequency' => 'nocte', 'duration' => '30 days'],
            ['name' => 'Sertraline',       'type' => 'Oral',  'dose' => '50',    'unit' => 'mg',   'frequency' => 'mane',  'duration' => '30 days'],
            ['name' => 'Gabapentin',       'type' => 'Oral',  'dose' => '300',   'unit' => 'mg',   'frequency' => 'tds',   'duration' => '30 days'],
            ['name' => 'Carbamazepine',    'type' => 'Oral',  'dose' => '200',   'unit' => 'mg',   'frequency' => 'bd',    'duration' => '30 days'],
            ['name' => 'Phenytoin',        'type' => 'Oral',  'dose' => '100',   'unit' => 'mg',   'frequency' => 'bd',    'duration' => '30 days'],
            ['name' => 'Diazepam',         'type' => 'Oral',  'dose' => '5',     'unit' => 'mg',   'frequency' => 'nocte', 'duration' => '7 days'],
        ];

        foreach ($drugs as $d) {
            $dn = DrugName::create(['name' => $d['name']]);
            DrugNameDefault::create([
                'drug_name_id' => $dn->id,
                'type'         => $d['type'],
                'dose'         => $d['dose'],
                'unit'         => $d['unit'],
                'frequency'    => $d['frequency'],
                'duration'     => $d['duration'],
            ]);
        }

        $this->command->info('Drug names and defaults created (' . count($drugs) . ' drugs).');
    }

    // -------------------------------------------------------------------------
    // 5. TERMINOLOGY
    // -------------------------------------------------------------------------

    private function seedTerminology(): void
    {
        // Only the free-text boxes are listed here. Every box that carries a code
        // system — complaints, history, diagnoses, findings, investigations —
        // is filled by its own seeder (called at the end of this method), coded.
        // Repeating those terms here would replace coded terms with uncoded
        // copies, which is how a coded system quietly stops being one.
        $terms = [
            'complaint_durations' => [
                '1 day', '2 days', '3 days', '4 days', '5 days', '6 days',
                '1 week', '2 weeks', '3 weeks',
                '1 month', '2 months', '3 months', '6 months',
                '1 year', '2 years', 'More than 2 years',
                'Since childhood', 'Worsening over time', 'Intermittent',
            ],
            'social_history' => [
                'Non-smoker', 'Current smoker', 'Ex-smoker',
                'Social alcohol use', 'Regular alcohol use', 'Non-alcoholic',
                'Betel chewing', 'Independent ADLs', 'Dependent for ADLs',
                'Lives alone', 'Lives with family', 'Farmer',
                'Office worker', 'Manual labourer', 'Retired',
            ],
            'diabetes_instructions' => [
                'Follow diabetic diet — avoid simple sugars',
                'Monitor blood glucose regularly',
                'Check fasting blood glucose daily',
                'HbA1c test every 3 months',
                'Annual eye review',
                'Annual foot examination',
                'Carry glucose tablets at all times',
                'Avoid hypoglycaemic episodes',
                'Exercise 30 minutes daily',
                'Regular follow-up required',
                'Annual creatinine and urine microalbumin',
                'Sick day rules explained',
                'Diabetic foot care education given',
            ],
            'hypertension_instructions' => [
                'Low salt diet — limit sodium to < 2 g per day',
                'Monitor blood pressure at home regularly',
                'Avoid NSAIDs and COX-2 inhibitors',
                'Reduce weight if overweight',
                'Exercise 30–45 minutes most days',
                'Limit alcohol intake',
                'Stop smoking',
                'Medication adherence important',
                'Regular follow-up required',
                'Home BP log to be maintained',
            ],
            'dyslipidaemia_instructions' => [
                'Low saturated fat diet',
                'Avoid trans fats',
                'Increase dietary fibre',
                'Regular aerobic exercise',
                'Annual lipid profile',
                'Mediterranean diet advised',
                'Avoid processed foods',
                'Limit red meat consumption',
            ],
            'general_instructions' => [
                'Review in 1 week', 'Review in 2 weeks', 'Review in 1 month',
                'Review in 3 months', 'Review in 6 months',
                'Come back if symptoms worsen', 'Seek urgent care if chest pain',
                'Medication compliance is important',
                'Take medications with meals',
                'Take medications before meals',
                'Do not stop medications without advice',
                'Reduce weight', 'Increase physical activity',
                'Stay well hydrated', 'Rest and adequate sleep',
                'Smoking cessation strongly advised',
                'Return immediately if breathless or severe pain',
            ],
        ];

        $rows = [];
        foreach ($terms as $category => $list) {
            foreach ($list as $term) {
                $rows[] = ['category' => $category, 'term' => $term];
            }
        }

        foreach (array_chunk($rows, 100) as $chunk) {
            DB::table('terminology_terms')->insert($chunk);
        }

        $this->call([
            PresentingComplaintSeeder::class,
            PastMedicalHistorySeeder::class,
            PastSurgicalHistorySeeder::class,
            MenstrualHistorySeeder::class,
            DiagnosisSeeder::class,
            ExaminationFindingSeeder::class,
            InvestigationSeeder::class,
        ]);

        $this->command->info('Free-text terminology terms created (' . count($rows) . ' terms).');
    }

    // -------------------------------------------------------------------------
    // 6. PATIENTS + VISITS
    // -------------------------------------------------------------------------

    private function seedPatientsAndVisits(array $units, array $unitViews, array $users): void
    {
        $unit    = $units['thkGmc'];     // Teaching Hospital Kandy – General Medical Clinic
        $doctor  = $users['thkGmcDoc'];
        $clerk   = $users['thkGmcClk'];
        $nurse   = $users['thkGmcNrs'];

        $patientData = [
            [
                'name'   => 'James Wilson',
                'dob'    => '1966-03-12',
                'gender' => 'male',
                'nic'    => 'NI660312001',
                'mobile' => '07700900001',
                'phn'    => 'PHN001',
                'address'=> '14 Elm Street, Northfield',
                'allergies' => ['Penicillin'],
                'pmh'    => ['Diabetes Mellitus Type 2', 'Hypertension'],
                'drugs'  => [
                    ['name' => 'Metformin',    'type' => 'Oral', 'dose' => '500', 'unit' => 'mg',  'frequency' => 'bd',   'duration' => '30 days'],
                    ['name' => 'Amlodipine',   'type' => 'Oral', 'dose' => '5',   'unit' => 'mg',  'frequency' => 'mane', 'duration' => '30 days'],
                    ['name' => 'Atorvastatin', 'type' => 'Oral', 'dose' => '20',  'unit' => 'mg',  'frequency' => 'nocte','duration' => '30 days'],
                ],
            ],
            [
                'name'   => 'Emma Thompson',
                'dob'    => '1979-07-25',
                'gender' => 'female',
                'nic'    => 'NI790725002',
                'mobile' => '07700900002',
                'phn'    => 'PHN002',
                'address'=> '7 Birch Avenue, Westbrook',
                'allergies' => ['Sulfonamides'],
                'pmh'    => ['Hypertension', 'Dyslipidaemia'],
                'drugs'  => [
                    ['name' => 'Losartan',     'type' => 'Oral', 'dose' => '50',  'unit' => 'mg',  'frequency' => 'mane', 'duration' => '30 days'],
                    ['name' => 'Atorvastatin', 'type' => 'Oral', 'dose' => '20',  'unit' => 'mg',  'frequency' => 'nocte','duration' => '30 days'],
                ],
            ],
            [
                'name'   => 'Robert Davis',
                'dob'    => '1958-11-04',
                'gender' => 'male',
                'nic'    => 'NI581104003',
                'mobile' => '07700900003',
                'phn'    => 'PHN003',
                'address'=> '32 Oak Lane, Milltown',
                'allergies' => [],
                'pmh'    => ['Diabetes Mellitus Type 2', 'Ischaemic Heart Disease', 'Dyslipidaemia'],
                'drugs'  => [
                    ['name' => 'Metformin',    'type' => 'Oral', 'dose' => '500', 'unit' => 'mg',  'frequency' => 'bd',   'duration' => '30 days'],
                    ['name' => 'Aspirin',      'type' => 'Oral', 'dose' => '75',  'unit' => 'mg',  'frequency' => 'mane', 'duration' => '30 days'],
                    ['name' => 'Atorvastatin', 'type' => 'Oral', 'dose' => '40',  'unit' => 'mg',  'frequency' => 'nocte','duration' => '30 days'],
                    ['name' => 'Metoprolol',   'type' => 'Oral', 'dose' => '25',  'unit' => 'mg',  'frequency' => 'bd',   'duration' => '30 days'],
                ],
            ],
            [
                'name'   => 'Sophie Johnson',
                'dob'    => '1988-02-18',
                'gender' => 'female',
                'nic'    => 'NI880218004',
                'mobile' => '07700900004',
                'phn'    => 'PHN004',
                'address'=> '5 Maple Close, Eastfield',
                'allergies' => ['Aspirin', 'Ibuprofen'],
                'pmh'    => ['Bronchial Asthma', 'Hypothyroidism'],
                'drugs'  => [
                    ['name' => 'Salbutamol',     'type' => 'MDI',  'dose' => '100', 'unit' => 'mcg', 'frequency' => 'SOS',  'duration' => null],
                    ['name' => 'Beclomethasone', 'type' => 'MDI',  'dose' => '200', 'unit' => 'mcg', 'frequency' => 'bd',   'duration' => '30 days'],
                    ['name' => 'Levothyroxine',  'type' => 'Oral', 'dose' => '50',  'unit' => 'mcg', 'frequency' => 'mane', 'duration' => '30 days'],
                ],
            ],
            [
                'name'   => 'George Carter',
                'dob'    => '1952-09-30',
                'gender' => 'male',
                'nic'    => 'NI520930005',
                'mobile' => '07700900005',
                'phn'    => 'PHN005',
                'address'=> '19 Cedar Road, Southgate',
                'allergies' => ['Codeine'],
                'pmh'    => ['Hypertension', 'Chronic Kidney Disease', 'Gout'],
                'drugs'  => [
                    ['name' => 'Amlodipine',  'type' => 'Oral', 'dose' => '10',  'unit' => 'mg', 'frequency' => 'mane', 'duration' => '30 days'],
                    ['name' => 'Furosemide',  'type' => 'Oral', 'dose' => '40',  'unit' => 'mg', 'frequency' => 'mane', 'duration' => '30 days'],
                    ['name' => 'Allopurinol', 'type' => 'Oral', 'dose' => '100', 'unit' => 'mg', 'frequency' => 'mane', 'duration' => '30 days'],
                ],
            ],
        ];

        // OPD vital progressions per patient (5 OPD visits each)
        $opdVitals = [
            // Sunil – DM+HTN, weight loss over time, BP improving
            [['h'=>168,'w'=>87.5,'sys'=>162,'dia'=>98,'opd'=>'OPD-1001'],['h'=>168,'w'=>86.0,'sys'=>155,'dia'=>94,'opd'=>'OPD-1022'],['h'=>168,'w'=>84.5,'sys'=>148,'dia'=>90,'opd'=>'OPD-1045'],['h'=>168,'w'=>83.0,'sys'=>142,'dia'=>88,'opd'=>'OPD-1067'],['h'=>168,'w'=>82.0,'sys'=>138,'dia'=>86,'opd'=>'OPD-1089']],
            // Kamala – HTN, stable
            [['h'=>158,'w'=>68.0,'sys'=>148,'dia'=>92,'opd'=>'OPD-2001'],['h'=>158,'w'=>67.5,'sys'=>145,'dia'=>90,'opd'=>'OPD-2015'],['h'=>158,'w'=>67.0,'sys'=>142,'dia'=>88,'opd'=>'OPD-2030'],['h'=>158,'w'=>66.5,'sys'=>140,'dia'=>86,'opd'=>'OPD-2044'],['h'=>158,'w'=>66.0,'sys'=>138,'dia'=>84,'opd'=>'OPD-2059']],
            // Nimal – IHD+DM, weight stable
            [['h'=>172,'w'=>78.0,'sys'=>140,'dia'=>88,'opd'=>'OPD-3001'],['h'=>172,'w'=>78.5,'sys'=>138,'dia'=>86,'opd'=>'OPD-3018'],['h'=>172,'w'=>77.5,'sys'=>136,'dia'=>84,'opd'=>'OPD-3035'],['h'=>172,'w'=>77.0,'sys'=>134,'dia'=>82,'opd'=>'OPD-3052'],['h'=>172,'w'=>76.5,'sys'=>132,'dia'=>80,'opd'=>'OPD-3069']],
            // Dilini – Asthma, normal BP
            [['h'=>163,'w'=>58.0,'sys'=>118,'dia'=>76,'opd'=>'OPD-4001'],['h'=>163,'w'=>57.5,'sys'=>116,'dia'=>74,'opd'=>'OPD-4010'],['h'=>163,'w'=>57.5,'sys'=>118,'dia'=>76,'opd'=>'OPD-4022'],['h'=>163,'w'=>58.0,'sys'=>120,'dia'=>78,'opd'=>'OPD-4035'],['h'=>163,'w'=>58.0,'sys'=>118,'dia'=>76,'opd'=>'OPD-4048']],
            // Rohan – CKD+HTN, weight slight decrease
            [['h'=>170,'w'=>72.0,'sys'=>158,'dia'=>98,'opd'=>'OPD-5001'],['h'=>170,'w'=>71.5,'sys'=>152,'dia'=>94,'opd'=>'OPD-5020'],['h'=>170,'w'=>71.0,'sys'=>148,'dia'=>92,'opd'=>'OPD-5039'],['h'=>170,'w'=>70.5,'sys'=>145,'dia'=>90,'opd'=>'OPD-5058'],['h'=>170,'w'=>70.0,'sys'=>142,'dia'=>88,'opd'=>'OPD-5077']],
        ];

        // Clinic visit numbers per patient
        $clinicNumbers = [
            ['CLN-A-2401','CLN-A-2402','CLN-A-2403','CLN-A-2404','CLN-A-2405'],
            ['CLN-B-2401','CLN-B-2402','CLN-B-2403','CLN-B-2404','CLN-B-2405'],
            ['CLN-C-2401','CLN-C-2402','CLN-C-2403','CLN-C-2404','CLN-C-2405'],
            ['CLN-D-2401','CLN-D-2402','CLN-D-2403','CLN-D-2404','CLN-D-2405'],
            ['CLN-E-2401','CLN-E-2402','CLN-E-2403','CLN-E-2404','CLN-E-2405'],
        ];

        // Spread visits over the last 5 months (one visit every ~3 weeks)
        $baseDate = Carbon::now()->subMonths(5)->startOfMonth();

        foreach ($patientData as $pi => $pd) {
            $patient = Patient::create([
                'name'    => $pd['name'],
                'dob'     => $pd['dob'],
                'gender'  => $pd['gender'],
                'nic'     => $pd['nic'],
                'mobile'  => $pd['mobile'],
                'phn'     => $pd['phn'],
                'address' => $pd['address'],
            ]);

            foreach ($pd['allergies'] as $allergen) {
                PatientAllergy::create(['patient_id' => $patient->id, 'allergen' => $allergen]);
            }

            // Track visit number per date to avoid uniqueness conflicts
            $visitNumberByDate = [];

            for ($vi = 0; $vi < 5; $vi++) {
                $visitDate = $baseDate->copy()->addWeeks($vi * 3 + $pi)->format('Y-m-d');

                // OPD visit
                $opdVisitNum = ($visitNumberByDate[$visitDate] ?? 0) + 1;
                $visitNumberByDate[$visitDate] = $opdVisitNum;

                $opdNum = $pi * 100 + $vi + 1;

                $opdVisit = ClinicVisit::create([
                    'patient_id'   => $patient->id,
                    'unit_id'      => $unit->id,
                    'visit_date'   => $visitDate,
                    'visit_number' => $opdNum * 10 + 1,
                    'queue_session'=> 1,
                    'category'     => 'opd',
                    'status'       => 'visited',
                    'registered_by'=> $clerk->id,
                    'opd_number'   => $opdVitals[$pi][$vi]['opd'],
                    'height'       => $opdVitals[$pi][$vi]['h'],
                    'weight'       => $opdVitals[$pi][$vi]['w'],
                    'bp_systolic'  => $opdVitals[$pi][$vi]['sys'],
                    'bp_diastolic' => $opdVitals[$pi][$vi]['dia'],
                ]);

                VisitNote::create([
                    'visit_id'              => $opdVisit->id,
                    'presenting_complaints' => ['Routine review', 'Fatigue'],
                    'complaint_durations'   => ['1 month'],
                    'past_medical_history'  => $pd['pmh'],
                    'social_history'        => ['Non-smoker', 'Lives with family'],
                    'general_looking'       => ['Well looking', 'Alert and oriented'],
                    'management_instruction'=> ['Review in 1 month', 'Medication compliance is important'],
                ]);

                BloodPressureReading::create([
                    'visit_id'    => $opdVisit->id,
                    'systolic'    => $opdVitals[$pi][$vi]['sys'],
                    'diastolic'   => $opdVitals[$pi][$vi]['dia'],
                    'recorded_at' => Carbon::parse($visitDate)->setTime(9, 0 + $vi * 5),
                    'recorded_by' => $nurse->id,
                ]);

                // Clinic visit (same day, different visit number)
                $clnNum = $pi * 100 + $vi + 1;

                $clinicDate = $baseDate->copy()->addWeeks($vi * 3 + $pi)->addDays(1)->format('Y-m-d');

                $clinicVisit = ClinicVisit::create([
                    'patient_id'    => $patient->id,
                    'unit_id'       => $unit->id,
                    'visit_date'    => $clinicDate,
                    'visit_number'  => $clnNum * 10 + 2,
                    'queue_session' => 1,
                    'category'      => $vi === 0 ? 'new_clinic_visit' : 'recurrent_clinic_visit',
                    'status'        => 'visited',
                    'registered_by' => $clerk->id,
                    'clinic_number' => $clinicNumbers[$pi][$vi],
                    'height'        => $opdVitals[$pi][$vi]['h'],
                    'weight'        => $opdVitals[$pi][$vi]['w'],
                    'bp_systolic'   => $opdVitals[$pi][$vi]['sys'],
                    'bp_diastolic'  => $opdVitals[$pi][$vi]['dia'],
                ]);

                VisitNote::create([
                    'visit_id'              => $clinicVisit->id,
                    'presenting_complaints' => ['Routine review', $vi === 0 ? $pd['pmh'][0] : 'Follow-up'],
                    'complaint_durations'   => [$vi === 0 ? '6 months' : '1 month'],
                    'past_medical_history'  => $pd['pmh'],
                    'social_history'        => ['Non-smoker', 'Lives with family'],
                    'general_looking'       => ['Well looking', 'Alert and oriented'],
                    'cardiology_findings'   => ['Normal S1 S2, no murmurs', 'Apex beat not displaced'],
                    'respiratory_findings'  => ['Chest clear'],
                    'abdominal_findings'    => ['Soft, non-tender abdomen', 'No organomegaly'],
                    'management_instruction'=> ['Review in 1 month', 'Medication compliance is important'],
                ]);

                BloodPressureReading::create([
                    'visit_id'    => $clinicVisit->id,
                    'systolic'    => $opdVitals[$pi][$vi]['sys'],
                    'diastolic'   => $opdVitals[$pi][$vi]['dia'],
                    'recorded_at' => Carbon::parse($clinicDate)->setTime(10, 0 + $vi * 5),
                    'recorded_by' => $nurse->id,
                ]);

                Investigation::create([
                    'visit_id'    => $clinicVisit->id,
                    'name'        => 'HbA1c',
                    'value'       => number_format(7.8 - ($vi * 0.2) - ($pi * 0.1), 1) . '%',
                    'recorded_at' => Carbon::parse($clinicDate)->setTime(10, 30),
                    'recorded_by' => $doctor->id,
                ]);

                if (in_array('Hypertension', $pd['pmh'])) {
                    Investigation::create([
                        'visit_id'    => $clinicVisit->id,
                        'name'        => 'Serum Creatinine',
                        'value'       => number_format(90 + $pi * 15 - $vi * 2, 0) . ' µmol/L',
                        'recorded_at' => Carbon::parse($clinicDate)->setTime(10, 32),
                        'recorded_by' => $doctor->id,
                    ]);
                }

                // Prescribe drugs on clinic visits
                foreach ($pd['drugs'] as $drug) {
                    VisitDrug::create([
                        'visit_id'  => $clinicVisit->id,
                        'section'   => 'clinic',
                        'type'      => $drug['type'],
                        'name'      => $drug['name'],
                        'dose'      => $drug['dose'],
                        'unit'      => $drug['unit'],
                        'frequency' => $drug['frequency'],
                        'duration'  => $drug['duration'],
                        'created_by'=> $doctor->id,
                        'updated_by'=> $doctor->id,
                    ]);
                }
            }
        }

        $this->command->info('5 patients with 5 OPD + 5 clinic visits each created (THK General Medical Clinic).');
    }

    // Pharmacy demo data ships with the GP module (GpDemoSeeder), ortho cases
    // with the ORTHO module (OrthoDemoSeeder) — both run from the module loop
    // in run() when their module is enabled.
}
