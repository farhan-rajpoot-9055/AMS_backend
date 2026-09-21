<?php

namespace App\Services\Stock;

use App\Models\Item\Item;
use App\Models\Item\RawItem;
use App\Models\Stock;

class StockService
{
    /**
     * Checks item exist in particular warehouse or not
     *
     * @param $itemId
     * @param $warehouseId
     * @param $orgId
     * @return mixed
     */
    public static function doesStockExist($itemId, $warehouseId, $orgId=null)
    {
        $organizationId = ($orgId) ? $orgId : request()->get('_current_user')->current_organization_id;
        return Stock::where('item_id', $itemId)
            ->where('warehouse_id', $warehouseId)
            ->where('organization_id', $organizationId)
            ->exists();
    }

    /**
     * Creates a new empty stock for a particular item id and warehouse id
     *
     * @param $itemId
     * @param $warehouseId
     * @param $orgId
     * @return mixed
     */
    public static function createEmptyStock($itemId, $warehouseId, $orgId=null)
    {
        $organizationId = ($orgId) ? $orgId : request()->get('_current_user')->current_organization_id;
        $date = date('Y-m-d H:i:s');
        Stock::create([
            'opening_quantity' => 0,
            'physical_quantity' => 0,
            'accounting_quantity' => 0,
            'is_active' => 1,
            'created_by' => request()->get('_current_user')->id,
            'item_id' => $itemId,
            'warehouse_id' => $warehouseId,
            'organization_id' => $organizationId,
            'created_at' => convertTimeToUserZone($date, request()->get('_current_organization')->time_zone),
            'updated_at' => convertTimeToUserZone($date, request()->get('_current_organization')->time_zone),
            'platform_type' => config('app.platform_type'),
        ]);
    }

    /**
     * Updates stock quantity
     *
     * @param $itemId
     * @param $warehouseId
     * @param $adjustmentType
     * @param $quantityType
     * @param $orgId
     * @param $adjustedQuantity
     */
    public static function updateStockQuantity($itemId, $warehouseId, $adjustmentType, $quantityType, $adjustedQuantity, $orgId=null)
    {
        $organizationId = ($orgId) ? $orgId : request()->get('_current_user')->current_organization_id;
        $stock = Stock::where('item_id', $itemId)
            ->where('warehouse_id', $warehouseId)
            ->where('organization_id', $organizationId)
            ->first();

        if ($adjustmentType == 'increment') {
            $stock->update([
                'physical_quantity' => $quantityType == 'physical' ? $stock->physical_quantity + $adjustedQuantity : $stock->physical_quantity,
                'accounting_quantity' => $quantityType == 'accounting' ? $stock->accounting_quantity + $adjustedQuantity : $stock->accounting_quantity
            ]);
        }
        if ($adjustmentType == 'decrement') {
            $stock->update([
                'physical_quantity' => $quantityType == 'physical' ? $stock->physical_quantity - $adjustedQuantity : $stock->physical_quantity,
                'accounting_quantity' => $quantityType == 'accounting' ? $stock->accounting_quantity - $adjustedQuantity : $stock->accounting_quantity
            ]);
            self::updateRawItemStock($itemId, 'decrement', $adjustedQuantity, $organizationId, $quantityType);
        }
    }
    public static function updateRawItemStock($itemId, $adjustmentType, $adjustedQuantity, $organizationId, $quantityType){
        $item = Item::where(['id' => $itemId, 'organization_id' => $organizationId])
            ->with('raw_items')->first();
        if ($item) {
            foreach ($item->raw_items as $rawItem) {
                $rawItemQty = RawItem::where(['id' => $rawItem->id, 'organization_id' => $organizationId])->first();
                $consumedQuantity = $adjustedQuantity * $rawItem->pivot->quantity;
                /*if ($adjustmentType == 'increment'){
                    $rawItemQty->update(['remaining_stock' => $rawItem->remaining_stock + $consumedQuantity]);
                }*/
                //if ($adjustmentType == 'decrement') {
                $rawItemQty->update([
                    'physical_stock' => $quantityType == 'physical' ? $rawItemQty->physical_stock - $consumedQuantity :
                        $rawItemQty->physical_stock,
                   'accounting_stock' => $quantityType == 'accounting' ? $rawItemQty->accounting_stock-$consumedQuantity
                        : $rawItemQty->accounting_stock
                ]);
                //}
            }
        }
    }
}
