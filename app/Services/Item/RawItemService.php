<?php

namespace App\Services\Item;

use App\Models\Bill\BillItemDetail;
use App\Models\Invoice\Invoice;
use App\Models\Invoice\InvoiceItemDetail;
use App\Models\Item\RawItem;
use App\Models\Organization\Organization;
use App\Models\PurchaseOrder\PurchaseOrder;
use App\Models\PurchaseOrder\PurchaseOrderItemDetail;
use App\Models\SalesOrder\SalesOrder;
use App\Models\SalesOrder\SalesOrderItemDetail;
use App\Services\ActivityLogService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class RawItemService
{
    private $activityLogService;

    public function __construct()
    {
        $this->activityLogService = new ActivityLogService();
    }

    public function list($sortBy = 'created_at', $orderBy = 'desc', $filter = 'all', $view = null, $search = null, $page = null)
    {
        $items = RawItem::where('organization_id', request()->get('_current_user')->current_organization_id);
        switch ($filter) {
            case 'active':
                $items = $items->where('is_active', 1);
                break;
            case 'inactive':
                $items = $items->where('is_active', 0);
                break;
        }
        if($search) {
            $search = addslashes($search);
            $search = str_replace("%","\%",$search);
            $items =  $items->where(function($query) use ($search){
                $query->where('name', 'like', '%' .$search. '%');
            })
                ->orderByRaw('CASE
                WHEN name LIKE "'.$search.'" THEN 1
                WHEN name LIKE "'.$search.'%" THEN 2
                WHEN name LIKE "%'.$search.'%" THEN 3
                ELSE 4
                END');
        }
            $items = $view ?
                $items->orderBy($sortBy, $orderBy)->paginate($view) :
                $items->orderBy($sortBy, $orderBy)->get();
        return [
            "items" => $items,
            "images_bucket" => env('AWS_S3_BUCKET'),
        ];
    }


    public function show($id)
    {
        $organizationId = request()->get('_current_user')->current_organization_id;
        if (!RawItem::doesItemExist($id, $organizationId)) {
            abort(404, 'There are no items registered by this id');
        }
        $itemInfo = RawItem::where('id', $id)
            ->where('organization_id', $organizationId)->with(['items' => function ($query) {
                $query->select(['name', 'sku','images']);
            }])->first();
        $itemInfo['stocks'] = $this->getRawItemStocks($id, $itemInfo, $organizationId);
        return $itemInfo;
    }

    public function getRawItemStocks($id, $itemInfo, $organizationId)
    {
        $openingStock = $itemInfo->opening_stock;
        $accountingStock = $itemInfo->accounting_stock;
        $physicalStock = $itemInfo->physical_stock;

        $saleOrdersExcludeFinal = SalesOrder::whereIn('status', ['draft', 'void', 'canceled'])
            ->where('organization_id', $organizationId)->get()->pluck('id')->toArray();

        // get all purchase_order ids(dropshipped and po status is draft)
        $purchaseOrdersDraftDropshippedFinal = PurchaseOrder::where('status', 'draft')->where('type', 'dropship')
            ->where('organization_id', $organizationId)->get()->pluck('id')->toArray();

        // get all po ids where type is dropshipped and po has fully billed
        $purchaseOrdersInclude = PurchaseOrder::where(["status"=>"issued", "bill_status"=>"billed", "type"=>"dropship"])
            ->where('organization_id', $organizationId)->get()->pluck('id')->toArray();
        $purchaseOrdersIncludeFinal = BillItemDetail::whereIn("purchase_order_id", $purchaseOrdersInclude)->where('organization_id', $organizationId)
            ->whereHas('bill', function ($query) use($organizationId) {
                return $query->where('organization_id', $organizationId)->whereNotIn('status', ['draft']);
            })->groupBy('purchase_order_id')->get()->pluck('purchase_order_id')->toArray();

        // get all invoices which are not count in item stock
        $invoicesExcludeFinal = Invoice::whereIn('status', ['draft'])
            ->where('organization_id', $organizationId)->get()->pluck('id')->toArray();
        $stockDropShipped = $issueStockDropShipped = $stockQuantity = $stockInvoiced = $stockShipped = $draftStockInvoiced = 0;
        foreach ($itemInfo->items as $item){
            $itemId = $item->pivot->item_id;
            $qty = (int)$item->pivot->quantity;
            // item quantity sum from sales_order_item_details where so is in 'draft', 'void', 'canceled' status
            $stockQuantity += (int)SalesOrderItemDetail::where(['item_id' => $itemId, 'organization_id' => $organizationId])
                ->whereNotIn('sales_order_id', $saleOrdersExcludeFinal)->sum('quantity') * $qty ?? 0;
            // item packed sum from sales_order_item_details where so is in 'draft', 'void', 'canceled' status
            //$stockPacked = (int)SalesOrderItemDetail::where(['item_id' => $itemId, 'organization_id' => $organizationId])
            //->whereNotIn('sales_order_id', $saleOrdersExcludeFinal)->sum('packed') ?? 0;
            // item shipped sum from sales_order_item_details where so is in 'draft', 'void', 'canceled' status
            $stockShipped += (int)SalesOrderItemDetail::where(['item_id' => $itemId, 'organization_id' => $organizationId])
                ->whereNotIn('sales_order_id', $saleOrdersExcludeFinal)->sum('shipped') * $qty ?? 0;
            // item dropshipped sum from sales_order_item_details where so is in 'draft', 'void', 'canceled' status
            $stockDropShipped += (int)SalesOrderItemDetail::where(['item_id' => $itemId, 'organization_id' => $organizationId])
                ->whereNotIn('sales_order_id', $saleOrdersExcludeFinal)->sum('dropshipped') * $qty ?? 0;
            // item (draft) dropshipped sum from purchase_order_item_details where po is in 'draft' status
            $draftStockDropShipped += (int)PurchaseOrderItemDetail::where(['item_id' => $itemId, 'organization_id' => $organizationId])
                ->whereIn('purchase_order_id', $purchaseOrdersDraftDropshippedFinal)->sum('quantity') * $qty ?? 0;
            // item dropshipped sum from purchase_order_item_details where po is in has billed fully
            $issueStockDropShipped += (int)PurchaseOrderItemDetail::where(['item_id' => $itemId, 'organization_id' => $organizationId])
                ->whereIn('purchase_order_id', $purchaseOrdersIncludeFinal)->sum('billed_quantity') * $qty ?? 0;
            //$stockNotShipped = $stockPacked - $stockShipped;
            if($stockDropShipped > 0){
                $stockDropShipped += $stockDropShipped - $draftStockDropShipped;
            }
            $stockInvoiced = (int)SalesOrderItemDetail::where(['item_id' => $id, 'organization_id' => $organizationId])
                ->whereNotIn('sales_order_id', $saleOrdersExcludeFinal)->sum('invoiced') * $qty ?? 0;
            $draftStockInvoiced += (int)InvoiceItemDetail::where(['item_id' => $id, 'organization_id' => $organizationId])
                ->whereNotIn('sales_order_id', $saleOrdersExcludeFinal)->whereIn('invoice_id', $invoicesExcludeFinal)->sum('quantity') * $qty ?? 0;
            $stockInvoiced += $stockInvoiced - $draftStockInvoiced;
        }
        $accountingStock = [
            'stock_on_hand' => $accountingStock + $stockDropShipped - $issueStockDropShipped ?? 0,
            'committed_stock' => ($stockQuantity - $stockInvoiced + ($stockDropShipped - $issueStockDropShipped)) ?? 0,
            'available_sale_stock' => ($accountingStock + ($stockDropShipped - $issueStockDropShipped) - ($stockQuantity - $stockInvoiced)) ?? 0,
            //'quantity' => $stockQuantity,
            //'invoiced' => $stockInvoiced,
        ];
        $physicalStock = [
            'stock_on_hand' => $physicalStock ?? 0,
            'committed_stock' => ($stockQuantity - $stockShipped - $stockDropShipped) ?? 0,
            'available_sale_stock' => ($physicalStock - ($stockQuantity - $stockShipped - $stockDropShipped)) ?? 0,
            //'quantity' => $stockQuantity,
            // 'shipped' => $stockShipped,
        ];

        return ['accounting_stock' => $accountingStock, 'physical_stock' => $physicalStock, 'opening_stock' => $openingStock];
    }

    public function getCreateData()
    {
        return $this->getItemFormData();
    }

    public function getItemFormData()
    {
        return [
            'item_units' => with(new ItemUnitService())->list(),
        ];
    }

    public function store($data, $import = false)
    {
        $s3BaseUrl = config('constants.AWS_S3_BUCKET_URL');
        $date = date('Y-m-d H:i:s');
        $organization = Organization::where('id', request()->get('_current_user')->current_organization_id)->first();
        if($organization->created_by_platform == config('constants.BOOKS')){
            $s3BaseUrl = config('constants.AWS_S3_BUCKET_URL_BMS');
        }

        $uploadedImages = [];
        $base64Images = [];
        if(!empty($data['base84Image'])){
            $base64Images = $this->uploadImages($data['base84Image']);
            $uploadedImages = array_merge($uploadedImages,$base64Images);
        }

        if (!empty($data['upload_images'])) {
            $uploadedImages = $this->uploadImagesToS3($data['upload_images'],null,$import);
        }
        $clone_images = [];
        if(isset($data['clone_status']) && $data['clone_status'] == 1 && isset($data['images']) && $data['images']){
            foreach ($data['images'] as $key => $img){
                $imgContents = file_get_contents($s3BaseUrl.$img);
                $imageInfo = getimagesize($s3BaseUrl.$img);
                if (isset($imageInfo['mime'])) {
                    $ext = explode("/",$imageInfo['mime']);
                    $clone_images[] = $this->uploadImagesToS3([$imgContents],$ext[1],true)[0];
                }
            }
        }
        $uploadedImages = array_merge($uploadedImages, $clone_images);
        if ($import) {
            if (isset($data['import_images'])) {
                $contents = array();
                if(count($data['import_images']) > 0 ){
                    $contents[0] = file_get_contents($data['import_images'][0]);
                    $imageInfo = getimagesize($data['import_images'][0]);
                    if (isset($imageInfo['mime'])) {
                        $ext = explode("/",$imageInfo['mime']);
                        $uploadedImages = $this->uploadImagesToS3($contents,$ext[1],$import);
                    }
                }
            }
        }
        DB::beginTransaction();

        $makeData = [
            'name' => $data['name'],
            'description' => isset($data['description']) ? $data['description'] : null,
            'images' => !empty($uploadedImages) ? json_encode($uploadedImages) : null,
            'unit' => isset($data['unit']) ? str_split($data['unit'],15)[0] : null,
            'is_active' => 1,
            'opening_stock' => isset($data['opening_stock']) ? $data['opening_stock'] : 0,
            'physical_stock' =>  isset($data['opening_stock']) ? $data['opening_stock'] : 0,
            'accounting_stock' =>  isset($data['opening_stock']) ? $data['opening_stock'] : 0,
            're_order_level' => isset($data['re_order_level']) ? $data['re_order_level'] : 0,
            'created_by' => request()->get('_current_user')->id,
            'organization_id' => request()->get('_current_user')->current_organization_id,

        ];
        $item = RawItem::create($makeData);
        $this->activityLogService->store(
            'Raw Item created',
            'created',
            $item->id,
            'raw_item',
            'Raw Item '.$item->name.' created',
            'RawItem');
        DB::commit();

        return [
            "message" => __('items.success_create'),
            "data" => $item
        ];
    }

    public function getEditData($itemId, $type='edit')
    {
        $item = $this->show($itemId);
        return array_merge(['item_details' => $item],$this->getItemFormData()            );
    }

    public function update($data, $itemId)
    {
        $organizationId = request()->_current_user->current_organization_id;
        $diskName = GetDiskNameByPlatformTypeById($organizationId);
        $editableItem = RawItem::where('id', $itemId)
            ->with(['items' => function ($query) {
                $query->select(['name', 'sku','images']);
            }])->where('organization_id', request()->get('_current_user')->current_organization_id)->first();
        if(!$editableItem){
            abort(422,'item not found');
        }
        $base64Images = [];
        if(!empty($data['base84Image'])){
            $base64Images = $this->uploadImages($data['base84Image']);
        }

        $uploadImages = [];
        if (!empty($data['upload_images'])) {
            $uploadImages = $this->uploadImagesToS3($data['upload_images'],null,false);
        }

        $uploadedImages = array_merge($uploadImages,$base64Images);

        if (!empty($data['images'])) {
            if (!empty($editableItem->images)) {
                $deletableImages = array_diff($editableItem->images, $data['images']);
                    foreach ($deletableImages as $imageToDelete) {
                        Storage::disk($diskName)->delete($imageToDelete);
                    }
            }
            $uploadedImages = array_merge($uploadedImages, $data['images']);
        }
        DB::beginTransaction();

        $makeData = [
            'name' => $data['name'],
            'description' => isset($data['description']) ? $data['description'] : null,
            'images' => !empty($uploadedImages) ? json_encode($uploadedImages) : null,
            'unit' => isset($data['unit']) ? str_split($data['unit'],15)[0] : null,
            //'is_active' => 1,
            're_order_level' => isset($data['re_order_level']) ? $data['re_order_level'] : 0,
            'created_by' => request()->get('_current_user')->id,
            'organization_id' => request()->get('_current_user')->current_organization_id,
        ];

        $editableItem->update($makeData);
        if(count($editableItem->items) == 0){
            $editableItem->update([
                'opening_stock' => isset($data['opening_stock']) ? $data['opening_stock'] : 0,
                'physical_stock' =>  isset($data['opening_stock']) ? $data['opening_stock'] : 0,
                'accounting_stock' =>  isset($data['opening_stock']) ? $data['opening_stock'] : 0
                ]);
        }
        $this->activityLogService->store(
            'Raw Item updated',
            'updated',
            $editableItem->id,
            'raw_item',
            'Raw Item '.$editableItem->name.' updated',
            'RawItem');
        DB::commit();
        return ["message" => __('items.success_update')];
    }


    /**
     * Delete an item
     *
     * @param $itemId
     */
    public function destroy($itemId,$type=null)
    {
        $organizationId = request()->get('_current_user')->current_organization_id;
        $item = RawItem::where('id', $itemId)->where('organization_id', $organizationId)
            ->with(['items' => function ($query) {
                $query->select(['name', 'sku','images']);
            }])->first();
        if (!$item) {
            if($type == null){
                abort(404, __('items.not_found'));
            }else{
             return 'continue';
            }
        }
        if(count($item->items) > 0){
            if($type == null){
                abort(422, 'Raw items associated with this item cannot be deleted');
            }else{
                return 'continue';
            }
        }

        DB::beginTransaction();
        $item->delete();
        $this->activityLogService->store(
            'Raw Item deleted',
            'deleted',
            $item->id,
            'raw_item',
            'Raw Item '.$item->name.' deleted',
            'RawItem');
        DB::commit();
        return ["message" => __('items.success_delete')];
    }

    /**
     * bulk delete items
     *
     * @param $deletableIds
     * @return array
     */
    public function bulkDestroy($deletableIds)
    {
        $organizationId = request()->get('_current_user')->current_organization_id;
        DB::beginTransaction();
        $count = 0;
        foreach ($deletableIds as $itemId) {
          $this->destroy($itemId,'bulk');
            $count++;
        }
        DB::commit();
        if($count == 0) {
            abort(422, __('items.ongoing_transaction_adjustment_item_cannot_delete'));
        }
        if (count($deletableIds) != $count) {
            return ["message" => __('items.success_delete_not_all_bulk')];
        }
        return ["message" => __('items.success_delete_all_bulk')];
    }

    /**
     * mark single item as either active or inactive depending on status
     *
     * @param $itemId
     */
    public function markAsActiveOrInactive($itemId, $status)
    {
        $item = RawItem::where('id', $itemId)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->with(['items' => function ($query) {
                $query->select(['name', 'sku','images']);
            }])
            ->first();

        if (!$item) {
            abort(404, __('items.not_found'));
        }
        if($status == 'active' && $item->is_active == 1){
            abort(422,'item already in active status');
        }elseif($status == 'inactive' && $item->is_active == 0){
            abort(422,'item already in inactive status');
        }
        if($status == 'inactive'){
            if(count($item->items) > 0){
                abort(422, 'Raw items associated with this item cannot be marked inactive');
            }
        }
        $item->update(['is_active' => $status == 'active' ? 1 : 0]);
        $this->activityLogService->store(
            'Raw Item marked '.$status,
            'updated',
            $item->id,
            'raw_item',
            'Raw Item '.$item->name.' marked '. $status,
            'RawItem');
        $message = ($status == 'active') ? __('items.success_marked_active') : __('items.success_marked_Inactive');
        return ["message" => $message];
    }

    /**
     * mark selected items as either active or inactive
     *
     * @param $item_ids
     */
    public function bulkMarkAsActiveOrInactive($item_ids, $status)
    {
        $items = RawItem::whereIn('id', $item_ids)->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->with(['items' => function ($query) {
                $query->select(['name', 'sku','images']);
            }])->get();
        foreach($items as $row){
            if($status == 'inactive'){
                if(count($row->items) > 0){
                   continue;
                }
            }
            $row->update(['is_active' => $status == 'active' ? 1 : 0]);
        }
        $message = ($status == 'active') ? __('items.success_marked_active') : __('items.success_marked_Inactive');
        return ["message" => $message];
    }
    public function updateOpeningStock($data)
    {
        foreach ($data['raw_items'] as $itemData){
            $item = RawItem::where(['id' => $itemData['raw_item_id'],'organization_id' => request()->get('_current_user')->current_organization_id])->first();
            if (!$item) {
                abort(404, __('items.not_found'));
            }
            $item->update([
                'physical_stock' => $item->physical_stock + $itemData['opening_stock'],
                'accounting_stock' => $item->accounting_stock + $itemData['opening_stock']
            ]);
            $this->activityLogService->store(
                'Raw Item stock updated',
                'updated',
                $item->id,
                'raw_item',
                'Raw Item '.$item->name.' stock updated by '.$itemData['opening_stock']. ' '. $item->unit,
                'RawItem');
        }

        return ["message" => 'item stock updated'];
    }

    public function uploadImages($images){
        $uploadedImages = [];
        $organizationId = request()->_current_user->current_organization_id;
        $diskName = GetDiskNameByPlatformTypeById($organizationId);
        foreach($images as $image){
            $imageInfo = explode(";base64,", $image);
            $imgExt = str_replace('data:image/', '', $imageInfo[0]);
            $image = str_replace(' ', '+', $imageInfo[1]);
            $fileName = preg_replace("/[^a-zA-Z]/", "", Hash::make(str_random(20)));
            $file = base64_decode($image);
            $name = $fileName .'.'. $imgExt;
            $filePath = 'raw-item-image/' . request()->get('_current_user')->id .
                '/' .
                $fileName.
                '.' .
                $imgExt;
            Storage::disk($diskName)->put($filePath,$file);
            $uploadedImages[] = $filePath;
        }
        return $uploadedImages;
    }

    public function uploadImagesToS3($files,$ext = null, $import = false)
    {
        $uploadedImages = [];
        $organizationId = request()->_current_user->current_organization_id;
        $diskName = GetDiskNameByPlatformTypeById($organizationId);
        foreach ($files as $file) {
            $img_ext = ($import) ? $ext : $file->getClientOriginalExtension();
            $fileName = preg_replace("/[^a-zA-Z]/", "", Hash::make(str_random(20)));
            $filePath = 'raw-item-image/' . request()->get('_current_user')->id . '/' . $fileName. '.' . $img_ext;
            Storage::disk($diskName)->put($filePath, $file);
            $uploadedImages[] = $filePath;
        }
        return $uploadedImages;
    }
}
