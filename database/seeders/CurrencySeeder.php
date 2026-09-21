<?php

namespace Database\Seeders;

use App\Models\Currency\GlobalCurrency;
use Illuminate\Database\Seeder;
use App\Models\Currency\Currency;
use DB;

class CurrencySeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
       /* $usDollar = Currency::where(['name' => 'US Dollar'])->first();
        if(!$usDollar){
        DB::table('currencies')->insert([
                'name' => 'US Dollar',
                'currency_code' => 'AF',
                'symbol' => '$',
                'exchange_rate' => 80,
                'created_by' => 1,
                'organization_id' => 1,
                'created_at' => '2017-11-11 03:44:25',
                'updated_at' => '2017-11-11 03:44:25',
                'deleted_at' => null
            ]);
        }

        $australianDollar = Currency::where(['name' => 'Australian Dollar'])->first();
        if(!$australianDollar){
            DB::table('currencies')->insert([
                'name' => 'Australian Dollar',
                'currency_code' => 'AL',
                'symbol' => '$',
                'exchange_rate' => 70,
                'created_by' => 1,
                'organization_id' => 1,
                'created_at' => '2017-12-11 03:44:25',
                'updated_at' => '2017-12-11 03:44:25',
                'deleted_at' => null
            ]);
        }

        $koreanWon = Currency::where(['name' => 'Korean Won'])->first();
        if(!$koreanWon){
            DB::table('currencies')->insert([
                'name' => 'Korean Won',
                'currency_code' => 'DZ',
                'symbol' => '₩',
                'exchange_rate' => 55,
                'created_by' => 1,
                'organization_id' => 1,
                'created_at' => '2017-10-11 04:44:25',
                'updated_at' => '2017-10-11 04:44:25',
                'deleted_at' => null
            ]);
        }*/
       // remove duplicate global currencies
        $allCurrencies = GlobalCurrency::orderBy('currency_code', 'asc')->get();
        foreach ($allCurrencies as $currency){
            echo $currency->id . ' --- '.$currency->name. ' --- '.$currency->symbol. ' --- '.$currency->currency_code;
            //echo "\n\r";
            $currencyFound = GlobalCurrency::where([
                'currency_code'=>$currency->currency_code,
                'name' => $currency->name,
            ])->orderBy('created_at', 'asc')->get();
            echo " --- ". count($currencyFound);
            echo "\n\r";
            if(count($currencyFound) > 1) {
                echo " inside delete duplicate currency";
                echo "\n\r";
                foreach ($currencyFound as $index => $found) {
                    if($index == 0){
                        continue;
                    }
                    $found->delete();
                }
            }
        }
    }
}
