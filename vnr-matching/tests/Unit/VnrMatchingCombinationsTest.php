<?php

namespace Tests\Unit;

use App\Services\VnrMatching\Rules\AxaRule;
use App\Services\VnrMatching\Rules\BayerischeRule;
use App\Services\VnrMatching\Rules\HaftpflichtkasseRule;
use App\Services\VnrMatching\Rules\IdealRule;
use App\Services\VnrMatching\Rules\WwkRule;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Tests dass jede Input-Variante alle erwarteten Candidates generiert.
 */
class VnrMatchingCombinationsTest extends TestCase
{
    #[Test]
    public function haftpflichtkasse_generates_all_formats_from_any_input(): void
    {
        $rule = new HaftpflichtkasseRule;
        $expected = ['654564', '00654564', '654-564'];

        foreach ($expected as $input) {
            $candidates = $rule->generateCandidates($input);
            foreach ($expected as $format) {
                $this->assertContains($format, $candidates, "Input '{$input}' should generate '{$format}'");
            }
        }
    }

    #[Test]
    public function wwk_generates_all_formats_from_any_input(): void
    {
        $rule = new WwkRule;
        $expected = ['412548787', 'Q412548787'];

        foreach ($expected as $input) {
            $candidates = $rule->generateCandidates($input);
            foreach ($expected as $format) {
                $this->assertContains($format, $candidates, "Input '{$input}' should generate '{$format}'");
            }
        }
    }

    #[Test]
    public function axa_generates_all_formats_from_any_input(): void
    {
        $rule = new AxaRule;
        $expected = ['15154184714', '15154184714-000', '99/15154184714'];

        foreach ($expected as $input) {
            $candidates = $rule->generateCandidates($input);
            foreach ($expected as $format) {
                $this->assertContains($format, $candidates, "Input '{$input}' should generate '{$format}'");
            }
        }
    }

    #[Test]
    public function ideal_generates_all_formats_from_any_input(): void
    {
        $rule = new IdealRule;
        $expected = ['6674BA23', '006674BA23', '6674-BA23'];

        foreach ($expected as $input) {
            $candidates = $rule->generateCandidates($input);
            foreach ($expected as $format) {
                $this->assertContains($format, $candidates, "Input '{$input}' should generate '{$format}'");
            }
        }
    }

    #[Test]
    public function bayerische_generates_all_formats_from_any_input(): void
    {
        $rule = new BayerischeRule;
        $expected = ['54501R784', '54501-R784', '54501784'];

        foreach ($expected as $input) {
            $candidates = $rule->generateCandidates($input);
            foreach ($expected as $format) {
                $this->assertContains($format, $candidates, "Input '{$input}' should generate '{$format}'");
            }
        }
    }
}
