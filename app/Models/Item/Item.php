<?php

namespace App\Models\Item;

use App\Models\Account\Account;
use App\Models\Attachment;
use App\Models\Bill\BillItemDetail;
use App\Models\Category\Category;
use App\Models\Estimates\EstimatesItemDetail;
use App\Models\Invoice\InvoiceItemDetail;
use App\Models\PurchaseOrder\PurchaseOrderItemDetail;
use App\Models\Receive\ReceiveItemDetail;
use App\Models\SalesOrder\SalesOrderItemDetail;
use App\Models\Stock;
use App\Models\PurchaseOrder\PurchaseOrder;
use App\Services\Item\ItemService;
use App\Services\PreferenceService;
use Request;
use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Preference;
use Illuminate\Support\Facades\DB;

use App\Traits\ElasticsearchRawTrait;
use App\ElasticIndexConfigurators\ItemIndexConfigurator;
use Laravel\Scout\Searchable;

class Item extends BaseModel
{
    //use Searchable;
    use SoftDeletes;
    use ElasticsearchRawTrait;


    protected $table = 'items';

    /**
     * @var string
     */
    protected $indexConfigurator = ItemIndexConfigurator::class;

    protected $fillable = [
        'name',
        'sku',
        'unit',
        'upc',
        'mpn',
        'ean',
        'isbn',
        'type',
        'opening_stock_value',
        'clone_status',
        'purchase_unit_price',
        'purchase_account_id',
        'purchase_description',
        'dimensions',
        'weight',
        'sales_unit_price',
        'sales_account_id',
        'sales_description',
        'vendor_id',
        'created_by',
        'organization_id',
        'images',
        'is_active',
        'reorder_level',
        'sold_quantity',
        'tax_id',
        'tax_group_id',
        'tax_type',
        'manufacturer',
        'inventory_type',
        'description',
        'brand',
        'item_group_id',
        'platform_type',
        'auto_added', // items which are directly added from item groups
        'manual_updated', // items which are updated by user which are directly added or added by a group
        'created_at',
        'updated_at',
        'group_variant',
        'category_id',
        'notes',
        'inventory_account_id',
        'tax_per_measurement',
        'pack_quantity',
        'volume_per_piece',
    ];

    protected $appends = ['category', 'quantity', 'is_attachment_deletable'];

    /**
     * Get the indexable data array for the model.
     *
     * @return array
     */
    public function toSearchableArray()
    {
        return [
            'name' => strtolower($this->name),
            'sku' => strtolower($this->sku),
            'upc' => strtolower($this->upc),
            'mpn' => strtolower($this->mpn),
            'ean' => strtolower($this->ean),
            'isbn' => strtolower($this->isbn),
            //'description' => strtolower($this->description),
            //'sales_description' => strtolower($this->sales_description),
            //'purchase_description' => strtolower($this->purchase_description),
            'manufacturer' => strtolower($this->manufacturer),
            'brand' => strtolower($this->brand),
            'organization_id' => strtolower($this->organization_id)
        ];
    }

    public function  getNotesAttribute($value){
        if($value === null){
            return $value = "";
        }
        return $value;
    }

    protected $mapping = [
      'properties' => [
        'id' => ['type' => 'integer'],
        'name' => ['type' => 'text'],
        'sku' => ['type' => 'text'],
        'upc' => ['type' => 'text'],
        'mpn' => ['type' => 'text'],
        'ean' => ['type' => 'text'],
        'isbn' => ['type' => 'text'],
        'description' => ['type' => 'text'],
        'sales_description' => ['type' => 'text'],
        'purchase_description' => ['type' => 'text'],
        'manufacturer' => ['type' => 'text'],
        'brand' => ['type' => 'text'],
        'organization_id' => ['type' => 'integer']
      ]
    ];

    /**
     * @param $value
     * @return array|mixed
     */
    public function getImagesAttribute($value)
    {
        if ($value == null){
            return [];
        }
        $newImages = [];
        $images = json_decode($value);
        if($this->itemPrimaryImage){
            $newImages[] = $this->itemPrimaryImage->image_path;
        }
        foreach($images as $img){
            if(!in_array($img,$newImages)){
                $newImages[] = $img;
            }
        }
        return $newImages;
    }

    /**
     * @param $value
     * @return array|mixed
     */
    public function getPurchaseAccountIdAttribute($value)
    {
        if(isset( request()->_current_user->current_organization_id)){
            $organizationId =request()->_current_user->current_organization_id;
        }else{
            $acc = Account::where('id',$value)->first();
            $organizationId = $acc->organization_id;
        }
        $account = Account::where(['id'=>$value,'organization_id'=>$organizationId])->whereNull('account_category_id')->first();
        if($account){
            $checkAccount = CheckItemPlatformAndChangeItsAccount($organizationId,$value);

            if($checkAccount){
                return $checkAccount['id'];
            }
        }
        return $value;
    }

