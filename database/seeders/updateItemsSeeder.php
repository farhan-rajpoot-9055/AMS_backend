<?php

namespace Database\Seeders;

use App\Models\Item\Item;
use Illuminate\Database\Seeder;

class updateItemsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $items =Item::where(function ($query) {
                $query->where(function ($query) {
                    $query->whereNull('upc')
                        ->orWhere('upc','=','null')
                        ->whereNull('mpn')
                        ->orWhere('mpn','=','null')
                        ->whereNull('ean')
                        ->orWhere('ean','=','null')
                        ->whereNull('dimensions')
                        ->orWhere('dimensions','=','null')
                        ->whereNull('weight')
                        ->orWhere('weight','=','null')
                        ->whereNull('brand')
                        ->orWhere('brand','=','null')
                        ->whereNull('isbn')
                        ->orWhere('isbn','=','null')
                        ->whereNull('manufacturer')
                        ->orWhere('manufacturer','=','null');
                });
            })
            ->get();
        foreach ($items as $item){
            $data = [
                'upc' => "",
                'mpn' => "",
                'ean' => "",
                'dimensions' => "",
                'weight' => "",
                'isbn' => "",
                'brand' => "",
                'manufacturer' => ""
            ];
            $item->update($data);
        }
    }
}
