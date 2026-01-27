<?php

namespace App\Services\VnrMatching;

use App\Services\VnrMatching\Exceptions\TooManyCandidatesException;
use App\Services\VnrMatching\Rules\AbstractRule;

class VnrCandidateGenerator
{
    private const MAX_CANDIDATES = 50;

    /**
     * @param  AbstractRule[]  $rules
     * @return array<string>
     *
     * @throws TooManyCandidatesException
     */
    public function generateCandidates(array $rules, string $inputVnr): array
    {
        $candidateSet = [$this->normalize($inputVnr) => true];

        foreach ($rules as $rule) {
            $candidateSet = $this->applyRule($rule, $candidateSet, $inputVnr);
        }

        return array_keys($candidateSet);
    }

    private function normalize(string $vnr): string
    {
        return strtoupper(trim(str_replace(' ', '', $vnr)));
    }

    /**
     * @param  array<string, bool>  $candidateSet
     * @return array<string, bool>
     */
    private function applyRule(AbstractRule $rule, array $candidateSet, string $inputVnr): array
    {
        foreach (array_keys($candidateSet) as $candidate) {
            $candidateSet = $this->addNewCandidates($rule, $candidate, $candidateSet, $inputVnr);
        }

        return $candidateSet;
    }

    /**
     * @param  array<string, bool>  $candidateSet
     * @return array<string, bool>
     */
    private function addNewCandidates(AbstractRule $rule, string $candidate, array $candidateSet, string $inputVnr): array
    {
        foreach ($rule->generateRuleVariants($candidate) as $newCandidate) {
            if (isset($candidateSet[$newCandidate])) {
                continue;
            }

            $candidateSet[$newCandidate] = true;

            if (count($candidateSet) > self::MAX_CANDIDATES) {
                throw new TooManyCandidatesException(
                    $inputVnr,
                    self::MAX_CANDIDATES,
                    count($candidateSet)
                );
            }
        }

        return $candidateSet;
    }
}
