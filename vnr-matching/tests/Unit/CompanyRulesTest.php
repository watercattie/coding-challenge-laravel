<?php

namespace Tests\Unit;

use App\Models\Company;
use App\Services\VnrMatching\CompanyVnrRulesProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CompanyRulesTest extends TestCase
{
    use RefreshDatabase;

    private CompanyVnrRulesProvider $rulesProvider;

    protected function setUp(): void
    {
        parent::setUp();
        $this->rulesProvider = app(CompanyVnrRulesProvider::class);
    }

    #[Test]
    public function it_generates_haftpflichtkasse_candidates(): void
    {
        $company = Company::create([
            'name' => 'Haftpflichtkasse Darmstadt',
            'slug' => 'haftpflichtkasse-darmstadt',
        ]);

        $rule = $this->rulesProvider->getRuleForCompany($company);
        $candidates = $rule->generateCandidates('654564');

        $this->assertCount(3, $candidates);
        $this->assertContains('654564', $candidates);
        $this->assertContains('00654564', $candidates);
        $this->assertContains('654-564', $candidates);
    }

    #[Test]
    public function it_generates_wwk_candidates(): void
    {
        $company = Company::create([
            'name' => 'WWK',
            'slug' => 'wwk',
        ]);

        $rule = $this->rulesProvider->getRuleForCompany($company);
        $candidates = $rule->generateCandidates('412548787');

        $this->assertContains('412548787', $candidates);
        $this->assertContains('Q412548787', $candidates);
        $this->assertCount(2, $candidates);
    }

    #[Test]
    public function it_generates_axa_candidates(): void
    {
        $company = Company::create([
            'name' => 'AXA Versicherung',
            'slug' => 'axa-versicherung',
        ]);

        $rule = $this->rulesProvider->getRuleForCompany($company);
        $candidates = $rule->generateCandidates('15154184714');

        $this->assertCount(3, $candidates);
        $this->assertContains('15154184714', $candidates);
        $this->assertContains('15154184714-000', $candidates);
        $this->assertContains('99/15154184714', $candidates);
    }

    #[Test]
    public function it_generates_ideal_candidates(): void
    {
        $company = Company::create([
            'name' => 'Ideal Versicherung',
            'slug' => 'ideal-versicherung',
        ]);

        $rule = $this->rulesProvider->getRuleForCompany($company);
        $candidates = $rule->generateCandidates('6674BA23');

        $this->assertCount(3, $candidates);
        $this->assertContains('6674BA23', $candidates);
        $this->assertContains('006674BA23', $candidates);
        $this->assertContains('6674-BA23', $candidates);
    }

    #[Test]
    public function it_generates_bayerische_candidates(): void
    {
        $company = Company::create([
            'name' => 'die Bayerische',
            'slug' => 'die-bayerische',
        ]);

        $rule = $this->rulesProvider->getRuleForCompany($company);
        $candidates = $rule->generateCandidates('54501R784');

        $this->assertCount(3, $candidates);
        $this->assertContains('54501R784', $candidates);
        $this->assertContains('54501-R784', $candidates);
        $this->assertContains('54501784', $candidates);
    }
}