    /**
     * @param $value
     * @return array|mixed
     */
    public function getSalesAccountIdAttribute($value)
    {
        if(isset( request()->_current_user->current_organization_id)){
            $organizationId =request()->_current_user->current_organization_id;
        }else{
            $acc = Account::where('id',$value)->first();
            $organizationId = $acc->organization_id;
        }

        $account = Account::where(['id'=>$value,'organization_id'=>$organizationId])->whereNull('account_category_id')->first();
        if($account){
            $checkAccount = CheckItemPlatformAndChangeItsAccount($organizationId,$value);
            if($checkAccount){
                return $checkAccount['id'];
            }
        }
        return $value;
    }

    /**
     * @param $value
     * @return array|mixed
     */
    public function getInventoryAccountIdAttribute($value)
    {
    /*    $organizationId = request()->_current_user->current_organization_id;
     if(config('constants.IMS_DATA_EDIT') == false){
        if($this->platform_type == 'ims'){
            $checkAccount = CheckItemPlatformAndChangeItsAccount($organizationId,$value);
            if($checkAccount){
                return $checkAccount['id'];
            }
        }
     }*/
        return $value;
    }

    /**
     * @param $value
     * @return array|mixed
     */
    public function getIsAttachmentDeletableAttribute($value)
    {
        $id = $this->id;
        if ($id == null){
            return false;
        }
        if(config('constants.IMS_DATA_EDIT') == false) {
            if ($this->platform_type == 'ims') {
                return false;
            }
        }
        return true;
    }

    /**
     * @param $id
     * @return array|mixed
     */
    public function getCategoryAttribute($id)
    {
        $id = $this->category_id;
        if( $id == null|| $id == 0){
            return "-";
        }
        $category = Category::where('id',$id)->first();
        if(!empty($category)){
            return $category->name;
        }else{
            return "-";
        }
    }

    public function getQuantityAttribute(){
        $id = $this->id;
        return ($id) ?1 : null;
//        if($id){
//            return 1;
//        }else{
//            return null;
//        }
    }

    /**
     * @param $value
     * @return array|mixed
     */
    public function getPlatformTypeAttribute($value)
    {
        if(is_array(json_decode($value, true))){
            if(!empty($value)) {
                $decode_arr = json_decode($value);
                $value = implode(",", $decode_arr);
            }
        }
        return $value;
    }

    /**
     * @param $value
     * @return array|mixed
     */
    public function getGroupVariantAttribute($value)
    {
        if ($value == null || $value == "null"){
            return [];
        }
        return json_decode($value);
    }

    /**
     * @param $value
     * @return float
     */
    public function getOpeningStockValueAttribute($value)
    {
        return formatNumber($value, 'price');
    }

    /**
     * @param $value
     * @return float
     */
    public function getPurchaseUnitPriceAttribute($value)
    {
        return formatNumber($value, 'item_rate');
    }

    /**
     * @param $value
     * @return float
     */
    public function getSalesUnitPriceAttribute($value)
    {
        return formatNumber($value, 'item_rate');
    }

    /**
     * @param $value
     * @return float
     */
    public function getReorderLevelAttribute($value)
    {
        return formatNumber($value, 'quantity');
    }

    public function vendor()
    {
        return $this->hasOne('App\Models\Contact\Contact', 'id', 'vendor_id');
    }

    public function purchaseAccount()
    {
        return $this->hasOne('App\Models\Account\Account', 'id', 'purchase_account_id');
    }

    public function salesAccount()
    {
        return $this->hasOne('App\Models\Account\Account', 'id', 'sales_account_id');
    }

    public function inventoryAccount()
    {
        return $this->hasOne('App\Models\Account\Account', 'id', 'inventory_account_id');
    }

    public function itemCreatedBy()
    {
        return $this->hasOne('App\Models\User', 'id', 'created_by');
    }

    public function itemPrimaryImage()
    {
      return $this->hasOne('App\Models\Item\ItemPrimaryImage', 'item_id', 'id');
    }

    public function stocks()
    {
        return $this->hasMany('App\Models\Stock', 'item_id', 'id')->with(['warehouse']);
    }

    public function tax()
    {
        return $this->hasOne('App\Models\Tax', 'id', 'tax_id');
    }

