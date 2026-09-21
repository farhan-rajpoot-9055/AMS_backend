<?php
namespace Database\Seeders;

use App\Models\Contact\ContactAddress;
use App\Models\Organization\Organization;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;
use App\Models\Country;
use DB;
use Illuminate\Support\Facades\File;

class CountrySeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        /*DB::table('countries')->insert([
            [

                "country_code"=> "AF",
                "country_name"=> "Afghanistan",
                "is_active"=> 0
            ],
            [

                "country_code"=> "AL",
                "country_name"=> "Albania",
                "is_active"=> 0
            ],
            [

                "country_code"=> "DZ",
                "country_name"=> "Algeria",
                "is_active"=> 0
            ]
        ]);*/
        /*$json = File::get("database/data/countryList.json");
        $countrydata = json_decode($json, true);
        foreach ($countrydata as $country) {
            Country::create($country);
        }*/
        // in active duplicate countries
        //$allCountries = Country::orderBy('id', 'asc')->get();
        for($i=1;$i<=245;$i++){
            $country = Country::find($i);
            echo $country->id . ' --- '.$country->country_code. ' --- '.$country->country_name;
            //echo "\n\r";
            $countryFound = Country::where([
                'country_code'=>$country->country_code,
                'country_name' => $country->country_name,
            ])->orderBy('id', 'asc')->get();
            echo " --- ". count($countryFound);
            //echo "\n\r";
            if(count($countryFound) > 1) {
                echo " inside delete duplicate currency ---- ";
                //echo "\n\r";
                foreach ($countryFound as $index => $found) {
                    if($index == (count($countryFound)-1)){
                        break;
                    }
                    $countryId = $countryFound[$index+1]->id;
                    echo $countryId .' ------> '. $found->id;
                    echo "\n\r";
                    Organization::where(['country_id' => $countryId])->withTrashed()->update(['country_id' => $found->id]);
                    Warehouse::where(['country_id' => $countryId])->withTrashed()->update(['country_id' => $found->id]);
                    ContactAddress::where(['country_id' => $countryId])->withTrashed()->update(['country_id' => $found->id]);
                    Country::where(['id'=>$found->id])->update(['is_active' => 1]);
                    Country::where(['id'=>$countryId])->delete();
                }
            }else{
                echo "\r\n";
            }
        }
    }
}
