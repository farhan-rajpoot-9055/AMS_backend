<?php

namespace App\Services\Receive;

use App\Models\ActivityLog;
use App\Models\Bill\Bill;
use App\Models\Bill\BillItemDetail;
use App\Models\Bill\BillReceive;
use App\Models\Item\Item;
use App\Models\PurchaseOrder\PurchaseOrder;
use App\Models\PurchaseOrder\PurchaseOrderItemDetail;
use App\Models\Receive\Receive;
use App\Models\Receive\ReceiveItemDetail;
use App\Models\Store\Store;
use App\Services\ActivityLogService;
use App\Services\NumberPreferenceService;
use App\Services\PurchaseOrder\PurchaseOrderService;
use App\Services\Stock\StockService;
use Seebiz\SummaryFieldsEnhancer\SummaryFieldsEnhancer as SummaryFields;
use DB;

class ReceiveService
{
    /**
     * @var Receive
     */
    private $receive;
    private $activityLogService;
    private $count = 0;

    /**
     * ReceiveService constructor.
     */
    public function __construct()
    {
        $this->receive = new Receive();
        $this->activityLogService = new ActivityLogService();
    }

    /**
     * Logs the activity of receive
     *
     * @param Receive $receive
     * @param $type
     * @param $description
     */
    public function logActivity(Receive $receive, $type, $description)
    {
        $purchaseOrder = PurchaseOrder::find($receive->purchase_order_id);
        $title = 'Receive ' . $type;
        $subject_id = $receive->id;
        $subject = 'receive';
        $model_name = "BillReceive";
        $model_key = $purchaseOrder->vendor_id;
        $this->activityLogService->store($title,$type,$subject_id,$subject,$description,$model_name,$model_key);
    }

    /**
     * Returns the purchase order no for next purchase order
     *
     * @return string
     */
    private function getNextReceiveNo($num = null)
    {
        $orgId = request()->get('_current_user')->current_organization_id;
        $nextReceiveNo = Receive::withTrashed()->where('organization_id', $orgId)->count() + 1;
        $nextReceiveNo = ($num) ? $nextReceiveNo+$num : $nextReceiveNo;
        $nextReceiveNo = str_pad($nextReceiveNo, 6, '0', STR_PAD_LEFT);
        $finalReceiveNo = with(new NumberPreferenceService())->getReceivePreference()->preferences->rcvFormat.'-'.$nextReceiveNo;
        while($this->getCheckReceiveNo($finalReceiveNo) === true){
            $nextReceiveNo = $nextReceiveNo + 1;
            $nextReceiveNo = str_pad($nextReceiveNo, 6, '0', STR_PAD_LEFT);
            $finalReceiveNo = with(new NumberPreferenceService())->getReceivePreference()->preferences->rcvFormat.'-'.$nextReceiveNo;
            continue;
        }
        return $finalReceiveNo;
    }

    private function getCheckReceiveNo($rcvNo){
        return Receive::withTrashed()->where('receive_no', $rcvNo)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->exists();
    }

    /**
     * Returns the purchase order receives
     *
     * @param $purchaseOrderId
     * @return mixed
     */
    public function getPurchaseOrderReceives($purchaseOrderId)
    {
        $receives = Receive::where('purchase_order_id', $purchaseOrderId)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->with([
                'receiveItemDetails' => function ($query) {
                    $query->setEagerLoads([
                        'item' => function ($query) {
                            $query->setEagerLoads([]);
                        }
                    ]);
                },
                'billReceives' => function ($query) {
                    $query->setEagerLoads([
                        'bill' => function ($query) {
                            $query->setEagerLoads([]);
                        }
                    ]);
                }
            ])
            ->orderBy('created_at', 'DESC')
            ->get();
        $purchaseOrderContact = PurchaseOrder::where('id', $purchaseOrderId) ->with([
            'vendor' => function ($query) {
                $query->select(['id', 'display_name', 'first_name', 'last_name', 'salutation', 'email']);
            }
        ])->first();
        if($receives){
            foreach($receives as $receive){
                $receive->vendor_name = $purchaseOrderContact->vendor->display_name;
                $receive->vendor_id = $purchaseOrderContact->vendor->id;
            }
        }
        return $receives;
    }

