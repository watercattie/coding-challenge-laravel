<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\User;
use App\Models\Vnr;
use Illuminate\Database\Seeder;

class VnrSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create users
        $user1 = User::firstOrCreate(
            ['email' => 'max.mueller@example.com'],
            ['first_name' => 'Max', 'last_name' => 'Müller']
        );

        $user2 = User::firstOrCreate(
            ['email' => 'anna.schmidt@example.com'],
            ['first_name' => 'Anna', 'last_name' => 'Schmidt']
        );

        $user3 = User::firstOrCreate(
            ['email' => 'thomas.weber@example.com'],
            ['first_name' => 'Thomas', 'last_name' => 'Weber']
        );

        $user4 = User::firstOrCreate(
            ['email' => 'julia.becker@example.com'],
            ['first_name' => 'Julia', 'last_name' => 'Becker']
        );

        $user5 = User::firstOrCreate(
            ['email' => 'oliver.fischer@example.com'],
            ['first_name' => 'Oliver', 'last_name' => 'Fischer']
        );

        // Create companies
        $haftpflichtkasse = Company::firstOrCreate(
            ['name' => 'Haftpflichtkasse Darmstadt'],
            ['slug' => 'haftpflichtkasse-darmstadt']
        );

        $wwk = Company::firstOrCreate(
            ['name' => 'WWK'],
            ['slug' => 'wwk']
        );

        $axa = Company::firstOrCreate(
            ['name' => 'AXA Versicherung'],
            ['slug' => 'axa-versicherung']
        );

        $ideal = Company::firstOrCreate(
            ['name' => 'Ideal Versicherung'],
            ['slug' => 'ideal-versicherung']
        );

        $bayerische = Company::firstOrCreate(
            ['name' => 'die Bayerische'],
            ['slug' => 'die-bayerische']
        );

        // Haftpflichtkasse: 00654564 = 654564 = 654-564
        Vnr::firstOrCreate(
            ['company_id' => $haftpflichtkasse->id, 'number' => '00654564'],
            ['user_id' => $user1->id]
        );
        Vnr::firstOrCreate(
            ['company_id' => $haftpflichtkasse->id, 'number' => '00123456'],
            ['user_id' => $user2->id]
        );
        Vnr::firstOrCreate(
            ['company_id' => $haftpflichtkasse->id, 'number' => '987654'],
            ['user_id' => $user3->id]
        );

        // WWK: Q412548787 = 412548787
        Vnr::firstOrCreate(
            ['company_id' => $wwk->id, 'number' => 'Q412548787'],
            ['user_id' => $user2->id]
        );
        Vnr::firstOrCreate(
            ['company_id' => $wwk->id, 'number' => '999888777'],
            ['user_id' => $user4->id]
        );
        Vnr::firstOrCreate(
            ['company_id' => $wwk->id, 'number' => 'Q555444333'],
            ['user_id' => $user5->id]
        );

        // AXA: 15154184714-000 = 15154184714 = 99/15154184714
        Vnr::firstOrCreate(
            ['company_id' => $axa->id, 'number' => '15154184714-000'],
            ['user_id' => $user3->id]
        );
        Vnr::firstOrCreate(
            ['company_id' => $axa->id, 'number' => '99/11223344555'],
            ['user_id' => $user1->id]
        );
        Vnr::firstOrCreate(
            ['company_id' => $axa->id, 'number' => '77788899900-000'],
            ['user_id' => $user4->id]
        );

        // Ideal: 006674BA23 = 6674BA23 = 6674-BA23
        Vnr::firstOrCreate(
            ['company_id' => $ideal->id, 'number' => '006674BA23'],
            ['user_id' => $user1->id]
        );
        Vnr::firstOrCreate(
            ['company_id' => $ideal->id, 'number' => '0001234XY56'],
            ['user_id' => $user2->id]
        );
        Vnr::firstOrCreate(
            ['company_id' => $ideal->id, 'number' => '9999AB1234'],
            ['user_id' => $user5->id]
        );

        // die Bayerische: 54501R784 = 54501-R784 = 54501784
        Vnr::firstOrCreate(
            ['company_id' => $bayerische->id, 'number' => '54501R784'],
            ['user_id' => $user2->id]
        );
        Vnr::firstOrCreate(
            ['company_id' => $bayerische->id, 'number' => '12345-A678'],
            ['user_id' => $user3->id]
        );
        Vnr::firstOrCreate(
            ['company_id' => $bayerische->id, 'number' => '99999C0000'],
            ['user_id' => $user4->id]
        );
    }
}
