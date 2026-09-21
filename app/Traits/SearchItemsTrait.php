<?php
namespace App\Traits;

use App\Models\Contact\Contact;
use App\Models\Item\Item;
use Illuminate\Support\Facades\DB;

trait SearchItemsTrait
{
    private function getItems($view,$page,$search,$itemId,$orgId, $module = null){
        $items = Item::with(['stocks' => function ($query) {
            $query->setEagerLoads([]);
            $query->select(['id', 'item_id', 'warehouse_id', 'physical_quantity', 'accounting_quantity']);
        },
            'purchaseAccount','tax'
        ])
            ->select('*',DB::raw('(name) AS label'),DB::raw('(id) AS value'));
        if($module != 'report'){
            $items = $items->where('is_active', 1);
        }
        if($search){
            $search = addslashes($search);
            $items = $items->where(function($query) use ($search){
                $query->where('name', 'like', '%' .$search. '%')
                    ->orWhere('sku', 'like', '%' .$search. '%')
                    ->orWhere('upc', 'like', '%' .$search. '%')
                    ->orWhere('mpn', 'like', '%' .$search. '%')
                    ->orWhere('ean', 'like', '%' .$search. '%')
                    ->orWhere('isbn', 'like', '%' .$search. '%');
            })
                ->orderByRaw('CASE 
                WHEN name LIKE "'.$search.'%" THEN 1
                WHEN name LIKE "%'.$search.'%" THEN 2
                WHEN sku LIKE "'.$search.'%" THEN 3
                WHEN sku LIKE "%'.$search.'%" THEN 4
                ELSE 5
                END');
        }
        else{
            $items = $items->orderByRaw("CAST(name AS UNSIGNED), name asc");
        }
        if($itemId){
            $items = $items->where('id', $itemId);
        }
        $items =  ($page == -1) ? $items->where('organization_id', $orgId)->get() :
            $items->where('organization_id', $orgId)->paginate($view);
        return $items;
    }
}