    public function getSaleOrderItemDetails()
    {
        return $this->hasMany('App\Models\SalesOrder\SalesOrderItemDetail', 'item_id', 'id');
    }

    public function categories()
    {
        return $this->belongsTo('App\Models\Category\Category', 'category_id', 'id');
    }

    public function getToBeShippedAttribute()
    {
        $a = $this->getSaleOrderItemDetails->sum('packed') - $this->getSaleOrderItemDetails->sum('shipped');

        unset($this->getSaleOrderItemDetails);

        return formatNumber($a, 'quantity');
    }

    public static function toBeShipped($itemId)
    {
        //$a = $this->getSaleOrderItemDetails->sum('packed') - $this->getSaleOrderItemDetails->sum('shipped');
        //unset($this->getSaleOrderItemDetails);
        $soItemDetailsPacked = SalesOrderItemDetail::where('item_id',$itemId)->sum('packed');
        $soItemDetailsShipped = SalesOrderItemDetail::where('item_id',$itemId)->sum('shipped');
        $a = $soItemDetailsPacked - $soItemDetailsShipped;
        return formatNumber($a, 'quantity');
    }
    public function getPurchaseOrderMapDetails()
    {
        return $this->hasMany('App\Models\PurchaseOrder\PurchaseOrderItemDetail', 'item_id', 'id')
            ->with('purchaseOrder');
    }

    public function getReceiveItems()
    {
        return $this->hasMany('App\Models\Receive\ReceiveItemDetail', 'item_id', 'id');
    }

    public function association()
    {
        return $this->hasMany('App\Models\SyncItem\ItemAssociation', 'item_id', 'id')->where(['status'=>1])->with(['sync_item','store']);
    }

    public function getToBeReceivedAttribute()
    {
        $quantity = 0;
        foreach($this->getPurchaseOrderMapDetails as $po){
            if(($po->purchaseOrder->status == 'issued' || $po->purchaseOrder->status == 'partially received' || $po->purchaseOrder->status == 'closed') && ($po->purchaseOrder->type != 'dropship')){
                $quantity = $quantity + $po->quantity;
            }
        }
        $a = $quantity - $this->getReceiveItems->sum('quantity');

        unset($this->getPurchaseOrderMapDetails);
        unset($this->getReceiveItems);

        return formatNumber($a, 'quantity');
    }

    public static function toBeReceived($itemId)
    {
        $quantity = 0;
        $poMapDetails = PurchaseOrderItemDetail::where('item_id',$itemId)->get();
        //foreach($this->getPurchaseOrderMapDetails as $po){
        foreach($poMapDetails as $po){
            if(($po->purchaseOrder->status == 'issued' || $po->purchaseOrder->status == 'partially received' || $po->purchaseOrder->status == 'closed') && ($po->purchaseOrder->type != 'dropship')){
                $quantity = $quantity + $po->quantity;
            }
        }
        $receivedItemQty = ReceiveItemDetail::where('item_id',$itemId)->sum('quantity');
        $a = $quantity - $receivedItemQty;
        //unset($this->getPurchaseOrderMapDetails);
        //unset($this->getReceiveItems);
        return formatNumber($a, 'quantity');
    }
    /**
     * Total items including active and inactive items
     *
     * @return integer
     */
    public static function totalItems()
    {
        return Item::where('organization_id', request()->_current_user->current_organization_id)->count();
    }

    /**
     * Total active items
     *
     * @return integer
     */
    public static function totalActiveItems()
    {
        return Item::where('is_active', 1)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->count();
    }

    /**
     * Total inactive items
     *
     * @return integer
     */
    public static function totalInactiveItems()
    {
        return Item::where('is_active', 0)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->count();
    }

    /**
     * Active item ID's whose stock (accounting or physical stock based on preference)
     * are below than their reorder level
     *
     * @param string $stockPreference
     * @return object
     */
    public static function lowStockItemIds($stockPreference)
    {
        if ($stockPreference->physical) {
            $query = Item::select('items.id', 'items.reorder_level', DB::raw('SUM(stocks.physical_quantity) as stock'));
        }
        if ($stockPreference->accounting) {
            $query = Item::select('items.id', 'items.reorder_level', DB::raw('SUM(stocks.accounting_quantity) as stock'));
        }
        $lowStock = $query->join('stocks', function ($join) {
            $join->on('items.id', '=', 'stocks.item_id')
                ->where('stocks.organization_id', request()->get('_current_user')->current_organization_id)
                ->where('stocks.deleted_at', null);
        })
            ->where('items.is_active', 1)
            ->where('inventory_type', 'inventory')
            ->groupBy('items.id')
            ->havingRaw('stock <= reorder_level')
            ->havingRaw('stock > 0')
//            ->orHaving('stock', '<', '0')
            ->pluck('id');
        $totalLowStock = count($lowStock);
        $lowStock->count = $totalLowStock;
        return $lowStock;
    }