    /**
     * Returns the necessary data for receive creation
     *
     * @param null $purchaseOrderId
     * @return array
     */
    public function getPurchaseOrderReceiveCreateData($purchaseOrderId = null)
    {
        if (!$purchaseOrderId) {
            return [];
        }
        $purchaseOrder = PurchaseOrder::where('id', $purchaseOrderId)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->first();
        if (!$purchaseOrder) {
            abort(404, 'Purchase order not found.');
        }
        if ($purchaseOrder->status == 'cancelled') {
            abort(422, 'Sorry you can not receive a purchase order which is cancelled.');
        }
        if ($purchaseOrder->type == "dropship") {
            abort(422, 'Can not receive items from dropship type purchase order.');
        }
        $data = [];
        $data['receive_no'] = $this->getNextReceiveNo();
        $data['items_receivable_without_billed'] = array_values(PurchaseOrder::getPurchaseOrderItemListStat($purchaseOrderId)
            ->where('quantity_receivable_without_billed', '>', 0)->map(function ($item) {
                return collect($item->toArray())
                    ->only(
                        [
                            'purchase_order_id',
                            'purchase_order_item_detail_id',
                            'item_id',
                            'item_name',
                            'item_sku',
                            'item_unit',
                            'item_images',
                            'quantity_ordered',
                            'received_quantity',
                            'cancelled_quantity',
                            'quantity_receivable_without_billed'
                        ]
                    )
                    ->all();
            })->toArray());

        $data['receivable_bills'] = BillReceive::where('purchase_order_id', $purchaseOrderId)
            ->whereNull('receive_id')
            ->with([
                'bill' => function ($query) use ($purchaseOrderId) {
                    $query->setEagerLoads([
                        'billItemDetails' => function ($query) use ($purchaseOrderId) {
                            $query->where('purchase_order_id', $purchaseOrderId);
                            $query->setEagerLoads(['item' => function ($query) {}]);
                        }
                    ]);
                }
            ])
            ->get();
        $data['purchase_order_date'] = $purchaseOrder->order_date;
        return $data;
    }

    /**
     * Stores the purchase order receive [type unbilled]
     *
     * @param $data
     */
    private function purchaseOrderReceiveStoreUnbilled($data)
    {
        BillReceive::create([
            'purchase_order_id' => $this->receive->purchase_order_id,
            'receive_id' => $this->receive->id,
            'created_by' => request()->get('_current_user')->id,
            'organization_id' => request()->get('_current_user')->current_organization_id,
            'is_active' => 1,
            'platform_type' => config('app.platform_type'),
        ]);
        foreach ($data['items'] as $item) {
            $purchaseOrderItemDetail = PurchaseOrderItemDetail::find($item['purchase_order_item_detail_id']);
            ReceiveItemDetail::create([
                'receive_id' => $this->receive->id,
                'purchase_order_id' => $this->receive->purchase_order_id,
                'purchase_order_item_detail_id' => $item['purchase_order_item_detail_id'],
                'item_id' => $purchaseOrderItemDetail->item_id,
                'item_name' => $purchaseOrderItemDetail->item_name,
                'quantity' => $item['quantity'],
                'created_by' => request()->get('_current_user')->id,
                'organization_id' => request()->get('_current_user')->current_organization_id,
                'is_active' => 1,
                'platform_type' => config('app.platform_type'),
            ]);
        }
    }

    /**
     * Stores the purchase order receive [type billed]
     *
     * @param $data
     */
    private function purchaseOrderReceiveStoreBilled($data)
    {
        foreach ($data['bill_ids'] as $billId) {
            BillReceive::where('bill_id', $billId)->where('purchase_order_id', $this->receive->purchase_order_id)->first()->update([
                'receive_id' => $this->receive->id
            ]);
            $billItemDetails = BillItemDetail::where('bill_id', $billId)->where('purchase_order_id', $this->receive->purchase_order_id)->get();
            foreach ($billItemDetails as $billItem) {
                ReceiveItemDetail::create([
                    'receive_id' => $this->receive->id,
                    'purchase_order_id' => $this->receive->purchase_order_id,
                    'purchase_order_item_detail_id' => $billItem->purchase_order_item_detail_id,
                    'item_id' => $billItem->item_id,
                    'item_name' => $billItem->item_name,
                    'quantity' => $billItem->quantity,
                    'created_by' => request()->get('_current_user')->id,
                    'organization_id' => request()->get('_current_user')->current_organization_id,
                    'is_active' => 1,
                    'platform_type' => config('app.platform_type'),
                ]);
            }
        }
    }

