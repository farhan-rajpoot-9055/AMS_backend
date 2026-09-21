<?php

namespace Database\Seeders;

use App\Models\Account\ImsBmsAccountsPivot;
use App\Models\Organization\Organization;
use App\Services\Account\OldAccountMappingService;
use App\Services\Modules\ModulesPermissionsService;
use Illuminate\Database\Seeder;

class GetImsAccountsOfSharedOrganization extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $sharedOrganizations = Organization::where('platform_type',config('app.sharedImsBooks'))->get();
        foreach ($sharedOrganizations as $sharedOrganization){
            $imsBmsTableOrgIdExist = ImsBmsAccountsPivot::where('organization_id',$sharedOrganization->id)->first();
            if(!$imsBmsTableOrgIdExist){
                with(new ModulesPermissionsService())->getImsAccounts($sharedOrganization->id);
            }
            with(new OldAccountMappingService())->assignAccountsToOrganization($sharedOrganization,true);
            with(new OldAccountMappingService())->checkParentAccount($sharedOrganization,true);
            echo $sharedOrganization->name ."------------ Old Accounts added\n\r";
        }

    }
}
