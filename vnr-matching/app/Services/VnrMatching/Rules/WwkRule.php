<?php

namespace App\Services\VnrMatching\Rules;

/**
 * WWK VNR-Regeln
 *
 * Formate: 412548787, Q412548787
 * - Optionaler Prefix "Q"
 */
class WwkRule extends AbstractCompanyRule
{
    public function generateCandidates(string $vnr): array
    {
        $vnr = $this->normalize($vnr);
        $candidates = [$vnr];

        if (str_starts_with($vnr, 'Q')) {
            $candidates[] = substr($vnr, 1);
        } else {
            $candidates[] = 'Q'.$vnr;
        }

        return array_values(array_unique($candidates));
    }
}
