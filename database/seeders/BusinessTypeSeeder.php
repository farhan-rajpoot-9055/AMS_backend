<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use DB;
use App\Models\BusinessType;
use Illuminate\Support\Carbon;

class BusinessTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {

        $businessStructures = [
            [
                'name' => 'Sole Proprietor',
                'slug' => 'sole-proprietor',
                "form" => "1040",
                'description' => "You're a sole proprietor if you're the only one who runs your business. To report income or loss, you should use Schedule C (Form 1040).",
                'is_active' => 1,
                "sort_order"=> 0,
                'created_by' => null,
                'is_deleteable' => false,
                "platform_type" => config('app.platform_type')
            ],[
                'name' => 'Partnership / LLP',
                'slug' => 'partnership',
                "form" => "1065",
                'description' => "Select this business type if you're carrying out your business with two or more partners. Partnerships user Form 1065 to report their business income and loss.",
                'is_active' => 1,
                "sort_order"=> 1,
                'created_by' => null,
                'is_deleteable' => false,
                "platform_type" => config('app.platform_type')
            ],[
                'name' => 'LLC Single-Member',
                'slug' => 'single-member',
                "form" => null,
                'description' => null,
                'is_active' => 1,
                "sort_order"=> 2,
                'created_by' => null,
                'is_deleteable' => false,
                "platform_type" => config('app.platform_type')
            ],[
                'name' => 'LLC Multi-Member',
                'slug' => 'multi-member',
                "form" => null,
                'description' => null,
                'is_active' => 1,
                "sort_order"=> 3,
                'created_by' => null,
                'is_deleteable' => false,
                "platform_type" => config('app.platform_type')
            ],[
                'name' => 'Corporation',
                'slug' => 'c-corp',
                "form" => "1120",
                'description' => "A corporation that qualifies as a C-corp is taxed separately from its owners, rather than passing through to owners. C-corps report on Form 1120.",
                'is_active' => 1,
                "sort_order"=> 4,
                'created_by' => null,
                'is_deleteable' => false,
                "platform_type" => config('app.platform_type')
            ],[
                'name' => 'S-Corporation',
                'slug' => 's-corp',
                "form" => "1120S",
                'description' => "A corporation that elects to be an S-corp passes corporate income, loss, and taxes through to its shareholders and reports on Form 1120S.",
                'is_active' => 1,
                "sort_order"=> 5,
                'created_by' => null,
                'is_deleteable' => false,
                "platform_type" => config('app.platform_type')
            ],[
                'name' => 'Non-Profit',
                'slug' => 'non-Profit-Organization',
                "form" => "990",
                'description' => "Nonprofits are tax-exempt corporations that are focused on social causes rather than generating income. They use Form 990 to report their annual activity.",
                'is_active' => 1,
                "sort_order"=> 6,
                'created_by' => null,
                'is_deleteable' => false,
                "platform_type" => config('app.platform_type')
            ],[
                'name' => 'Other / None',
                'slug' => 'other',
                "form" => null,
                'description' => null,
                'is_active' => 1,
                "sort_order"=> 7,
                'created_by' => null,
                'is_deleteable' => false,
                "platform_type" => config('app.platform_type')
            ]
        ];
        $i = 0;
        foreach($businessStructures as $structure){
            $i++;
            $structure_available = BusinessType::where(['slug' => $structure['slug']])->first();
            if(!$structure_available) {
                BusinessType::create([
                    'name' => $structure['name'],
                    'slug' => $structure['slug'],
                    'form' => $structure['form'],
                    'description' => $structure['description'],
                    'is_active' => $structure['is_active'],
                    'sort_order' => $structure['sort_order'],
                    'created_by' => $structure['created_by'],
                    'is_deleteable' => $structure['is_deleteable'],
                    'platform_type' => $structure['platform_type']
                ]);
                echo $structure['name']." Business Structure created. \r\n";
            }else{
                $structure_available->update(
                    [
                        'name' => $structure['name'],
                        'description' => $structure['description'],
                    ]);
                echo $structure['name']." Basic Account Type found. \r\n";
            }
        }
        
        
    }
}
