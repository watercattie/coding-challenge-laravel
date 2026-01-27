<?php

namespace App\Services\VnrMatching;

use App\Models\Company;
use App\Services\VnrMatching\Rules\AbstractCompanyRule;
use App\Services\VnrMatching\Rules\AxaRule;
use App\Services\VnrMatching\Rules\BayerischeRule;
use App\Services\VnrMatching\Rules\HaftpflichtkasseRule;
use App\Services\VnrMatching\Rules\IdealRule;
use App\Services\VnrMatching\Rules\WwkRule;
use InvalidArgumentException;

class CompanyVnrRulesProvider
{
    /** @var array<string, class-string<AbstractCompanyRule>> */
    private const COMPANY_RULES = [
        'haftpflichtkasse-darmstadt' => HaftpflichtkasseRule::class,
        'wwk' => WwkRule::class,
        'axa-versicherung' => AxaRule::class,
        'ideal-versicherung' => IdealRule::class,
        'die-bayerische' => BayerischeRule::class,
    ];

    /**
     * @throws InvalidArgumentException
     */
    public function getRuleForCompany(Company $company): AbstractCompanyRule
    {
        $ruleClass = self::COMPANY_RULES[$company->slug] ?? null;

        if ($ruleClass === null) {
            throw new InvalidArgumentException("No rule configured for company: {$company->slug}");
        }

        return new $ruleClass;
    }
}
