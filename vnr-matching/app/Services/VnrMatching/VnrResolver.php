<?php

namespace App\Services\VnrMatching;

use App\Models\Company;
use App\Models\User;
use App\Models\Vnr;
use App\Services\VnrMatching\Exceptions\AmbiguousVnrMatchException;
use Illuminate\Support\Facades\Log;

class VnrResolver
{
    public function __construct(
        private CompanyVnrRulesProvider $rulesProvider
    ) {}

    /**
     * @throws AmbiguousVnrMatchException
     */
    public function getUserForVnr(Company $company, string $inputVnr): ?User
    {
        return $this->getMatchForVnr($company, $inputVnr)?->user;
    }

    /**
     * @throws AmbiguousVnrMatchException
     */
    public function getMatchForVnr(Company $company, string $inputVnr): ?Vnr
    {
        Log::debug('VnrResolver: Starting resolution', [
            'company' => $company->slug,
            'input_vnr' => $inputVnr,
        ]);

        $rule = $this->rulesProvider->getRuleForCompany($company);
        $candidates = $rule->generateCandidates($inputVnr);

        Log::debug('VnrResolver: Candidates generated', [
            'count' => count($candidates),
            'candidates' => $candidates,
        ]);

        $vnrs = Vnr::where('company_id', $company->id)
            ->whereIn('number', $candidates)
            ->get();

        if ($vnrs->isEmpty()) {
            Log::info('VnrResolver: No match found', [
                'company' => $company->slug,
                'input_vnr' => $inputVnr,
            ]);

            return null;
        }

        $userIds = $vnrs->pluck('user_id')->unique();

        if ($userIds->count() > 1) {
            Log::warning('VnrResolver: Ambiguous match - multiple users', [
                'company' => $company->slug,
                'input_vnr' => $inputVnr,
                'user_ids' => $userIds->toArray(),
            ]);

            throw new AmbiguousVnrMatchException(
                "VNR '{$inputVnr}' matched multiple users for company '{$company->name}'"
            );
        }

        $matchedVnr = $vnrs->first();

        Log::info('VnrResolver: Match found', [
            'company' => $company->slug,
            'input_vnr' => $inputVnr,
            'matched_vnr' => $matchedVnr->number,
            'user_id' => $matchedVnr->user_id,
        ]);

        return $matchedVnr;
    }
}
