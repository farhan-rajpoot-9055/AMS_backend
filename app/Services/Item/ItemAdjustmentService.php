<?php

namespace App\Services\Item;

use App\Models\Account\AccountGroup;
use App\Models\Item\Item;
use App\Models\Item\ItemAdjustment;
use App\Models\Item\ItemAdjustmentDetail;
use App\Models\Stock;
use App\Models\Warehouse;
use App\Services\Account\AccountService;
use App\Services\PreferenceService;
use Illuminate\Support\Facades\DB;
use Seebiz\SummaryFieldsEnhancer\SummaryFieldsEnhancer as SummaryFields;

class ItemAdjustmentService
{
    /**
     * @var PreferenceService
     */
    private $preferenceService;
    /**
     * @var
     */
    private $itemAdjustment;

    /**
     * ItemAdjustmentService constructor.
     */
    public function __construct()
    {
        $this->preferenceService = new PreferenceService();
    }

    /**
     * Fetches list of item adjustments
     *
     * @param string $sortBy
     * @param string $orderBy
     * @param null $view
     * @param null $search
     * @return mixed
     */
    public function list($sortBy = 'created_at', $orderBy = 'desc', $view = null, $search = null)
    {
        $itemAdjustmentList = ItemAdjustment::where('item_adjustments.organization_id', request()->get('_current_user')
            ->current_organization_id)
            ->with('itemAdjustmentCreatedBy:id,name,email,phone')
            ->with('warehouse')
            ->with(['account' => function ($query) {
                $query->setEagerLoads([]);
            }]);

        $itemAdjustmentList->orderBy($sortBy, $orderBy);

        if($search) {
            $itemAdjustmentList->whereIn('item_adjustments.id', ItemAdjustment::searchIds($search));
        }

        if ($view) {
            return $itemAdjustmentList->paginate($view);
        }
        return $itemAdjustmentList->get();
    }

    public function show($id)
    {
        if (!ItemAdjustment::doesItemAdjustmentExist($id, request()->get('_current_user')->current_organization_id)) {
            abort(404, 'There are no item adjustments registered by this id');
        }

        $itemAdjustment = ItemAdjustment::select('item_adjustments.id','item_adjustments.warehouse_id', 'item_adjustments.adjustment_date', 'item_adjustments.reference_no',
            'item_adjustments.reason', 'item_adjustments.description', 'item_adjustments.type as adjustment_type',
            'item_adjustments.account_id', 'item_adjustments..created_by')
            ->where('item_adjustments.organization_id', request()->get('_current_user')->current_organization_id)
            ->where('item_adjustments.id', $id)
            ->with('itemAdjustmentCreatedBy:id,name,email,phone')
            ->with(['account','warehouse'])
            ->with(['itemAdjustmentDetails' => function ($query) {
                $query->select(['item_adjustment_id', 'item_id', 'amount as adjusted_amount']);
            }, 'itemAdjustmentDetails.item' => function ($query) {
                $query->select(['sku', 'id', 'name as item_name', 'images', 'unit']);
            }, 'warehouse' => function ($query) {
                $query->select(['id', 'name', 'address', 'city', 'state']);
            }])->first();
        $wareHouseName = $itemAdjustment->warehouse->name;
        if($itemAdjustment->warehouse->city){
            $wareHouseName .= ', '.  $itemAdjustment->warehouse->city;
        }
        if($itemAdjustment->warehouse->state){
            $wareHouseName .= ', '.  $itemAdjustment->warehouse->state;
        }
        $itemAdjustment->warehouse_name = $wareHouseName;
        return $itemAdjustment;
    }

    /**
     * Fetches data needed to create a new item adjustment
     *
     * @return array
     */
    public function getCreateData()
    {
//        $accountGroupInfo = AccountGroup::where('organization_id', request()->get('_current_user')->current_organization_id)
//            ->where('type', 'purchase')
//            ->with('accounts')
//            ->orderBy('name','asc')
//            ->get();
        $accountGroupInfo = with(new AccountService())->getExpenseAccount();

        $stockPreferenceInfo = $this->preferenceService->getStockPreference();

        $warehouseList = Warehouse::select('id', 'name')
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->orderBy('name','asc')
            ->get();

        return [
            'account_groups' => $accountGroupInfo,
            'warehouses' => $warehouseList,
            'stock_preference' => $stockPreferenceInfo
        ];
    }

