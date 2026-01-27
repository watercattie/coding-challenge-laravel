<?php

namespace Tests\Unit;

use App\Services\VnrMatching\Rules\AllowDashAfterChars;
use App\Services\VnrMatching\Rules\AllowDashRemoval;
use App\Services\VnrMatching\Rules\AllowLeadingZeros;
use App\Services\VnrMatching\Rules\OptionalPrefix;
use App\Services\VnrMatching\Rules\OptionalSuffix;
use App\Services\VnrMatching\Rules\RemoveCharacter;
use App\Services\VnrMatching\VnrRulesFactory;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class VnrRulesFactoryTest extends TestCase
{
    private VnrRulesFactory $factory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->factory = new VnrRulesFactory;
    }

    #[Test]
    public function it_creates_allow_leading_zeros_rule(): void
    {
        $config = [
            'allow_leading_zeros' => true,
            'target_length' => 10,
        ];

        $rules = $this->factory->createFromConfig($config);

        $this->assertCount(1, $rules);
        $this->assertInstanceOf(AllowLeadingZeros::class, $rules[0]);
    }

    #[Test]
    public function it_creates_optional_prefix_rule(): void
    {
        $config = [
            'optional_prefix' => 'Q',
        ];

        $rules = $this->factory->createFromConfig($config);

        $this->assertCount(1, $rules);
        $this->assertInstanceOf(OptionalPrefix::class, $rules[0]);
    }

    #[Test]
    public function it_creates_optional_suffix_rule(): void
    {
        $config = [
            'optional_suffix' => '-000',
        ];

        $rules = $this->factory->createFromConfig($config);

        $this->assertCount(1, $rules);
        $this->assertInstanceOf(OptionalSuffix::class, $rules[0]);
    }

    #[Test]
    public function it_creates_allow_dash_after_chars_rule(): void
    {
        $config = [
            'allow_dash_after_3_digits' => true,
        ];

        $rules = $this->factory->createFromConfig($config);

        $this->assertCount(1, $rules);
        $this->assertInstanceOf(AllowDashAfterChars::class, $rules[0]);
    }

    #[Test]
    public function it_creates_allow_dash_removal_rule(): void
    {
        $config = [
            'allow_remove_dashes' => true,
        ];

        $rules = $this->factory->createFromConfig($config);

        $this->assertCount(1, $rules);
        $this->assertInstanceOf(AllowDashRemoval::class, $rules[0]);
    }

    #[Test]
    public function it_creates_remove_character_rule(): void
    {
        $config = [
            'remove_letter_r' => true,
        ];

        $rules = $this->factory->createFromConfig($config);

        $this->assertCount(1, $rules);
        $this->assertInstanceOf(RemoveCharacter::class, $rules[0]);
    }

    #[Test]
    public function it_creates_multiple_rules_for_complex_config(): void
    {
        $config = [
            'allow_leading_zeros' => true,
            'target_length' => 10,
            'allow_dash_after_4_chars' => true,
            'optional_prefix' => 'Q',
        ];

        $rules = $this->factory->createFromConfig($config);

        $this->assertGreaterThan(1, count($rules));
        $this->assertContainsOnlyInstancesOf(
            \App\Services\VnrMatching\Rules\AbstractRule::class,
            $rules
        );
    }
}
