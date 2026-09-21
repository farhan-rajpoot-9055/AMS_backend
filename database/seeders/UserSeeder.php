<?php

namespace Database\Seeders;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $superAdmin = User::where(['email' => 'superadmin@seebiz.com'])->first();
        if(!$superAdmin){
            DB  ::table('users')->insert([
                'name' => 'Super Admin',
                'email' => 'superadmin@seebiz.com',
                'password' => Hash::make('password'),
                'basic_role_id' => 0,
                'user_status' => 'confirmed',
                'user_active' => 'enabled',
                'created_at' => Carbon::now()->format('Y-m-d H:i:s'),
            ]);
        }
        $admin = User::where(['email' => 'admin@seebiz.com'])->first();
        if(!$admin){
            DB  ::table('users')->insert([
                'name' => 'Admin',
                'email' => 'admin@seebiz.com',
                'password' => Hash::make('password'),
                'basic_role_id' => 1,
                'user_status' => 'confirmed',
                'user_active' => 'enabled',
                'created_at' => Carbon::now()->format('Y-m-d H:i:s'),
            ]);
        }
    }
}
