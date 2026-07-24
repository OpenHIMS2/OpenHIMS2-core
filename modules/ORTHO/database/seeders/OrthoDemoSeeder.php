<?php

namespace Database\Seeders\Modules\ORTHO;

use App\Models\Patient;
use App\Models\Unit;
use App\Models\UnitTemplate;
use App\Modules\ORTHO\Models\SurgeryCase;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

/**
 * Demo arthroplasty cases for the Ortho surgery register (mobile app).
 *
 * Additive and safe to re-run: patients are matched by NIC and a case is only
 * created when that patient does not already hold one in the target unit.
 * Targets the first ORTHO-template unit, so it works whichever institution the
 * register was set up under.
 *
 *   php artisan db:seed --class="Database\Seeders\Modules\ORTHO\OrthoDemoSeeder"
 */
class OrthoDemoSeeder extends Seeder
{
    public function run(): void
    {
        $orthoTemplate = UnitTemplate::where('code', 'ORTHO')->first();

        $unit = $orthoTemplate
            ? Unit::where('unit_template_id', $orthoTemplate->id)->orderBy('id')->first()
            : null;

        if (!$unit) {
            $this->command->warn('No ORTHO unit found — create an Orthopedic register unit first, then re-run this seeder.');
            return;
        }

        // Prefer the doctor assigned to this unit's register as the case author.
        $createdBy = $unit->users()->orderBy('users.id')->value('users.id');

        $today = Carbon::today();

        foreach ($this->cases() as $c) {
            $patient = Patient::firstOrCreate(
                ['nic' => $c['nic']],
                [
                    'name'    => $c['name'],
                    'dob'     => $c['dob'],
                    'gender'  => $c['gender'],
                    'mobile'  => $c['mobile'],
                    'phn'     => $c['phn'],
                    'address' => $c['address'],
                ]
            );

            // Don't double-register a patient who already holds a case in this unit.
            if (SurgeryCase::where('unit_id', $unit->id)->where('patient_id', $patient->id)->exists()) {
                continue;
            }

            // Referrals: turn the shorthand list into the stored {item:{done,date}} shape.
            $referrals = [];
            foreach ($c['referrals'] as $item => $doneDaysAgo) {
                $referrals[$item] = $doneDaysAgo === null
                    ? ['done' => true, 'date' => null]
                    : ['done' => true, 'date' => $today->copy()->subDays($doneDaysAgo)->toDateString()];
            }

            SurgeryCase::createWithRegNo([
                'patient_id'        => $patient->id,
                'unit_id'           => $unit->id,
                'arthroplasty_type' => $c['type'],
                'surgery_category'  => $c['category'],
                'side'              => $c['side'],
                'implant_detail'    => $c['implant'] ?? null,
                'indication'        => $c['indication'] ?? null,
                'clinic_no'         => $c['clinic_no'] ?? null,
                'blood_group'       => $c['blood_group'] ?? null,
                'comorbidities'     => $c['comorbidities'] ?? [],
                'anticoagulants'    => $c['anticoagulants'] ?? [],
                'referrals'         => $referrals,
                'surgery_done'      => $c['surgery_done'] ?? false,
                'surgery_date'      => !empty($c['surgery_done']) ? $today->copy()->subDays($c['surgery_days_ago'])->toDateString() : null,
                'created_by'        => $createdBy,
            ]);
        }

        $count = SurgeryCase::where('unit_id', $unit->id)->count();
        $this->command->info("Ortho demo cases ready — {$unit->name} now holds {$count} surgery case(s).");
    }

