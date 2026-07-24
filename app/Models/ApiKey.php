<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ApiKey extends Model
{
    /** Marks our keys in logs and lets a leaked key be recognised on sight. */
    public const PREFIX = 'ohims';

    /**
     * Scopes a key can hold. One per FHIR resource type, so an integration is
     * given only what it needs — an appointment bridge has no business reading
     * medications.
     */
    public const SCOPES = [
        'patient.read'            => 'Patient — demographics',
        'encounter.read'          => 'Encounter — clinic visits',
        'condition.read'          => 'Condition — complaints & history',
        'observation.read'        => 'Observation — vitals & investigations',
        'medicationrequest.read'  => 'MedicationRequest — prescriptions',
        'allergyintolerance.read' => 'AllergyIntolerance — allergies',
        'procedure.read'          => 'Procedure — surgery register',
        'organization.read'       => 'Organization — institutions',
        'medication.read'         => 'Medication — drug dictionary',
    ];

    protected $fillable = [
        'name', 'key_prefix', 'key_hash', 'scopes', 'type', 'module_id',
        'institution_id', 'expires_at', 'revoked_at', 'created_by',
    ];

    protected $casts = [
        'scopes'       => 'array',
        'last_used_at' => 'datetime',
        'expires_at'   => 'datetime',
        'revoked_at'   => 'datetime',
    ];

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Mint a key. The plaintext is returned once and never stored — if the
     * integrator loses it they must be issued a new one.
     *
     * @return array{0: ApiKey, 1: string}
     */
    public static function generate(array $attributes): array
    {
        $secret = Str::random(48);
        $prefix = self::PREFIX . '_' . Str::lower(Str::random(8));
        $plain  = $prefix . '_' . $secret;

        $key = self::create($attributes + [
            'key_prefix' => $prefix,
            'key_hash'   => hash('sha256', $plain),
        ]);

        return [$key, $plain];
    }

    /**
     * Resolve a presented key, or null. Looks the row up by its prefix and then
     * compares hashes in constant time, so neither the lookup nor the comparison
     * leaks which part of the key was wrong.
     */
    public static function findByPlaintext(string $plain): ?self
    {
        $parts = explode('_', $plain);

        if (count($parts) !== 3 || $parts[0] !== self::PREFIX) {
            return null;
        }

        $key = self::where('key_prefix', $parts[0] . '_' . $parts[1])->first();

        if (! $key || ! hash_equals($key->key_hash, hash('sha256', $plain))) {
            return null;
        }

        return $key;
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function isUsable(): bool
    {
        return ! $this->isRevoked() && ! $this->isExpired();
    }

    public function hasScope(string $scope): bool
    {
        return in_array($scope, $this->scopes ?? [], true);
    }

    public function status(): string
    {
        return match (true) {
            $this->isRevoked() => 'revoked',
            $this->isExpired() => 'expired',
            default            => 'active',
        };
    }
}
