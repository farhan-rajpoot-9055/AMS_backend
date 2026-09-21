<?php
namespace Database\Seeders;

use App\Models\Organization\Organization;
use App\Models\NumberPreference;
use App\Models\Item\Item;
use Illuminate\Database\Seeder;

class SkuPreferenceUpdateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $organizations = Organization::all();
        foreach ($organizations as $org){
            echo $org->id.' --- '.$org->name."\r\n";
            $itemsCount = Item::select('id','sku')->where('organization_id', $org->id)->count();
            $preference = NumberPreference::where('type', 'sku')->where('organization_id', $org->id)->first();
            if($preference){
                echo "sku preference found \r\n";
                $decodedPreference = json_decode($preference->preferences);
                $decodedPreference->startFromLocked = ($itemsCount === 0) ? 0 : 1;
                $decodedPreference->startFrom = ($decodedPreference->startFrom) ? $decodedPreference->startFrom : 100;
                $preference->update(['preferences' => json_encode($decodedPreference)]);
                echo "sku preference updated \r\n";
            }else{
                echo "sku preference not found \r\n";
            }
        }
    }
}
