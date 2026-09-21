<?php

namespace Database\Seeders;

use App\Models\DeploymentTime;
use Illuminate\Database\Seeder;

class DeploymentTimeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $deployments= DeploymentTime::where('is_active',1)->get();
        foreach ($deployments as $deployment){
            $deployment->is_active= 0;
            $deployment->save();
        }
        $dep = DeploymentTime::create([
            'is_active' => 1,
            'platform_type' => config('app.platform_type'),
            'created_at' => date("Y-m-d H:i:s")
        ]);
        echo "deployment time seeder created at ".$dep->created_at . "\r\n";
    }
}
