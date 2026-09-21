<?php

namespace Database\Seeders;

use App\Models\Account\AccountGroup;
use App\Models\Organization\Organization;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PaidThroughSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $notPaidThroughOrgIds = AccountGroup::where('type', '!=' ,'paid_through')->pluck('organization_id')->toArray();
        $orgIds = array_unique($notPaidThroughOrgIds);
        $organizations = Organization::whereIn('id',$orgIds)->get();
        foreach ($organizations as $organization){
            $ownerId = $organization->owner_id;
            $data = [
                [
                    "name" => "Bank",
                    "type" => "paid_through",
                    "deletable" => 0,
                    "platform_type" => config('app.platform_type'),
                    "is_active" => 1,
                    "created_by" => $ownerId,
                    "organization_id" => $organization->id,
                    "created_at" => date("Y-m-d H:i:s")
                ],
                [
                    "name" => "Cash",
                    "type" => "paid_through",
                    "deletable" => 0,
                    "platform_type" => config('app.platform_type'),
                    "is_active" => 1,
                    "created_by" => $ownerId,
                    "organization_id" => $organization->id,
                    "created_at" => date("Y-m-d H:i:s")
                ],
                [
                    "name" => "Other Current Liability",
                    "type" => "paid_through",
                    "deletable" => 0,
                    "platform_type" => config('app.platform_type'),
                    "is_active" => 1,
                    "created_by" => $ownerId,
                    "organization_id" => $organization->id,
                    "created_at" => date("Y-m-d H:i:s")
                ]
            ];
            $old = AccountGroup::where('organization_id' ,  $organization->id)->Where('type', 'paid_through')->get();
            if(count($old) == 0){
               AccountGroup::insert($data);
            }
        }
    }
}
