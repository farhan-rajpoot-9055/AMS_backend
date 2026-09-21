<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Account\Account;
use App\Models\Account\AccountCategory;
use App\Models\Account\AccountSubType;
use App\Models\Account\AccountType;
use App\Models\Organization\Organization;
use App\Models\Account\AdminAccount;
use App\Models\Item\Item;
use Illuminate\Database\Eloquent\Factories\Factory;

class ItemsInventoryAssetsAccount extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $organizations = Organization::where('platform_type', '["ims","books"]')->orWhere('platform_type', '["books"]')->get();
        foreach($organizations as $org){
            $account = ItemsInventoryAssetsAccountUpdate($org);
            echo "Organization ID = ". $org->id ." \r\n";
            echo "\t"."Account ID = ". $account->id ." \r\n";
            }
    }
}
