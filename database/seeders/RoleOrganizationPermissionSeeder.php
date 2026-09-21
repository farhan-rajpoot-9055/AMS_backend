<?php


namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;


class RoleOrganizationPermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $roles = Role::whereJsonContains('platform_type','books')->get();
        //$roles = Role::where(['id'=>34])->get();
        foreach ($roles as $role){
            if($role->type!= 'super admin') {
                echo 'role id is ' . $role->id . ' --- ' . $role->name . ' --- ';
                $permissions = json_decode($role->permissions, true);
                // unset previous dashboard permissions

                // set previous dashboard permissions
                if(!isset($permissions['JournalView'])) {
                    $permissions['JournalView'] = false;
                }
                 if(!isset($permissions['LedgerView'])) {
                    $permissions['LedgerView'] = false;
                }
                 if(!isset($permissions['TrialBalanceView'])) {
                    $permissions['TrialBalanceView'] = false;
                }


                $role->permissions = json_encode($permissions, true);
                $role->update(['permissions'=> $role->permissions]);
                echo "role is updated.\r\n\r\n";
            }
        }
    }
}
