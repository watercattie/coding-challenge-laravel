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
        private CompanyVnrRulesProvider $rulesProvider,
        private VnrCandidateGenerator $generator
    ) {}

    /**
     * @throws AmbiguousVnrMatchException
     */
    public function getUserForVnr(Company $company, string $inputVnr): ?User
    {
        Log::debug('VnrResolver: Starting resolution', [
            'company' => $company->slug,
            'input_vnr' => $inputVnr,
        ]);

        $rules = $this->rulesProvider->getRulesForCompany($company);

        $candidates = $this->generator->generateCandidates($rules, $inputVnr);

        Log::debug('VnrResolver: Candidates generated', [
            'count' => count($candidates),
            'candidates' => $candidates,
        ]);

        $userIds = Vnr::where('company_id', $company->id)
            ->whereIn('number', $candidates)
            ->pluck('user_id')
            ->unique();

        if ($userIds->isEmpty()) {
            Log::info('VnrResolver: No match found', [
                'company' => $company->slug,
                'input_vnr' => $inputVnr,
            ]);

            return null;
        }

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

        $userId = $userIds->first();

        Log::info('VnrResolver: Match found', [
            'company' => $company->slug,
            'input_vnr' => $inputVnr,
            'user_id' => $userId,
        ]);

        return User::find($userId);
    }
}
