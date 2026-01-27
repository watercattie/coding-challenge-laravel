<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use App\Models\Vnr;
use App\Services\VnrMatching\Exceptions\AmbiguousVnrMatchException;
use App\Services\VnrMatching\VnrResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class VnrResolverTest extends TestCase
{
    use RefreshDatabase;

    private VnrResolver $resolver;

    protected function setUp(): void
    {
        parent::setUp();
        $this->resolver = app(VnrResolver::class);
    }

    #[Test]
    public function it_resolves_haftpflichtkasse_darmstadt_with_leading_zeros(): void
    {
        $company = Company::create([
            'name' => 'Haftpflichtkasse Darmstadt',
            'slug' => 'haftpflichtkasse-darmstadt',
        ]);

        $user = User::create([
            'first_name' => 'Max',
            'last_name' => 'Mustermann',
            'email' => 'max@example.com',
        ]);

        Vnr::create([
            'user_id' => $user->id,
            'company_id' => $company->id,
            'number' => '00654564',
        ]);

        // Test: 00654564 sollte gefunden werden
        $found = $this->resolver->getUserForVnr($company, '00654564');
        $this->assertNotNull($found);
        $this->assertEquals($user->id, $found->id);

        // Test: 654564 sollte auch gefunden werden
        $found = $this->resolver->getUserForVnr($company, '654564');
        $this->assertNotNull($found);
        $this->assertEquals($user->id, $found->id);

        // Test: 654-564 sollte auch gefunden werden
        $found = $this->resolver->getUserForVnr($company, '654-564');
        $this->assertNotNull($found);
        $this->assertEquals($user->id, $found->id);
    }

    #[Test]
    public function it_resolves_wwk_with_optional_prefix(): void
    {
        $company = Company::create([
            'name' => 'WWK',
            'slug' => 'wwk',
        ]);

        $user = User::create([
            'first_name' => 'Anna',
            'last_name' => 'Schmidt',
            'email' => 'anna@example.com',
        ]);

        Vnr::create([
            'user_id' => $user->id,
            'company_id' => $company->id,
            'number' => 'Q412548787',
        ]);

        // Test: Q412548787 sollte gefunden werden
        $found = $this->resolver->getUserForVnr($company, 'Q412548787');
        $this->assertNotNull($found);
        $this->assertEquals($user->id, $found->id);

        // Test: 412548787 sollte auch gefunden werden
        $found = $this->resolver->getUserForVnr($company, '412548787');
        $this->assertNotNull($found);
        $this->assertEquals($user->id, $found->id);
    }

    #[Test]
    public function it_resolves_axa_with_optional_prefix_and_suffix(): void
    {
        $company = Company::create([
            'name' => 'AXA Versicherung',
            'slug' => 'axa-versicherung',
        ]);

        $user = User::create([
            'first_name' => 'Thomas',
            'last_name' => 'Weber',
            'email' => 'thomas@example.com',
        ]);

        Vnr::create([
            'user_id' => $user->id,
            'company_id' => $company->id,
            'number' => '15154184714-000',
        ]);

        // Test: 15154184714-000 sollte gefunden werden
        $found = $this->resolver->getUserForVnr($company, '15154184714-000');
        $this->assertNotNull($found);
        $this->assertEquals($user->id, $found->id);

        // Test: 15154184714 sollte auch gefunden werden
        $found = $this->resolver->getUserForVnr($company, '15154184714');
        $this->assertNotNull($found);
        $this->assertEquals($user->id, $found->id);

        // Test: 99/15154184714 sollte auch gefunden werden
        $found = $this->resolver->getUserForVnr($company, '99/15154184714');
        $this->assertNotNull($found);
        $this->assertEquals($user->id, $found->id);
    }

    #[Test]
    public function it_resolves_ideal_versicherung_with_dash_and_leading_zeros(): void
    {
        $company = Company::create([
            'name' => 'Ideal Versicherung',
            'slug' => 'ideal-versicherung',
        ]);

        $user = User::create([
            'first_name' => 'Max',
            'last_name' => 'Mustermann',
            'email' => 'max.mustermann@example.com',
        ]);

        Vnr::create([
            'user_id' => $user->id,
            'company_id' => $company->id,
            'number' => '006674BA23',
        ]);

        // Test: 006674BA23 sollte gefunden werden
        $found = $this->resolver->getUserForVnr($company, '006674BA23');
        $this->assertNotNull($found);
        $this->assertEquals($user->id, $found->id);

        // Test: 6674BA23 sollte auch gefunden werden
        $found = $this->resolver->getUserForVnr($company, '6674BA23');
        $this->assertNotNull($found);
        $this->assertEquals($user->id, $found->id);

        // Test: 6674-BA23 sollte auch gefunden werden (Beispiel aus Aufgabe)
        $found = $this->resolver->getUserForVnr($company, '6674-BA23');
        $this->assertNotNull($found);
        $this->assertEquals($user->id, $found->id);
    }

    #[Test]
    public function it_resolves_die_bayerische_with_dash_and_remove_r(): void
    {
        $company = Company::create([
            'name' => 'die Bayerische',
            'slug' => 'die-bayerische',
        ]);

        $user = User::create([
            'first_name' => 'Julia',
            'last_name' => 'Becker',
            'email' => 'julia@example.com',
        ]);

        Vnr::create([
            'user_id' => $user->id,
            'company_id' => $company->id,
            'number' => '54501R784',
        ]);

        // Test: 54501R784 sollte gefunden werden
        $found = $this->resolver->getUserForVnr($company, '54501R784');
        $this->assertNotNull($found);
        $this->assertEquals($user->id, $found->id);

        // Test: 54501-R784 sollte auch gefunden werden
        $found = $this->resolver->getUserForVnr($company, '54501-R784');
        $this->assertNotNull($found);
        $this->assertEquals($user->id, $found->id);

        // Test: 54501784 sollte auch gefunden werden (R entfernt)
        $found = $this->resolver->getUserForVnr($company, '54501784');
        $this->assertNotNull($found);
        $this->assertEquals($user->id, $found->id);
    }

    #[Test]
    public function it_returns_null_when_no_match_found(): void
    {
        $company = Company::create([
            'name' => 'Ideal Versicherung',
            'slug' => 'ideal-versicherung',
        ]);

        $found = $this->resolver->getUserForVnr($company, 'NONEXISTENT123');
        $this->assertNull($found);
    }

    #[Test]
    public function it_handles_case_insensitivity(): void
    {
        $company = Company::create([
            'name' => 'Ideal Versicherung',
            'slug' => 'ideal-versicherung',
        ]);

        $user = User::create([
            'first_name' => 'Max',
            'last_name' => 'Mustermann',
            'email' => 'max@example.com',
        ]);

        Vnr::create([
            'user_id' => $user->id,
            'company_id' => $company->id,
            'number' => '006674BA23',
        ]);

        // Test: lowercase sollte auch funktionieren
        $found = $this->resolver->getUserForVnr($company, '6674-ba23');
        $this->assertNotNull($found);
        $this->assertEquals($user->id, $found->id);
    }

    #[Test]
    public function it_handles_spaces_in_input(): void
    {
        $company = Company::create([
            'name' => 'Ideal Versicherung',
            'slug' => 'ideal-versicherung',
        ]);

        $user = User::create([
            'first_name' => 'Max',
            'last_name' => 'Mustermann',
            'email' => 'max@example.com',
        ]);

        Vnr::create([
            'user_id' => $user->id,
            'company_id' => $company->id,
            'number' => '006674BA23',
        ]);

        // Test: mit Leerzeichen sollte auch funktionieren
        $found = $this->resolver->getUserForVnr($company, '6674 - BA23');
        $this->assertNotNull($found);
        $this->assertEquals($user->id, $found->id);
    }

    #[Test]
    public function it_throws_exception_when_vnr_matches_multiple_users(): void
    {
        $company = Company::create([
            'name' => 'Ideal Versicherung',
            'slug' => 'ideal-versicherung',
        ]);

        $user1 = User::create([
            'first_name' => 'Max',
            'last_name' => 'Mustermann',
            'email' => 'max@example.com',
        ]);

        $user2 = User::create([
            'first_name' => 'Anna',
            'last_name' => 'Schmidt',
            'email' => 'anna@example.com',
        ]);

        // Beide User haben VNRs die auf den gleichen Input matchen
        Vnr::create([
            'user_id' => $user1->id,
            'company_id' => $company->id,
            'number' => '006674BA23', // Mit führenden Nullen
        ]);

        Vnr::create([
            'user_id' => $user2->id,
            'company_id' => $company->id,
            'number' => '6674BA23', // Ohne führende Nullen
        ]);

        $this->expectException(AmbiguousVnrMatchException::class);

        // Beide VNRs matchen auf diesen Input
        $this->resolver->getUserForVnr($company, '6674-BA23');
    }
}