    /**
     * Active item ID's whose stock (accounting or physical stock based on preference)
     * are below than their reorder level
     *
     * @param string $stockPreference
     * @return object
     */
    public static function outOfStockItemIds($stockPreference)
    {
        if ($stockPreference->physical) {
            $query = Item::select('items.id', DB::raw('SUM(stocks.physical_quantity) as stock'));
        }
        if ($stockPreference->accounting) {
            $query = Item::select('items.id', DB::raw('SUM(stocks.accounting_quantity) as stock'));
        }
        $outOfStock = $query->join('stocks', function ($join) {
            $join->on('items.id', '=', 'stocks.item_id')
                ->where('stocks.organization_id', request()->get('_current_user')->current_organization_id)
                ->where('stocks.deleted_at', null);
        })
            ->where('items.is_active', 1)
            ->where('inventory_type', 'inventory')
            ->groupBy('items.id')
            ->havingRaw('stock <= 0')
            ->pluck('id');
        $totalOutOfStock = count($outOfStock);
        $outOfStock->count = $totalOutOfStock;
        return $outOfStock;
    }


    /**
     * Active item ID's whose which are associate with market like woocom, shopify etc
     *
     * @return object
     */
    public static function marketplaceItemIds()
    {
        return Item::select('items.id')->join('items_association', function ($join) {
            $join->on('items.id', '=', 'items_association.item_id')
                ->where('items_association.organization_id', request()->get('_current_user')->current_organization_id)
                ->where('items_association.status', 1)
                ->where('items_association.deleted_at', null);
        })
            ->where('items.is_active', 1)
            ->groupBy('items.id')
            ->pluck('id');
    }

    // get woocom item ids based on market_place slug
    public static function woocomItemIds($marketPlaceSlug)
    {
        return Item::select('items.id')->join('items_association', function ($join) {
            $join->on('items.id', '=', 'items_association.item_id')
                ->where('items_association.organization_id', request()->get('_current_user')->current_organization_id)
                ->where('items_association.status', 1);
        })
            ->where('items.is_active', 1)
            ->where('items_association.market_place', $marketPlaceSlug)
            ->groupBy('items.id');
    }

    /**
     * Total active items whose stock (accounting or physical stock based on preference)
     * are below than their reorder level
     *
     * @return int
     */
    public static function totalLowStockItems($stockPreference)
    {
        return self::lowStockItemIds($stockPreference)->count();
    }

    /**
     * Sum of all item's stock (accounting or physical stock based on preference) including inactive items
     *
     * @return int
     */
    public static function totalQuantityInHand()
    {
        $stock = (new PreferenceService)->getStockPreference()->preferences;

        $qtyInHand = Item::join('stocks', function ($join) {
            $join->on('items.id', '=', 'stocks.item_id')
                ->where('stocks.organization_id', request()->_current_user->current_organization_id)
                ->where('stocks.deleted_at', null);
        })
            ->where('items.organization_id', request()->_current_user->current_organization_id);

        return $stock->physical ? formatNumber($qtyInHand->sum('stocks.physical_quantity'), 'quantity')
            : formatNumber($qtyInHand->sum('stocks.accounting_quantity'), 'quantity');

    }

    /**
     * Checks whether an item exists for the given organization
     * @param $id
     * @param $organizationId
     * @return mixed
     */
    public static function doesItemExist($id, $organizationId)
    {
        return Item::where('id', $id)
            ->where('organization_id', $organizationId)
            ->exists();
    }

    /**
     * Checks if the item has any ongoing purchase or sales order
     *
     * @param $itemId
     * @param $organizationId
     * @return bool
     */
    public static function doesItemHaveOngoingTransactions($itemId, $organizationId)
    {
        return (
            SalesOrderItemDetail::where('item_id', $itemId)
                ->where('organization_id', $organizationId)
                ->exists() ||
            PurchaseOrderItemDetail::where('item_id', $itemId)
                ->where('organization_id', $organizationId)
                ->exists() ||
            BillItemDetail::where('item_id', $itemId)
                ->where('organization_id', $organizationId)
                ->exists() ||
            InvoiceItemDetail::where('item_id', $itemId)
                ->where('organization_id', $organizationId)
                ->exists() ||
            EstimatesItemDetail::where('item_id', $itemId)
                ->where('organization_id', $organizationId)
                ->exists()
        );
    }

