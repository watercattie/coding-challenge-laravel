<?php

namespace App\Services\VnrMatching\Rules;

class OptionalPrefix extends AbstractRule
{
    public function __construct(
        private string $prefix,
        int $priority = 40
    ) {
        parent::__construct($priority);
    }

    public function generateRuleVariants(string $vnr): array
    {
        $variants = [];
        $prefix = strtoupper($this->prefix);

        if (str_starts_with($vnr, $prefix)) {
            // Remove prefix
            $variants[] = substr($vnr, strlen($prefix));
        } else {
            // Add prefix
            $variants[] = $prefix . $vnr;
        }

        return $variants;
    }
}