    /**
     * A spread across all three registers (THR/TKR/TSR), a mix of pending and
     * completed surgery, new/revision, both sides, and realistic pre-op work-up.
     */
    private function cases(): array
    {
        return [
            // ── THR ────────────────────────────────────────────────────────────
            [
                'name' => 'Wimalasena Bandara', 'nic' => '195612304567V', 'dob' => '1956-04-11', 'gender' => 'male',
                'mobile' => '0712045781', 'phn' => 'PHN-OR-1001', 'address' => '22 Temple Road, Badulla',
                'type' => 'THR', 'category' => 'new', 'side' => 'right', 'implant' => 'Uncemented',
                'indication' => 'Osteoarthritis of hip', 'clinic_no' => 'ORT-1001', 'blood_group' => 'B+',
                'comorbidities' => ['HTN', 'DM'], 'anticoagulants' => [],
                'referrals' => ['2D echo' => 20, 'MRSA screening' => 6],
                'surgery_done' => true, 'surgery_days_ago' => 12,
            ],
            [
                'name' => 'Kanthi Ranaweera', 'nic' => '196274500321V', 'dob' => '1962-10-02', 'gender' => 'female',
                'mobile' => '0771234509', 'phn' => 'PHN-OR-1002', 'address' => '5 Hospital Lane, Bandarawela',
                'type' => 'THR', 'category' => 'new', 'side' => 'left', 'implant' => 'Cemented',
                'indication' => 'Avascular necrosis of femoral head', 'clinic_no' => 'ORT-1002', 'blood_group' => 'O+',
                'comorbidities' => ['OA'], 'anticoagulants' => ['Clopidogrel'],
                'referrals' => ['2D echo' => 30, 'Dermatology opinion' => 15],
                'surgery_done' => false,
            ],
            [
                'name' => 'Herath Mudiyanselage', 'nic' => '194833100876V', 'dob' => '1948-11-26', 'gender' => 'male',
                'mobile' => '0763004512', 'phn' => 'PHN-OR-1003', 'address' => '110 Lower Street, Haputale',
                'type' => 'THR', 'category' => 'revision', 'side' => 'right', 'implant' => 'Uncemented',
                'indication' => 'Loosening of prosthesis', 'clinic_no' => 'ORT-1003', 'blood_group' => 'A+',
                'comorbidities' => ['HTN', 'CKD'], 'anticoagulants' => ['Warfarin'],
                'referrals' => ['2D echo' => 45, 'Restorative opinion' => 40, 'MRSA screening' => 10],
                'surgery_done' => false,
            ],

            // ── TKR ────────────────────────────────────────────────────────────
            [
                'name' => 'Padma Gunasekara', 'nic' => '195867700934V', 'dob' => '1958-06-17', 'gender' => 'female',
                'mobile' => '0702356781', 'phn' => 'PHN-OR-2001', 'address' => '8 Kandy Road, Welimada',
                'type' => 'TKR', 'category' => 'new', 'side' => 'left', 'implant' => 'Normal implant',
                'indication' => 'Primary osteoarthritis of knee', 'clinic_no' => 'ORT-2001', 'blood_group' => 'B+',
                'comorbidities' => ['DM', 'HTN', 'Dyslipidemia'], 'anticoagulants' => [],
                'referrals' => ['2D echo' => 25, 'MRSA screening' => 4],
                'surgery_done' => true, 'surgery_days_ago' => 5,
            ],
            [
                'name' => 'Nimal Jayakody', 'nic' => '196549800112V', 'dob' => '1965-01-09', 'gender' => 'male',
                'mobile' => '0755678123', 'phn' => 'PHN-OR-2002', 'address' => '47 New Town, Badulla',
                'type' => 'TKR', 'category' => 'new', 'side' => 'right', 'implant' => 'Normal implant',
                'indication' => 'Osteoarthritis of knee', 'clinic_no' => 'ORT-2002', 'blood_group' => 'O-',
                'comorbidities' => ['OA'], 'anticoagulants' => [],
                'referrals' => ['MRSA screening' => 8],
                'surgery_done' => false,
            ],
            [
                'name' => 'Seelawathie Perera', 'nic' => '195144200658V', 'dob' => '1951-03-22', 'gender' => 'female',
                'mobile' => '0714567892', 'phn' => 'PHN-OR-2003', 'address' => '3 Station Road, Ella',
                'type' => 'TKR', 'category' => 'revision', 'side' => 'left', 'implant' => 'LCCK implant',
                'indication' => 'Failed knee arthroplasty', 'clinic_no' => 'ORT-2003', 'blood_group' => 'AB+',
                'comorbidities' => ['HTN', 'RA'], 'anticoagulants' => ['Clopidogrel'],
                'referrals' => ['2D echo' => 18, 'Dermatology opinion' => 12, 'MRSA screening' => 3],
                'surgery_done' => true, 'surgery_days_ago' => 1,
            ],
            [
                'name' => 'Ariyadasa Silva', 'nic' => '194756300279V', 'dob' => '1947-08-14', 'gender' => 'male',
                'mobile' => '0723409981', 'phn' => 'PHN-OR-2004', 'address' => '65 Mahiyangana Road, Badulla',
                'type' => 'TKR', 'category' => 'new', 'side' => 'right', 'implant' => 'Normal implant',
                'indication' => 'Tricompartmental osteoarthritis', 'clinic_no' => 'ORT-2004', 'blood_group' => 'A-',
                'comorbidities' => ['DM', 'CLCD'], 'anticoagulants' => [],
                'referrals' => ['2D echo' => 50],
                'surgery_done' => false,
            ],

            // ── TSR ────────────────────────────────────────────────────────────
            [
                'name' => 'Malini Fernando', 'nic' => '196033900745V', 'dob' => '1960-12-05', 'gender' => 'female',
                'mobile' => '0779912340', 'phn' => 'PHN-OR-3001', 'address' => '19 Cross Street, Bandarawela',
                'type' => 'TSR', 'category' => 'new', 'side' => 'right',
                'indication' => 'Rotator cuff arthropathy', 'clinic_no' => 'ORT-3001', 'blood_group' => 'O+',
                'comorbidities' => ['HTN'], 'anticoagulants' => [],
                'referrals' => ['2D echo' => 22, 'MRSA screening' => 7],
                'surgery_done' => false,
            ],
            [
                'name' => 'Piyadasa Kumara', 'nic' => '195422100388V', 'dob' => '1954-05-30', 'gender' => 'male',
                'mobile' => '0701122334', 'phn' => 'PHN-OR-3002', 'address' => '77 Passara Road, Badulla',
                'type' => 'TSR', 'category' => 'new', 'side' => 'left',
                'indication' => 'Osteoarthritis of shoulder', 'clinic_no' => 'ORT-3002', 'blood_group' => 'B-',
                'comorbidities' => ['DM', 'HTN', 'BA'], 'anticoagulants' => [],
                'referrals' => ['2D echo' => 33, 'Dermatology opinion' => 28],
                'surgery_done' => true, 'surgery_days_ago' => 20,
            ],
        ];
    }
}