    /**
     * Creates a new item adjustment
     *
     * @param $data
     * @return mixed
     */
    public function store($data)
    {
        $itemIds = [];
        foreach ($data['items'] as $items){
            if(!in_array($items['id'],$itemIds)){
                $itemIds[] = $items['id'];
            }else{
                abort(422,'No duplicate item allowed.');
            }
        }
        DB::beginTransaction();
        $this->itemAdjustment = ItemAdjustment::create([
            'adjustment_date' => $data['date'],
            'type' => $data['type'],
            'reason' => $data['reason'],
            'description' => isset($data['description']) ? $data['description'] : '',
            'reference_no' => isset($data['reference_no']) ? $data['reference_no'] : null,
            'is_active' => isset($data['is_active'])?$data['is_active'] : 1,
            'account_id' => $data['purchase_account_id'],
            'warehouse_id' => $data['warehouse_id'],
            'created_by' => request()->get('_current_user')->id,
            'organization_id' => request()->get('_current_user')->current_organization_id,
            'platform_type' => config('app.platform_type'),
        ]);

        foreach ($data['items'] as $item) {
            ItemAdjustmentDetail::create([
                'item_adjustment_id' => $this->itemAdjustment->id,
                'item_id' => $item['id'],
                'amount' => formatNumber($item['adjusted_quantity'], 'quantity'),
                'created_by' => request()->get('_current_user')->id,
                'organization_id' => request()->get('_current_user')->current_organization_id,
                'platform_type' => config('app.platform_type'),
            ]);

            $stock = Stock::where('item_id', $item['id'])->where('warehouse_id', $data['warehouse_id'])->first();
            $stock->update([
                'physical_quantity' => $stock['physical_quantity'] + formatNumber($item['adjusted_quantity'], 'quantity'),
                'accounting_quantity' => $stock['accounting_quantity'] + formatNumber($item['adjusted_quantity'], 'quantity')
            ]);
        }
        DB::commit();
        return $this->itemAdjustment;
    }

    /**
     * Deletes an item adjustment
     *
     * @param $id
     */
    public function destroy($id)
    {
        $itemAdjustment = ItemAdjustment::where('id', $id)->first();
        if (!$itemAdjustment) {
            abort(404, 'There are no item adjustments registered by this id');
        }
        $itemAdjustmentDetails = ItemAdjustmentDetail::where('item_adjustment_id', $itemAdjustment->id)->get();

        DB::beginTransaction();

        foreach ($itemAdjustmentDetails as $itemAdjustmentMap) {
            $stock = Stock::where('item_id', $itemAdjustmentMap->item_id)
                ->where('warehouse_id', $itemAdjustment->warehouse_id)
                ->first();
            $stock->update([
                'physical_quantity' => $stock['physical_quantity'] - $itemAdjustmentMap['amount'],
                'accounting_quantity' => $stock['accounting_quantity'] - $itemAdjustmentMap['amount']
            ]);
            $itemAdjustmentMap->delete();
        }
        $itemAdjustment->delete();
        DB::commit();
    }

    /**
     * Bulk delete item adjustments
     * @param $itemAdjustmentIds
     */
    public function bulkDestroy($itemAdjustmentIds)
    {
        DB::beginTransaction();

        foreach ($itemAdjustmentIds as $id) {
            $itemAdjustment = ItemAdjustment::where('id', $id)->first();
            $itemAdjustmentDetails = ItemAdjustmentDetail::where('item_adjustment_id', $itemAdjustment->id)->get();

            foreach ($itemAdjustmentDetails as $itemAdjustmentMap) {
                $stock = Stock::where('item_id', $itemAdjustmentMap->item_id)
                    ->where('warehouse_id', $itemAdjustment->warehouse_id)
                    ->first();
                if($stock){
                    $stock->update([
                        'physical_quantity' => $stock['physical_quantity'] - $itemAdjustmentMap['amount'],
                        'accounting_quantity' => $stock['accounting_quantity'] - $itemAdjustmentMap['amount']
                    ]);
                }
               $itemAdjustmentMap->delete();
            }
            $itemAdjustment->delete();
        }

        DB::commit();

    }
}