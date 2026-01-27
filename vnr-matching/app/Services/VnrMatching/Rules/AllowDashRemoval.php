<?php

namespace App\Services\VnrMatching\Rules;

class AllowDashRemoval extends AbstractRule
{
    public function __construct(int $priority = 10)
    {
        parent::__construct($priority);
    }

    public function generateRuleVariants(string $vnr): array
    {
        $variants = [];

        if (str_contains($vnr, '-')) {
            $variants[] = str_replace('-', '', $vnr);
        }

        return $variants;
    }
}
