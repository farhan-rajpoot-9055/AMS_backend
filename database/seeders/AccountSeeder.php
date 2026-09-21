<?php
namespace Database\Seeders;
use App\Models\Account\Account;
use App\Models\Account\OrganizationAccountsMappingPivot;
use App\Models\Organization\Organization;
use App\Models\User;
use App\Services\Account\OldAccountMappingService;
use Illuminate\Database\Seeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AccountSeeder extends Seeder
{
    protected $toTruncate = ['organization_accounts_mapping_pivot'];  // to Truncate both user and general table setting tables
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
        // truncate OrganizationAccountsMappingPivot table first because some new entries will be added
        //OrganizationAccountsMappingPivot::truncate();
        // map just books created organizations old accounts with new accounts
        // get just books created organizations
        //$organizations = Organization::whereJsonContains('platform_type',config('app.platformtype_name'))->get();
        /*$organizations = Organization::whereRaw('not json_contains(platform_type, \'["ims"]\')')->get();
        foreach($organizations as $org){
            $user = User::where('id',$org->owner_id)->first();
            $totalAccounts = Account::where('organization_id',$org->id)->get();
            echo $org->platform_type.' --> '.$org->id.' --> '.$org->name.' --> '.$user->name.' --> '.$user->email.' --> '.count($totalAccounts) ."\r\n";
            with(new OldAccountMappingService())->MapOldAccounts($org, true);
        }*/
        Schema::enableForeignKeyConstraints();
        Model::reguard();
    }
}
