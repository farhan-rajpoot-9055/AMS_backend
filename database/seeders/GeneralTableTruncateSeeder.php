<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class GeneralTableTruncateSeeder extends Seeder
{
    protected $toTruncate = ['general_table_settings','user_table_settings'];  // to Truncate both user and general table setting tables
//    protected $toTruncate = ['general_table_settings'];  // to Truncate general table setting table
//    protected  $modules = ['item','supplier','customer','estimates','invoices','payment-received','bills','credit-notes','bill-payment-received'];   // add module names whome record you want to delete
    protected  $modules = ['accounts'];   // add module names whome record you want to delete
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        Model::unguard();

        Schema::disableForeignKeyConstraints();

        // this loop is to truncate database table
        foreach($this->toTruncate as $table) {
            DB::table($table)->truncate();

        }
        //this loop is to delete specific module record fron user table setting
        foreach ($this->modules as $module){
            DB::table('user_table_settings')->where('slug',$module)->delete();
        }

        Schema::enableForeignKeyConstraints();

        $this->call(GeneralTableSettingSeeder::class);

        Model::reguard();
    }
}
