<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The common patient registration record — the person, not the attendance.
 *
 * Every module records against this one row, so nothing visit-shaped may live
 * here: a category, a queue position or an admission observation belongs to
 * ClinicVisit. Columns mirror FHIR R4 Patient and coded ones hold the code the
 * standard publishes (config/patients.php), so Mapper::patient() reads them
 * straight out.
 */
class Patient extends Model
{
    protected $fillable = [
        // Patient.name
        'name', 'family_name', 'given_name',
        // Patient.birthDate
        'dob', 'age',
        // Patient.gender
        'gender',
        // Patient.identifier
        'nic', 'passport_no', 'phn',
        // Patient.telecom
        'mobile', 'phone_home', 'email',
        // Patient.address
        'address', 'address_city', 'address_district', 'address_postal_code', 'address_country',
        // Patient.maritalStatus / communication / deceased[x]
        'marital_status', 'preferred_language', 'deceased_date',
        // Patient.contact
        'guardian_name', 'guardian_relationship', 'guardian_nic', 'guardian_mobile',
        // Patient.managingOrganization + registration provenance
        'institution_id', 'registered_unit_id', 'registered_by', 'registered_at',
    ];

    protected $casts = [
        'dob'           => 'date',
        'deceased_date' => 'date',
        'registered_at' => 'datetime',
    ];

    // ── Relationships ────────────────────────────────────────────────────────

    public function visits()
    {
        return $this->hasMany(ClinicVisit::class);
    }

    public function allergies()
    {
        return $this->hasMany(PatientAllergy::class);
    }

    /** FHIR Patient.managingOrganization — the institution holding the record. */
    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function registeredUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'registered_unit_id');
    }

    public function registeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by');
    }

    // ── Derived values ───────────────────────────────────────────────────────

    /**
     * A recorded date of birth beats a typed age: the age was true on the day
     * it was entered and drifts from then on, the date does not.
     */
    public function getComputedAgeAttribute(): ?int
    {
        if ($this->dob) {
            return Carbon::parse($this->dob)->age;
        }

        return $this->age;
    }

    public function isDeceased(): bool
    {
        return $this->deceased_date !== null;
    }

    public function isMinor(): bool
    {
        $age = $this->computed_age;

        return $age !== null && $age < config('patients.guardian_required_below_age', 16);
    }

    /**
     * FHIR HumanName. Text is always present because it is what was actually
     * written down; family/given are added only when they were captured, which
     * is what FHIR expects rather than a guess at splitting the string.
     */
    public function toHumanName(): array
    {
        $name = ['use' => 'official', 'text' => $this->name];

        if ($this->family_name) {
            $name['family'] = $this->family_name;
        }

        if ($this->given_name) {
            $name['given'] = preg_split('/\s+/', trim($this->given_name)) ?: [$this->given_name];
        }

        return $name;
    }

    /**
     * FHIR Address. `address` is the line the clerk typed and becomes text, so
     * a consumer that reads nothing else still gets a usable address.
     */
    public function toFhirAddress(): ?array
    {
        $address = array_filter([
            'use'        => 'home',
            'text'       => $this->address,
            'city'       => $this->address_city,
            'district'   => $this->address_district,
            'postalCode' => $this->address_postal_code,
            'country'    => $this->address_country,
        ], fn ($v) => $v !== null && $v !== '');

        // country alone is a default, not an address anybody supplied.
        return count(array_diff_key($address, ['use' => 1, 'country' => 1])) ? $address : null;
    }

    /** FHIR ContactPoint[] — mobile, home phone, email, in that order. */
    public function toTelecom(): array
    {
        return array_values(array_filter([
            $this->mobile     ? ['system' => 'phone', 'value' => $this->mobile,     'use' => 'mobile'] : null,
            $this->phone_home ? ['system' => 'phone', 'value' => $this->phone_home, 'use' => 'home']   : null,
            $this->email      ? ['system' => 'email', 'value' => $this->email,      'use' => 'home']   : null,
        ]));
    }
}