    /**
     * Checks if the item has any adjustment
     *
     * @param $itemId
     * @param $organizationId
     * @return bool
     */
    public static function doesItemHaveAdjustment($itemId, $organizationId)
    {
        return (
        ItemAdjustmentDetail::where('item_id', $itemId)
            ->where('organization_id', $organizationId)
            ->exists()
        );
    }
    /**
     * Find item SKU for a specific organization
     *
     * @param string $sku
     * @param integer $organizationId
     * @return mixed
     */
    public static function skuExists($sku, $organizationId)
    {
        return self::where('sku', $sku)
            ->where('organization_id', $organizationId)
            ->exists();
    }

    public static function getItemsInOrganization($org_id){
        return Item::where(['organization_id'=>$org_id])->count();
    }

    public static function getActiveItemsInOrganization($org_id){
        return Item::where(['organization_id'=>$org_id, 'is_active'=>1])->count();
    }

    public static function getInactiveItemsInOrganization($org_id){
        return Item::where(['organization_id'=>$org_id, 'is_active'=>0])->count();
    }

    public static function getItemsLowStockInOrganization($org_id){
        return Item::OrganizationlowStockItemIds($org_id)->count();
    }

    public static function OrganizationlowStockItemIds($org_id)
    {
        $stock_pref = (new PreferenceService)->getOrganizationStockPreference($org_id)->preferences;
        if ( $stock_pref->physical ) {
            $query = Item::select('items.id', 'items.reorder_level', DB::raw('SUM(stocks.physical_quantity) as stock'));
        }else {
            $query = Item::select('items.id', 'items.reorder_level', DB::raw('SUM(stocks.accounting_quantity) as stock'));
        }

        return $query->join('stocks', function ($join) {
            $join->on('items.id', '=', 'stocks.item_id')
              ->where('stocks.deleted_at', null);
        })->where('items.is_active', 1)
            ->where('items.organization_id', $org_id)
            ->groupBy('items.id')
            ->havingRaw('stock <= reorder_level')
            ->pluck('id');
    }

    public static function OrganizationTotalQuantityInHand($org_id)
    {
        $stock = (new PreferenceService)->getOrganizationStockPreference($org_id)->preferences;

        $qtyInHand = Item::join('stocks', function ($join) {
            $join->on('items.id', '=', 'stocks.item_id')
                ->where('stocks.deleted_at', null);
        })
            ->where('items.organization_id', $org_id);

        return $stock->physical ? formatNumber($qtyInHand->sum('stocks.physical_quantity'), 'quantity')
            : formatNumber($qtyInHand->sum('stocks.accounting_quantity'), 'quantity');

    }

    public static function OrganizationItemsToBeReceived($org_id)
    {
        $purchaseOrderIds = PurchaseOrder::whereIn('status', ['issued', 'partially received', 'closed'])
            ->where('organization_id', $org_id)->pluck('id');
        $purchased_quantity = PurchaseOrderItemDetail::where(["organization_id" => $org_id])
            ->whereIn('purchase_order_id', $purchaseOrderIds)->sum("quantity");
        $purchased_cancell_quantity = PurchaseOrderItemDetail::where(["organization_id" => $org_id])
            ->whereIn('purchase_order_id', $purchaseOrderIds)->sum("cancelled_quantity");
        $received_quantity = PurchaseOrderItemDetail::where(["organization_id" => $org_id, "deleted_at"=>null])
            ->whereIn('purchase_order_id', $purchaseOrderIds)->sum("received_quantity");

        return ($purchased_quantity - $purchased_cancell_quantity - $received_quantity);
    }

    public static function getItemAvailableForSaleStock($itemId,$orgId){
        $itemStock = with(new ItemService())->show($itemId,$orgId);
        return ($itemStock && $itemStock->physicalStock['available_sale_stock']) ? $itemStock->physicalStock['available_sale_stock'] : 0;
    }

    public static function updateItemAvailableForSaleStock($itemId,$adjustedQuantity,$adjustmentType){
        $item = Item::find($itemId);
        if($item){
            $qty = ($adjustmentType == 'increment') ? ($item->available_for_sale_stock + $adjustedQuantity) : ($item->available_for_sale_stock - $adjustedQuantity);
            $item->update(['available_for_sale_stock' => $qty]);
        }
    }

    public function raw_items()
    {
        return $this->belongsToMany(RawItem::class, 'raw_item_associations', 'item_id', 'raw_item_id')
            ->withPivot('quantity', 'deleted_at')->whereNull('raw_item_associations.deleted_at');
    }
}
