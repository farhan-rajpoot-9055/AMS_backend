<?php

namespace Database\Seeders;

use App\Models\Account\Account;
use App\Models\Organization\Organization;
use Illuminate\Database\Seeder;

class AccountsAddedByUpdateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
      Account::whereNull('admin_account_id')->update(['added_by' => 'user']);
        echo "Account added by user updated successfully :)  \r\n";
      Account::whereNotNull('admin_account_id')->update(['added_by' => 'system']);
        echo "Account added by system updated successfully :)  \r\n";
    }
}
