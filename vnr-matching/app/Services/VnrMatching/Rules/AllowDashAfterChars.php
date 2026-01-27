<?php

namespace App\Services\VnrMatching\Rules;

class AllowDashAfterChars extends AbstractRule
{
    public function __construct(
        private int $chars,
        int $priority = 20
    ) {
        parent::__construct($priority);
    }

    public function generateRuleVariants(string $vnr): array
    {
        $variants = [];
        $withoutDash = str_replace('-', '', $vnr);

        // Add dash after specified number of characters
        if (strlen($withoutDash) > $this->chars) {
            $variant = substr($withoutDash, 0, $this->chars) . '-' . substr($withoutDash, $this->chars);
            if ($variant !== $vnr) {
                $variants[] = $variant;
            }
        }

        // Also try removing existing dashes
        if (str_contains($vnr, '-')) {
            $variants[] = $withoutDash;
        }

        return $variants;
    }
}
