<?php

namespace App\Services\VnrMatching\Rules;

class AllowLeadingZeros extends AbstractRule
{
    public function __construct(
        private int $targetLength = 10,
        int $priority = 30
    ) {
        parent::__construct($priority);
    }

    public function generateRuleVariants(string $vnr): array
    {
        $variants = [];

        // Remove leading zeros
        $withoutZeros = ltrim($vnr, '0') ?: '0';
        if ($withoutZeros !== $vnr) {
            $variants[] = $withoutZeros;
        }

        // Add leading zeros to target length
        if (strlen($vnr) < $this->targetLength) {
            $variants[] = str_pad($vnr, $this->targetLength, '0', STR_PAD_LEFT);
        }

        return $variants;
    }
}
