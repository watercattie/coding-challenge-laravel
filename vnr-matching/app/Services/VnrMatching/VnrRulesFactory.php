<?php

namespace App\Services\VnrMatching;

use App\Services\VnrMatching\Rules\AbstractRule;
use App\Services\VnrMatching\Rules\AllowDashAfterChars;
use App\Services\VnrMatching\Rules\AllowDashRemoval;
use App\Services\VnrMatching\Rules\AllowLeadingZeros;
use App\Services\VnrMatching\Rules\OptionalPrefix;
use App\Services\VnrMatching\Rules\OptionalSuffix;
use App\Services\VnrMatching\Rules\RemoveCharacter;

class VnrRulesFactory
{
    /**
     * @var array<string, callable>
     */
    private array $ruleMapping;

    public function __construct()
    {
        $this->ruleMapping = [
            'remove_letter_r' => fn (array $config) => new RemoveCharacter(
                'R',
                $config['r_insert_position'] ?? null
            ),
            'allow_dash_after_3_digits' => fn () => new AllowDashAfterChars(3),
            'allow_dash_after_4_chars' => fn () => new AllowDashAfterChars(4),
            'allow_remove_dashes' => fn () => new AllowDashRemoval(),
            'allow_dash' => fn () => new AllowDashRemoval(),
            'optional_prefix' => fn (array $config) => new OptionalPrefix($config['optional_prefix']),
            'optional_suffix' => fn (array $config) => new OptionalSuffix($config['optional_suffix']),
            'allow_leading_zeros' => fn (array $config) => new AllowLeadingZeros(
                $config['target_length'] ?? 10
            ),
        ];
    }

    /**
     * @return AbstractRule[]
     */
    public function createFromConfig(array $config): array
    {
        $rules = [];

        foreach ($this->ruleMapping as $key => $factory) {
            if ($this->shouldCreateRule($config, $key)) {
                $rules[] = $factory($config);
            }
        }

        // Nach Priorität sortieren (niedrig → hoch)
        usort($rules, fn (AbstractRule $a, AbstractRule $b) => $a->priority() <=> $b->priority());

        return $rules;
    }

    private function shouldCreateRule(array $config, string $key): bool
    {
        if (! isset($config[$key])) {
            return false;
        }

        if (is_bool($config[$key])) {
            return $config[$key];
        }

        return true;
    }
}
