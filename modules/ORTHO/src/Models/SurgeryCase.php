<?php

namespace App\Modules\ORTHO\Models;

use App\Models\Patient;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SurgeryCase extends Model
{
    public const TYPES = ['THR', 'TKR', 'TSR'];

    public const CATEGORIES = [
        'new'      => 'New surgery',
        'revision' => 'Revision surgery',
    ];

    /** Implant options offered once a type is chosen. Empty = no implant choice. */
    public const IMPLANTS = [
        'THR' => ['Cemented', 'Uncemented'],
        'TKR' => ['Normal implant', 'LCCK implant'],
        'TSR' => [],
    ];

    public const COMORBIDITIES  = ['DM', 'HTN', 'Dyslipidemia', 'BA', 'CLCD', 'CKD', 'RA', 'OA'];
    public const ANTICOAGULANTS = ['Clopidogrel', 'Warfarin'];
    public const REFERRALS      = ['2D echo', 'Dermatology opinion', 'Restorative opinion', 'MRSA screening'];
    public const BLOOD_GROUPS   = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

    public const INDICATIONS = [
        'Primary OA',
        'Inflammatory arthritis with Secondary OA',
        'Post traumatic OA',
        'Post infective OA',
        'Primary trauma',
        'Congenital',
        'AVN',
        'Other',
    ];

    public const POSTPONE_REASONS = [
        'Heavy casualty load',
        'Implant/s not available',
        'Patient factors',
        'Other',
    ];

    protected $fillable = [
        'patient_id', 'unit_id',
        'arthroplasty_type', 'reg_seq', 'reg_year', 'reg_no',
        'surgery_category', 'is_priority', 'side', 'implant_detail', 'indication',
        'clinic_no', 'blood_group',
        'comorbidities', 'comorbidity_other', 'anticoagulants', 'referrals',
        'postponements',
        'surgery_done', 'surgery_date', 'created_by',
    ];

    protected $casts = [
        'comorbidities'  => 'array',
        'anticoagulants' => 'array',
        'referrals'      => 'array',
        'postponements'  => 'array',
        'is_priority'    => 'boolean',
        'surgery_done'   => 'boolean',
        'surgery_date'   => 'date',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Format a registration number, e.g. TKR/001/2026. */
    public static function formatRegNo(string $type, int $seq, int $year): string
    {
        return sprintf('%s/%03d/%d', $type, $seq, $year);
    }

    /** Next free sequence for a type + year. Preview only — the saved value is assigned under a lock. */
    public static function nextRegSeq(string $type, int $year): int
    {
        return (int) static::where('arthroplasty_type', $type)
            ->where('reg_year', $year)
            ->lockForUpdate()
            ->max('reg_seq') + 1;
    }

    /**
     * Parse TKR/012/2026 into [seq, year]. Null when the number does not follow
     * the TYPE/NNN/YYYY shape (a custom number typed by hand).
     */
    public static function parseRegNo(string $type, string $regNo): ?array
    {
        $pattern = '#^' . preg_quote($type, '#') . '/(\d+)/(\d{4})$#';

        return preg_match($pattern, trim($regNo), $m) ? [(int) $m[1], (int) $m[2]] : null;
    }

    /** Implant choices for a type. */
    public static function implantsFor(string $type): array
    {
        return static::IMPLANTS[$type] ?? [];
    }

    /**
     * Pre-op red flags for the register's Remarks column. Each is a short label the
     * doctor should act on before surgery: anticoagulant, allergy, outstanding
     * investigations, or a 2D echo too old (> 6 months) to still be valid.
     */
    public function remarks(): array
    {
        $flags = [];

        // Surgery has been put off at least once — flag it on the register.
        if (!empty($this->postponements)) {
            $flags[] = 'Postponed';
        }

        // On an anticoagulant — bleeding risk; needs stopping / bridging before surgery.
        if (!empty($this->anticoagulants)) {
            $flags[] = 'On anticoagulant';
        }

        // A known allergy recorded on the patient.
        if ($this->patient && $this->patient->allergies->isNotEmpty()) {
            $flags[] = 'Allergy';
        }

        // Any referral / investigation still not ticked off.
        foreach (self::REFERRALS as $item) {
            if (!$this->referralState($item)[0]) {
                $flags[] = 'Investigations not done';
                break;
            }
        }

        // 2D echo done, but older than 6 months — stale, needs repeating.
        [$echoDone, $echoDate] = $this->referralState('2D echo');
        if ($echoDone && $echoDate && Carbon::parse($echoDate)->lt(now()->subMonths(6))) {
            $flags[] = '2D echo > 6 months';
        }

        return $flags;
    }

    /** Referral state for one item: [done, date]. */
    public function referralState(string $item): array
    {
        $value = $this->referrals[$item] ?? null;

        if (is_array($value)) {
            return [!empty($value['done']), $value['date'] ?? null];
        }

        return [(bool) $value, null];
    }

    /**
     * Create a case, assigning the registration number atomically so two doctors
     * saving at the same moment cannot take the same number.
     */
    public static function createWithRegNo(array $data, ?string $customRegNo = null): self
    {
        return DB::transaction(function () use ($data, $customRegNo) {
            $type = $data['arthroplasty_type'];
            $year = (int) date('Y');

            if ($customRegNo && ($parsed = static::parseRegNo($type, $customRegNo))) {
                [$seq, $year] = $parsed;
                $regNo = static::formatRegNo($type, $seq, $year);
            } elseif ($customRegNo) {
                // Fully custom number — keep it verbatim, park the sequence past the current max.
                $seq   = static::nextRegSeq($type, $year);
                $regNo = $customRegNo;
            } else {
                $seq   = static::nextRegSeq($type, $year);
                $regNo = static::formatRegNo($type, $seq, $year);
            }

            return static::create(array_merge($data, [
                'reg_seq'  => $seq,
                'reg_year' => $year,
                'reg_no'   => $regNo,
            ]));
        });
    }
}
