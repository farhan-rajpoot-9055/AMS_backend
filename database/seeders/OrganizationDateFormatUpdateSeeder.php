<?php

namespace Database\Seeders;

use App\Models\Organization\Organization;
use Illuminate\Database\Seeder;

class OrganizationDateFormatUpdateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $imsOrganizations = Organization::WhereJsonContains('platform_type',config('app.ims'))->get();
        foreach ($imsOrganizations as $imsOrganization){
            $imsOrganization->update([
                'date_format' => 'long6'
            ]);
        }

        $allOrganizations = Organization::all();
        foreach ($allOrganizations as $allOrganization){
            $allOrganization->update([
                'date_separator' => '/'
            ]);
        }

        $booksOrganizations = Organization::where('platform_type', config('app.platform_type'))->get();
        foreach ($booksOrganizations as $booksOrganization){
            $booksOrganization->update([
                'date_format' => 'medium2'
            ]);
        }
    }
}
