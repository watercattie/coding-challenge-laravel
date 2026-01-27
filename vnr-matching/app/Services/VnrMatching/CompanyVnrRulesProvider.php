<?php

namespace App\Services\VnrMatching;

use App\Models\Company;

class CompanyVnrRulesProvider
{
    public function __construct(
        private VnrRulesFactory $factory
    ) {}

    /**
     * @return \App\Services\VnrMatching\Rules\AbstractRule[]
     *
     * @throws \InvalidArgumentException
     */
    public function getRulesForCompany(Company $company): array
    {
        $config = config('vnr-rules.'.$company->slug);

        if (!$config) {
            throw new \InvalidArgumentException("No rules for company: {$company->slug}");
        }

        return $this->factory->createFromConfig($config);
    }
}
