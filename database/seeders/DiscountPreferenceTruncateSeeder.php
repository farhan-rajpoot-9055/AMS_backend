<?php

namespace Database\Seeders;

use App\Models\Preference;
use Illuminate\Database\Seeder;

class DiscountPreferenceTruncateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $discountPreferences = Preference::where('type','discount')->whereJsonContains('platform_type', config('app.platformtype_name'))->get();
        foreach ($discountPreferences as $discountPreference){
                $discountPreference['preferences'] = '{"no_discount":false,"at_individual_item_level":true,"at_transaction_level":false}';
                $discountPreference->save();
        }
        $this->command->warn('All Discount Preferences Updated :)');
    }
}
