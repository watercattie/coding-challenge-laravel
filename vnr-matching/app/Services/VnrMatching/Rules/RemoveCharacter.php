<?php

namespace App\Services\VnrMatching\Rules;

class RemoveCharacter extends AbstractRule
{
    public function __construct(
        private string $character,
        private ?int $insertPosition = null,
        int $priority = 60
    ) {
        parent::__construct($priority);
    }

    public function generateRuleVariants(string $vnr): array
    {
        $variants = [];
        $char = strtoupper($this->character);

        if (str_contains($vnr, $char)) {
            // Remove character
            $variants[] = str_replace($char, '', $vnr);
        } else if ($this->insertPosition !== null && strlen($vnr) >= $this->insertPosition) {
            // Insert character at position
            $variants[] = substr($vnr, 0, $this->insertPosition) . $char . substr($vnr, $this->insertPosition);
        }

        return $variants;
    }
}
