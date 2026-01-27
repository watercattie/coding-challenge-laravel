<?php

namespace App\Services\VnrMatching\Rules;

class OptionalSuffix extends AbstractRule
{
    public function __construct(
        private string $suffix,
        int $priority = 50
    ) {
        parent::__construct($priority);
    }

    public function generateRuleVariants(string $vnr): array
    {
        $variants = [];
        $suffix = strtoupper($this->suffix);

        if (str_ends_with($vnr, $suffix)) {
            // Remove suffix
            $variants[] = substr($vnr, 0, -strlen($suffix));
        } else {
            // Add suffix
            $variants[] = $vnr . $suffix;
        }

        return $variants;
    }
}
