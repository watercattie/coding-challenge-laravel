<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Services\VnrMatching\VnrResolver;
use Illuminate\Console\Command;

class VnrResolveDemo extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'vnr:resolve {companyId : ID of the company} {inputVnr : The VNR to search for}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Demo: Resolve a VNR to find the associated user';

    /**
     * Execute the console command.
     */
    public function handle(VnrResolver $resolver): int
    {
        $companyId = $this->argument('companyId');
        $inputVnr = $this->argument('inputVnr');

        $company = Company::find($companyId);
        if (! $company) {
            $this->error("Company with ID {$companyId} not found.");

            return 1;
        }

        $this->info("Searching for VNR '{$inputVnr}' in company: {$company->name}");
        $this->newLine();

        try {
            $result = $resolver->getMatchForVnr($company, $inputVnr);

            if (! $result) {
                $this->warn('✗ No user found for this VNR.');

                return 1;
            }

            $this->info('✓ User found!');
            $this->line("  Matched VNR in DB: <comment>{$result->number}</comment>");
            $this->newLine();
            $this->table(
                ['ID', 'First Name', 'Last Name', 'Email'],
                [[
                    $result->user->id,
                    $result->user->first_name,
                    $result->user->last_name,
                    $result->user->email,
                ]]
            );

            return 0;
        } catch (\Exception $e) {
            $this->error("Error: {$e->getMessage()}");

            return 1;
        }
    }
}
