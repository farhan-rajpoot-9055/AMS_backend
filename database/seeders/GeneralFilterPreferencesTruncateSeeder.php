<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class GeneralFilterPreferencesTruncateSeeder extends Seeder
{
    protected $toTruncate = ['general_filter_preferences' , 'user_filter_preferences'];
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        Model::unguard();

        Schema::disableForeignKeyConstraints();

        foreach($this->toTruncate as $table) {
            DB::table($table)->truncate();
        }

        Schema::enableForeignKeyConstraints();

        $this->call(GeneralFilterPreferencesSeeder::class);

        Model::reguard();
    }
}
