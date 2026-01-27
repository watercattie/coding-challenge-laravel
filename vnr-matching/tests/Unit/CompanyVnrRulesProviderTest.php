<?php

namespace Tests\Unit;

use App\Models\Company;
use App\Services\VnrMatching\CompanyVnrRulesProvider;
use App\Services\VnrMatching\Rules\HaftpflichtkasseRule;
use App\Services\VnrMatching\Rules\WwkRule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CompanyVnrRulesProviderTest extends TestCase
{
    use RefreshDatabase;

    private CompanyVnrRulesProvider $provider;

    protected function setUp(): void
    {
        parent::setUp();
        $this->provider = new CompanyVnrRulesProvider;
    }

    #[Test]
    public function it_returns_correct_rule_for_company(): void
    {
        $haftpflichtkasse = Company::create([
            'name' => 'Haftpflichtkasse Darmstadt',
            'slug' => 'haftpflichtkasse-darmstadt',
        ]);

        $wwk = Company::create([
            'name' => 'WWK',
            'slug' => 'wwk',
        ]);

        $this->assertInstanceOf(HaftpflichtkasseRule::class, $this->provider->getRuleForCompany($haftpflichtkasse));
        $this->assertInstanceOf(WwkRule::class, $this->provider->getRuleForCompany($wwk));
    }

    #[Test]
    public function it_throws_exception_for_unknown_company(): void
    {
        $unknown = Company::create([
            'name' => 'Unknown Insurance',
            'slug' => 'unknown-insurance',
        ]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('No rule configured for company: unknown-insurance');

        $this->provider->getRuleForCompany($unknown);
    }
}
