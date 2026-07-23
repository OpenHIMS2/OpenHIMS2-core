<?php

namespace App\Services\Terminology;

/**
 * Single entry point for "search code system X for Y", so callers never need to
 * know which system is mirrored locally and which is queried live.
 */
class TerminologyLookup
{
    public function __construct(
        private RxNormLookup $rxnorm,
        private NlmLookup $nlm,
    ) {
    }

    /**
     * @return array<int, array{code: string, display: string, system: string}>
     */
    public function search(string $system, string $query, int $limit = 15): array
    {
        $driver = config("terminology.systems.{$system}.driver");

        return match ($driver) {
            'rxnorm' => $this->rxnorm->search($query, $limit),
            'nlm'    => $this->nlm->search($system, $query, $limit),
            default  => throw new \InvalidArgumentException("Unknown code system '{$system}'."),
        };
    }

    public function isSupported(?string $system): bool
    {
        return $system !== null && config("terminology.systems.{$system}") !== null;
    }
}