    /**
     * Stores the purchase order receive
     *
     * @param $data
     * @param $purchaseOrderId
     * @return Receive
     */
    public function purchaseOrderReceiveStore($data, $purchaseOrderId)
    {
        $purchaseOrder = PurchaseOrder::where('id', $purchaseOrderId)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->first();
        if (!$purchaseOrder) {
            abort(404, 'Purchase order not found.');
        }
        if ($purchaseOrder->status == 'cancelled') {
            abort(422, 'Sorry you can not receive a purchase order which is cancelled.');
        }
        if ($purchaseOrder->type == "dropship") {
            abort(422, 'Can not receive items from dropship type purchase order.');
        }
        DB::beginTransaction();

        $this->receive = Receive::create([
            'receive_no' => $data['receive_no'],
            'purchase_order_id' => $purchaseOrderId,
            'receive_date' => $data['receive_date'],
            'warehouse_id' => $purchaseOrder->warehouse_id,
            'created_by' => request()->get('_current_user')->id,
            'organization_id' => request()->get('_current_user')->current_organization_id,
            'is_received_from_bill' => $data['type'] == 'billed' ? 1 : 0,
            'is_active' => 1,
            'platform_type' => config('app.platform_type'),
        ]);

        if ($data['type'] == 'unbilled') {
            $this->purchaseOrderReceiveStoreUnbilled($data);
        }

        if ($data['type'] == 'billed') {
            $this->purchaseOrderReceiveStoreBilled($data);
        }
        with(new PurchaseOrderService())->handlePurchaseOrderBillAndReceiveStatus($purchaseOrderId);

        DB::commit();
        return $this->receive;
    }

    /**
     * Destroys a particular receive
     *
     * @param $id
     */
    public function destroy($id)
    {
        $this->receive = Receive::where('id', $id)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->first();
        if (!$this->receive) {
            abort(404, 'Receive not found.');
        }
        $billReceives = BillReceive::where('receive_id', $this->receive->id)->whereNotNull('bill_id')->exists();
        if ($billReceives) {
            abort(422, 'This receive is related with bill, thus it can\'t be deleted.');
        }
        DB::beginTransaction();
        Receive::find($this->receive->id)->delete();
        ReceiveItemDetail::where('receive_id', $this->receive->id)->get()->each(function ($receiveItem) {
            $receiveItem->delete();
        });
        BillReceive::where('receive_id', $this->receive->id)->get()->each(function ($billReceive) {
            $billReceive->delete();
        });
        with(new PurchaseOrderService())->handlePurchaseOrderBillAndReceiveStatus($this->receive->purchase_order_id);

        DB::commit();
    }

    /**
     * Handles receive created event
     *
     * @param Receive $receive
     */
    public function handleReceiveCreated(Receive $receive)
    {
        $purchaseOrder = PurchaseOrder::find($receive->purchase_order_id);
        if ($purchaseOrder->status == 'draft') {
            $purchaseOrder->update([
                'status' => 'issued'
            ]);
        }
    }

    /**
     * Handles receive item detail created event
     *
     * @param ReceiveItemDetail $receiveItemDetail
     */
    public function handleReceiveItemDetailCreated(ReceiveItemDetail $receiveItemDetail)
    {
        $purchaseOrder = PurchaseOrder::find($receiveItemDetail->purchase_order_id);
        $purchaseOrderItemDetail = PurchaseOrderItemDetail::where('id', $receiveItemDetail->purchase_order_item_detail_id)
            ->first();
        $purchaseOrderItemDetail->update([
            'received_quantity' => $purchaseOrderItemDetail->received_quantity + $receiveItemDetail->quantity
        ]);
        if ($receiveItemDetail->item->inventory_type != 'inventory') {
            return;
        }
        if (!StockService::doesStockExist($receiveItemDetail->item_id, $purchaseOrder->warehouse_id)) {
            StockService::createEmptyStock($receiveItemDetail->item_id, $purchaseOrder->warehouse_id);
        }
        StockService::updateStockQuantity(
            $receiveItemDetail->item_id,
            $purchaseOrder->warehouse_id,
            'increment',
            'physical',
            $receiveItemDetail->quantity
        );
    }

    /**
     * Handles receive item detail deleted event
     *
     * @param ReceiveItemDetail $receiveItemDetail
     */
    public function handleReceiveItemDetailDeleted(ReceiveItemDetail $receiveItemDetail)
    {
        $purchaseOrder = PurchaseOrder::find($receiveItemDetail->purchase_order_id);
        $purchaseOrderItemDetail = PurchaseOrderItemDetail::where('id', $receiveItemDetail->purchase_order_item_detail_id)
            ->first();
        $purchaseOrderItemDetail->update([
            'received_quantity' => $purchaseOrderItemDetail->received_quantity - $receiveItemDetail->quantity
        ]);
        if ($receiveItemDetail->item->inventory_type != 'inventory') {
            return;
        }
        if (!StockService::doesStockExist($receiveItemDetail->item_id, $purchaseOrder->warehouse_id)) {
            StockService::createEmptyStock($receiveItemDetail->item_id, $purchaseOrder->warehouse_id);
        }
        StockService::updateStockQuantity(
            $receiveItemDetail->item_id,
            $purchaseOrder->warehouse_id,
            'decrement',
            'physical',
            $receiveItemDetail->quantity
        );
    }

}