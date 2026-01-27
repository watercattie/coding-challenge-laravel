<?php

namespace App\Services\VnrMatching\Rules;

abstract class AbstractCompanyRule
{
    /**
     * @return string[]
     */
    abstract public function generateCandidates(string $vnr): array;

    protected function normalize(string $vnr): string
    {
        return strtoupper(trim(str_replace(' ', '', $vnr)));
    }
}
