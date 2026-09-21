<?php

namespace Database\Seeders;

use App\Models\Category\Category;
use App\Models\Category\GeneralCategory;
use Illuminate\Database\Seeder;

class GeneralCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
       /* $categories = array(
            array('name' => 'Home'),
            array('name' => 'Kitchen'),
            array('name' => 'Beauty'),
            array('name' => 'Personal'),
            array('name' => 'Car'),
            array('name' => 'Clothing'),
            array('name' => 'Shoes',),
            array('name' => 'Jewelry'),
            array('name' => 'Toys'),
            array('name' => 'Games'),
            array('name' => 'Health'),
            array('name' => 'Household'),
            array('name' => 'Baby Care'),
            array('name' => 'Electronics'),
            array('name' => 'Sports'),
            array('name' => 'Outdoors'),
            array('name' => 'Pet Supplies'),
            array('name' => 'Office Supplies'),

        );
        foreach($categories as $key => $category){
            GeneralCategory::firstOrCreate([
                'name'  => $category['name'],
                'slug'  => str_replace(' ', '-', strtolower($category['name'])),
                'status'=> 0,
            ]);
        }*/
       // update special character and emojis categories
        echo "General Category --------------> \r\n";
        $genCategories = GeneralCategory::all();
        foreach($genCategories as $gCat){
            echo "$gCat->id --> $gCat->name ---> ";
            $find = preg_match('/[^\p{L}]/u', $gCat->name, $output);
            if ($find == 1) {
                echo "find --->";
                $gCat->name = preg_replace('/[^\x00-\x7F]/', 'A', $gCat->name);
                $gCat->update([
                    'name' => $gCat->name,
                    'slug' => str_replace([' ', '/', '@', '.', ',', '&'], '-', strtolower($gCat->name)),
                ]);
                echo " $gCat->name replaced";
            }
            echo "\r\n";
        }
        // update special character and emojis categories
        echo "Category --------------> \r\n";
        $categories = Category::all();
        foreach($categories as $cat){
            echo "$cat->id --> $cat->name ---> ";
            $find = preg_match('/[^\p{L}]/u', $cat->name, $output);
            if ($find == 1) {
                echo "find --->";
                $cat->name = preg_replace('/[^\x00-\x7F]/', 'A', $cat->name);
                $cat->update([
                    'name' => $cat->name,
                    'slug' => str_replace([' ', '/', '@', '.', ',', '&'], '-', strtolower($cat->name)),
                ]);
                echo " $cat->name replaced";
            }
            echo "\r\n";
        }
    }
}
