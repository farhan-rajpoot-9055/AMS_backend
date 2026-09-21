<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use App\Models\Organization\OrganizationUser;
use DB;

class OrganizationUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $org_user_count = OrganizationUser::count();
        if($org_user_count == 0) {
            DB::table('organization_user')->insert([
                [

                    'user_id' => 1,
                    'role_id' => 1,
                    'organization_id' => 1,
                    'platform_type' => config('app.platform_type'),
                    'created_by_platform' => config('app.platform_type'),
                    'created_at' => '2017-10-10 23:13:23',
                    'updated_at' => '2017-10-10 23:13:23',
                    'deleted_at' => null
                ]
            ]);
        }
    }
}
