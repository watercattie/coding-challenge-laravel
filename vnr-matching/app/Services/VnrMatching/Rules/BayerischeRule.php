<?php

namespace App\Services\VnrMatching\Rules;

/**
 * Die Bayerische VNR-Regeln
 *
 * Formate: 54501R784, 54501-R784, 54501784
 * - Optionaler Dash nach 5 Zeichen (nur vor Buchstaben)
 * - Optionales "R" an Position 5
 */
class BayerischeRule extends AbstractCompanyRule
{
    public function generateCandidates(string $vnr): array
    {
        $vnr = $this->normalize($vnr);
        $candidates = [$vnr];

        $withoutDash = str_replace('-', '', $vnr);
        $candidates[] = $withoutDash;

        $base = $withoutDash;
        $hasR = strlen($base) >= 6 && $base[5] === 'R';

        if ($hasR) {
            $withoutR = substr($base, 0, 5).substr($base, 6);
            $candidates[] = $withoutR;
            $candidates[] = substr($base, 0, 5).'-'.substr($base, 5);
        } else {
            $withR = substr($base, 0, 5).'R'.substr($base, 5);
            $candidates[] = $withR;
            $candidates[] = substr($withR, 0, 5).'-'.substr($withR, 5);
        }

        return array_values(array_unique($candidates));
    }
}
