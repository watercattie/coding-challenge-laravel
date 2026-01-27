<?php

namespace App\Services\VnrMatching\Rules;

/**
 * AXA Versicherung VNR-Regeln
 *
 * Formate: 15154184714, 15154184714-000, 99/15154184714
 * - Optionaler Suffix "-000"
 * - Optionaler Prefix "99/"
 * - ABER: Suffix und Prefix schließen sich gegenseitig aus
 */
class AxaRule extends AbstractCompanyRule
{
    public function generateCandidates(string $vnr): array
    {
        $vnr = $this->normalize($vnr);
        $candidates = [$vnr];

        $base = $vnr;
        if (str_ends_with($base, '-000')) {
            $base = substr($base, 0, -4);
        }
        if (str_starts_with($base, '99/')) {
            $base = substr($base, 3);
        }
        $candidates[] = $base;

        $candidates[] = $base.'-000';
        $candidates[] = '99/'.$base;

        return array_values(array_unique($candidates));
    }
}
