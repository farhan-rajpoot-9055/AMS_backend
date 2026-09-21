<?php

namespace Database\Seeders;

use App\Models\Organization\Organization;
use Illuminate\Database\Seeder;

class UpdateOrganizationInventoryDateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $organizationIds = Organization::whereNull('inventory_start_date')->pluck('id');
        if(count($organizationIds) > 0){
        foreach ($organizationIds as $organizationId){
            $organization = Organization::where('id',$organizationId)->first();
            $organization->update(['inventory_start_date' => $organization->created_at]);
            echo 'Organization '.$organization->name.' inventory date updated '."\r\n";
        }
        }else{
            echo 'There is no organization with null inventory date  '."\r\n";
        }
    }
}
