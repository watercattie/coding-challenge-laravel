<?php

namespace App\Services\VnrMatching\Rules;

/**
 * Ideal Versicherung VNR-Regeln
 *
 * Formate: 6674BA23, 006674BA23, 6674-BA23
 * - Optionaler Prefix "00"
 * - Optionaler Dash nach 4 Zeichen (nur vor Buchstaben)
 * - ABER: "00" und "-" schließen sich gegenseitig aus
 */
class IdealRule extends AbstractCompanyRule
{
    public function generateCandidates(string $vnr): array
    {
        $vnr = $this->normalize($vnr);
        $candidates = [$vnr];

        $base = str_replace('-', '', $vnr);
        if (str_starts_with($base, '00')) {
            $base = substr($base, 2);
        }
        $candidates[] = $base;

        if (preg_match('/^(\d+)([A-Z].*)$/', $base, $matches)) {
            $withDash = $matches[1].'-'.$matches[2];
            $candidates[] = $withDash;
        }

        $candidates[] = '00'.$base;

        return array_values(array_unique($candidates));
    }
}
