<?php

namespace App\Services\VnrMatching\Rules;

/**
 * Haftpflichtkasse Darmstadt VNR-Regeln
 *
 * Formate: 654564, 00654564, 654-564
 * - Optionaler Prefix "00"
 * - Optionaler Dash nach 3 Zeichen
 * - ABER: "00" und "-" schließen sich gegenseitig aus (kein "00654-564")
 */
class HaftpflichtkasseRule extends AbstractCompanyRule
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

        if (strlen($base) > 3) {
            $withDash = substr($base, 0, 3).'-'.substr($base, 3);
            $candidates[] = $withDash;
        }

        $candidates[] = '00'.$base;

        return array_values(array_unique($candidates));
    }
}
