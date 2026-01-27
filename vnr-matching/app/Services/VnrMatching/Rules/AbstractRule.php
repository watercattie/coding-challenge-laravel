<?php

namespace App\Services\VnrMatching\Rules;

abstract class AbstractRule
{
    public function __construct(private int $priority) {}

    /**
     * @param  string  $normalized
     * @return array
     */
    abstract public function generateRuleVariants(string $normalized): array;

    public function priority(): int
    {
        return $this->priority;
    }
}
