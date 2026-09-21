<?php

namespace Database\Seeders;

use App\Models\Organization\Organization;
use App\Models\Preference;
use App\Services\OrganizationService;
use Illuminate\Database\Seeder;

class BooksPreferenceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
//        $sharedOrganizations = Organization::where('platform_type','["ims","books"]')->get();
//        $booksOrganizations = Organization::where('platform_type','["books"]')->get();
//        foreach($sharedOrganizations as $sharedOrganization){
//            $newSharedPreferences = with(new OrganizationService())
//                ->createDefaultPreference($sharedOrganization->owner_id, $sharedOrganization->id);
//        }
//        foreach($booksOrganizations as $booksOrganization){
//            $booksPreferences = Preference::where('organization_id',$booksOrganization->id)->get();
//            foreach ($booksPreferences as $booksPreference){
//            $booksPreference->forceDelete();
//            }
//            $newbooksPreferences = with(new OrganizationService())
//                ->createDefaultPreference($booksOrganization->owner_id, $booksOrganization->id);
//        }

        $preferences =  Preference::where('type','salereturnpolicy')->whereJsonContains('platform_type',config('app.platformtype_name'))
            ->orderBy('id','asc')
            ->get();
        foreach ($preferences as $preference) {


            $preferenceUpdate = Preference::where('id', $preference->id)
                ->WhereJsonContains('platform_type',config('app.platformtype_name'))->first();
            $preferenceUpdate->update(
                    [
                        'preferences' => '{"status": false, "adjustment": 0, "adjustement_criteria": "amount"}',
                    ]
                );
            echo $preference->organization_id .' Preferences Updated'."\n";
            }
    }

}
