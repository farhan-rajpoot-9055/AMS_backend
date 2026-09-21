<?php

namespace App\Models\Estimates;

use App\Models\EmailHistory;
use App\Models\Organization\Organization;
use App\Models\BaseModel;
use App\Models\Stock;
use App\Services\PreferenceService;
use Carbon\Carbon;
use Carbon\CarbonInterval;
use DateTime;
use DateInterval;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Package\Package;
use App\Models\Package\Shipment;
use App\Models\Invoice\Invoice;
use App\Models\Invoice\InvoicePaymentRecord;
use App\Models\Estimates\EstimatesItemDetail;
use App\Services\NumberPreferenceService;
use Illuminate\Support\Facades\DB;
use App\Models\SalesReturn\SaleReturn;
use App\Models\Preference;


class Estimates extends BaseModel
{
    use SoftDeletes;

    protected $table = "estimates";

    /**
     * @var string
     */
    protected $indexConfigurator = SalesOrderIndexConfigurator::class;

    protected $fillable = [
        'estimate_no',
        'status',
        'estimate_date',
        'expiry_date',
        'reference',
        'discount_level',
        'discount_transaction_level',
        'discount_type',
        'shipping_charge',
        'shipping_tax',
        'adjustment',
        'total',
        'customer_note',
        'terms_and_condition',
        'backorder_status',
        'dropship_status',
        'clone_status',
        'warehouse_id',
        'customer_id',
        'billing_address_id',
        'billing_address',
        'shipping_address_id',
        'shipping_address',
        'delivery_method_id',
        'currency_id',
        'sales_person_id',
        'created_by',
        'organization_id',
        'display_name',
        'customer_email',
        'payment_term_name',
        'payment_term_value',
        'modified',
        'modified_version',
        'estimate_accept_date',
        'sales_orders_id',
        'platform_type',
        'convert_status'
    ];

    public $appends = ['itemStock','is_attachment_deletable', 'sending_date'];

    /**
     * Get the indexable data array for the model.
     *
     * @return array
     */
    public function toSearchableArray()
    {
        return [
            'estimate_no' => strtolower($this->estimate_no),
            'reference' => strtolower($this->reference),
            'customer' => strtolower($this->contact['display_name']),
            'organization_id' => strtolower($this->organization_id)
        ];
    }

    public function  getCustomerNoteAttribute($value){
        if($value === null){
            return $value = "";
        }
        return $value;
    }

    protected $mapping = [
      'properties' => [
        'id' => ['type' => 'integer'],
        'estimate_no' => ['type' => 'text'],
        'reference' => ['type' => 'text'],
        'customer' => ['type' => 'text'],
        'organization_id' => ['type' => 'integer']
      ]
    ];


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

    public static function getNextEstimateNo($orgId){
        $estFormat = with(new NumberPreferenceService())->getEstimatesPreference()->preferences->estFormat;
        $estNO = Estimates::withTrashed()->where('organization_id', $orgId)->count() + 1;
        $estNO = str_pad($estNO, 6, '0', STR_PAD_LEFT);
        $finalINVNumber = $estFormat.'-'.$estNO;
        while(Estimates::checkESTNo($finalINVNumber,$orgId) === true){
            $estNO = $estNO + 1;
            $estNO = str_pad($estNO, 6, '0', STR_PAD_LEFT);
            $finalINVNumber = $estFormat.'-'.$estNO;
            continue;
        }
        return $finalINVNumber;
    }

    /**
     * Sets order date
     *
     * @param $value
     */
    /*public function setOrderDateAttribute($value)
    {
        $this->attributes['order_date'] = isset(request()->get('_current_organization')->time_zone) ?
            convertTimeToUtcZone($value, request()->get('_current_organization')->time_zone) : $value;
    }*/

    /**
     * Accessor of order date attribute
     *
     * @param $value
     * @return string
     */
    /*public function getOrderDateAttribute($value)
    {
        return isset(request()->get('_current_organization')->time_zone) ?
            convertTimeToUserZone($value, request()->get('_current_organization')->time_zone) : $value;
    }*/

    /**
     * Sets expected shipment date
     *
     * @param $value
     */
    /*public function setExpectedShipmentDateAttribute($value)
    {
        $this->attributes['expected_shipment_date'] = isset(request()->get('_current_organization')->time_zone) ?
            convertTimeToUtcZone($value, request()->get('_current_organization')->time_zone) : $value;
    }*/

    /**
     * Accessor of expected shipment date attribute
     *
     * @param $value
     * @return string
     */
    /*public function getExpectedShipmentDateAttribute($value)
    {
        return isset(request()->get('_current_organization')->time_zone) ?
            convertTimeToUserZone($value, request()->get('_current_organization')->time_zone) : $value;
    }*/

    public function invoices(){
        return $this->hasMany('App\Models\Invoice\Invoice', 'estimate_id', 'id');
    }

    public function organization()
    {
        return $this->belongsTo(
            'App\Models\Organization\Organization',
            'organization_id',
            'id'
        )->with(['getCurrency', 'country']);
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function currency()
    {
        return $this->hasOne('App\Models\Currency\Currency', 'id', 'currency_id');
    }

    public function dropshipments()
    {
        return $this->belongsToMany(
            'App\Models\PurchaseOrder\PurchaseOrder',
            'backorder_dropship',
            'estimate_id',
            'purchase_order_id'
        )->where('backorder_dropship.type', 'dropship')->distinct();
    }

    public function contact()
    {
        return $this->belongsTo('App\Models\Contact\Contact', 'customer_id', 'id')->with('contactAddresses');
    }

    public function warehouse()
    {
        return $this->belongsTo( 'App\Models\Warehouse', 'warehouse_id', 'id');
    }

    public function salesPerson()
    {
        return $this->belongsTo('App\Models\User', 'sales_person_id', 'id');
    }

    // public function saleReturn(){
    //     return $this->hasMany('App\Models\SalesReturn\SaleReturn', 'estimate_id', 'id')->with("returnReceives")->with("salesReturnDetails");
    // }

    // Public function saleReturnHavingReceived($estimate_no){
    //     $salesReturn = SaleReturn::where(['organization_id' => request()->_current_user->current_organization_id])
    //       ->where('estimate_id', $estimate_no)
    //       ->whereIn('sales_return_status', ['receiving', 'closed'])
    //       ->with("salesReturnDetails")
    //       ->with("returnReceives")
    //       ->get();
    //     return $salesReturn;
    // }

    public function estimatesDetails()
    {
        return $this->hasMany('App\Models\Estimates\EstimatesItemDetail', 'estimate_id', 'id')->with(['item', 'tax'])->orderBy('sort_order', 'asc');
    }

    public function estimatesDetailsForItemTransaction()
    {
        return $this->hasMany('App\Models\Estimates\EstimatesItemDetail', 'estimate_id', 'id')->orderBy('sort_order', 'asc');
    }

    public function getItemStockAttribute(){

        $estimateDetails = $this->estimatesDetailsForItemTransaction()->get();
        $quantity = array();
        $quantity['out_of_stock'] = false;
        $preference = with(new PreferenceService())->getStockPreference();
        foreach($estimateDetails as $estimateItem) {
            $quantity['out_of_stock'] = false;
            if ($estimateItem->invoiced > 0 || $estimateItem->packed > 0) {
                continue;
            }
            $warehouseId = $estimateItem->warehouse_id;
            $order_quantity = $estimateItem->quantity;
            $stock = Stock::where(['item_id' => $estimateItem->item_id, 'warehouse_id'=>$warehouseId])->first();
            if($stock){
                if (isset($preference) && $preference->physical == true) {
                    if (isset($stock->physical_quantity) && $stock->physical_quantity > 0) {
                        if ($stock->physical_quantity <= $order_quantity) {
                            $quantity['out_of_stock'] = true;
                            break;
                        }
                        continue;
                    } else if (isset($stock->physical_quantity) && $stock->physical_quantity <= 0) {
                        if ($stock->physical_quantity <= $order_quantity) {
                            $quantity['out_of_stock'] = true;
                            break;
                        }
                    }
                }
                else{
                    if (isset($stock->accounting_quantity) && $stock->accounting_quantity > 0) {
                        if ($stock->accounting_quantity <= $order_quantity) {
                            $quantity['out_of_stock'] = true;
                            break;
                        }
                        continue;
                    } else if (isset($stock->accounting_quantity) && $stock->accounting_quantity <= 0) {
                        if ($stock->accounting_quantity <= $order_quantity) {
                            $quantity['out_of_stock'] = true;
                            break;
                        }
                    }
                }
            }
        }
        return $quantity;
    }

    public function getSendingDateAttribute(){
        $sendingDate = EmailHistory::where(["subject_id" => $this->id, "module" => 'estimates', "user_id" => $this->created_by, "organization_id" => $this->organization_id])
            ->orderBy('created_at', 'desc')->first();
        if (!empty($sendingDate)) {
            return dateFormatReactToPhp($sendingDate->created_at);
        }
    }

    public static function getEstimateModifiedVersion($estimateId, $organizationId, $userId) {
        $modifiedVersion = Estimates::where(["id" => $estimateId, "created_by" => $userId, "organization_id" => $organizationId])->pluck('modified_version')->first();
        return $modifiedVersion + 1;
    }
    public function shipments()
    {
        return $this->hasMany('App\Models\Package\Shipment', 'estimate_id', 'id');
    }

    public function deliveryMethod()
    {
        return $this->belongsTo('App\Models\DeliveryMethod', 'delivery_method_id', 'id');
    }

    public function billingAddress()
    {
        return $this->belongsTo('App\Models\Contact\ContactAddress', 'billing_address_id', 'id');
    }

    public function shippingAddress()
    {
        return $this->belongsTo('App\Models\Contact\ContactAddress', 'shipping_address_id', 'id');
    }

    public function sync_order()
    {
        return $this->hasOne('App\Models\SyncOrder\SyncOrder', 'estimate_id', 'id')->with('store');
    }
    public function association()
    {
        return $this->hasMany('App\Models\SyncOrder\SyncOrder', 'estimate_id', 'id')->with('store');
    }

    // public static function estimateEditable($estimateId, $organizationId)
    // {
    //     if (
    //         Package::where('organization_id', $organizationId)->where('estimate_id', $estimateId)->first() ||
    //         Invoice::where('organization_id', $organizationId)->where('estimate_id', $estimateId)->first()
    //     ) {
    //         return false;
    //     }
    //     return true;
    // }

    /**
     * @param $value
     * @return float
     */
    public function getDiscountTransactionLevelAttribute($value)
    {
        return $this->discount_type == 'percent' ? formatNumber($value, 'percent') : formatNumber($value, 'price');
    }

    /**
     * @param $value
     * @return float
     */
    public function getShippingChargeAttribute($value)
    {
        return formatNumber($value, 'price');
    }

    /**
     * @param $value
     * @return float
     */
    public function getAdjustmentAttribute($value)
    {
        return formatNumber($value, 'price');
    }

    /**
     * @param $value
     * @return float
     */
    public function getTotalAttribute($value)
    {
        return formatNumber($value, 'price');
    }

    /**
     * Total quantity to be invoiced
     *
     * @return integer
     */
    public static function toBeInvoicedQuantity()
    {
        $quantityToBeInvoiced = self::select(
            DB::raw('SUM(estimate_item_details.quantity - estimate_item_details.invoiced) AS final')
        )
            ->leftJoin('estimate_item_details', function ($join) {
                $join->on('estimates.id', '=', 'estimate_item_details.estimate_id')
                    ->where('estimate_item_details.deleted_at', null)
                    ->where('estimate_item_details.organization_id', request()->_current_user->current_organization_id);
            })
            ->whereNotIn('estimates.status', ['draft', 'void'])
            ->where('estimates.organization_id', request()->_current_user->current_organization_id)
            ->first()
            ->final ?: 0;
        return formatNumber($quantityToBeInvoiced, 'quantity');
    }

    public static function toBeInvoicedOrdersQuantity()
    {
      $quantityToBeInvoiced = EstimatesItemDetail::select('estimates.id')
        ->leftJoin('estimates', 'estimate_item_details.estimate_id', '=', 'estimates.id')
        ->where(['estimates.organization_id' => request()->_current_user->current_organization_id])
        ->where('estimate_item_details.deleted_at', null)
        ->where('estimates.deleted_at', null)
        ->whereNotIn('estimates.status', ['draft', 'void'])
        ->groupBy('estimate_item_details.estimate_id')
        ->havingRaw(DB::raw("sum(quantity) > sum(invoiced)"))
        ->pluck('estimates.id')->count()?:0;

      return formatNumber($quantityToBeInvoiced, 'quantity');
    }

    /**
     * Total quantity to be packaged
     *
     * @return integer
     */
    public static function toBePackagedQuantity()
    {
        $quantityToBePacked = self::select(
            DB::raw('SUM(estimate_item_details.quantity - estimate_item_details.packed) AS final')
        )
            ->leftJoin('estimate_item_details', function ($join) {
                $join->on('estimates.id', '=', 'estimate_item_details.estimate_id')
                    ->where('estimate_item_details.dropshipped', 0)
                    ->where('estimate_item_details.deleted_at', null)
                    ->where('estimate_item_details.organization_id', request()->_current_user->current_organization_id);
            })
            ->whereNotIn('estimates.status', ['draft', 'void'])
            ->where('estimates.organization_id', request()->_current_user->current_organization_id)
            ->first()
            ->final ?: 0;
        return formatNumber($quantityToBePacked, 'quantity');
    }

    public static function toBePackagedOrdersQuantity()
    {
      $quantityToBePacked = EstimatesItemDetail::select('estimates.id')
        ->leftJoin('estimates', 'estimate_item_details.estimate_id', '=', 'estimates.id')
        ->where(['estimates.organization_id' => request()->_current_user->current_organization_id])
        ->where('estimate_item_details.deleted_at', null)
        ->where('estimate_item_details.dropshipped', 0)
        ->where('estimates.deleted_at', null)
        ->whereNotIn('estimates.status', ['draft', 'void'])
        ->groupBy('estimate_item_details.estimate_id')
        ->havingRaw(DB::raw("sum(quantity) > sum(packed)"))
        ->pluck('estimates.id')->count()?:0;

      return formatNumber($quantityToBePacked, 'quantity');
    }

    public function getStatusAttribute($value)
    {
        $today = convertTimeToUserZone(
            date('Y-m-d H:i:s'),
            request()->get('_current_organization')->time_zone,
            'Y-m-d 00:00:00'
        );
        $preferences  = with(new PreferenceService())->getEstimatePreference();
        // check  estimate status is sent, re_sent or not.
        $estimateStatus = ['sent', 're_sent'];
        if (in_array($value, $estimateStatus)) {
            // update the estimate status at run time
            if ($this->expiry_date < $today) return 'expired';
        }
        if ($value === 'accepted') {
            // get estimates preferences
            // calculate estimate expiry date according to preferences
            $expiration_date = date('Y-m-d',strtotime('+'.$preferences['preferences']->maximum_estimate_age,strtotime($this->estimate_accept_date)))." 23:59:59";
            // update the estimate status at run time
            if (strtotime($expiration_date) < strtotime($today)) return 'expired';
        }

        if ($value === 're_sent') return 'sent';

        if ($value === 'pending') return 'draft';

        return $value;

//        $allEstimates = $estimates->concat($expiredEstimates);
        // dd( request()->get('_current_organization_preference')['estimate']->invoice);
//        if ($value != 'confirmed') {
//            return $value;
//        }
//        if(isset(request()->get('_current_organization_preference')['estimate'])){
//            $estimatePreference = request()->get('_current_organization_preference')['estimate'];
//        }else{
//            $preference = Preference::where('type', 'estimate')->where('organization_id', $this->organization_id)->first();
//            if(isset($preference)){
//                $preference->preferences = json_decode($preference->preferences);
//                $estimatePreference = $preference->preferences;
//            }else{
//                $estimatePreference = null;
//            }
//        }
//        if($estimatePreference != null) {
//            if ($estimatePreference->invoice && $estimatePreference->shipment) {
//
//                return ($this->invoice_status == 'invoiced' && $this->shipment_status == 'delivered') ? 'closed' : $value;
//            }
//            if ($estimatePreference->invoice) {
//                return ($this->invoice_status == 'invoiced') ? 'closed' : $value;
//            }
//            if ($estimatePreference->shipment) {
//                return ($this->shipment_status == 'delivered') ? 'closed' : $value;
//            }
//        }
//        return $value;
    }

    /**
     * Returns the invoiceable confirmed sales orders item list stat for a particular customer
     *
     * @param $customerId
     * @return mixed
     */
    public static function getInvoiceableConfirmedEstimateItemStat($customerId)
    {
        return EstimatesItemDetail::select(
            'estimates.id as estimate_id',
            'estimate_item_details.id as estimate_item_detail_id',
            'estimate_item_details.item_id as item_id',
            'items.name as item_name',
            'items.sku as item_sku',
            'items.unit as item_unit',
            'items.upc as item_upc',
            'items.mpn as item_mpn',
            'items.ean as item_ean',
            'items.isbn as item_isbn',
            'items.images as item_images',
            'items.type as item_type',
            'items.inventory_type as item_inventory_type',
            'estimate_item_details.tax_id as tax_id',
            'estimate_item_details.warehouse_id as estimate_item_warehouse_id',
            'estimate_item_details.rate as estimate_item_unit_price',
            'estimate_item_details.quantity as ordered_quantity',
            'estimate_item_details.invoiced as invoiced_quantity',
            'estimate_item_details.extra_description as extra_description',
            'estimate_item_details.sort_order as sort_order',
            DB::raw('(estimate_item_details.quantity - estimate_item_details.invoiced) AS remaining_quantity'),
            'estimate_item_details.discount_item_level',
            'estimate_item_details.discount_type'
        )
            ->with(['tax'])
            ->where('estimates.customer_id', $customerId)
            ->where('estimates.organization_id', request()->get('_current_user')->current_organization_id)
            ->whereNotIn('estimates.id', Estimates::getSyncOrders())
            ->whereRaw('estimate_item_details.quantity > estimate_item_details.invoiced')
            ->where('estimates.status', 'confirmed')
            ->join('estimates', 'estimates.id', 'estimate_item_details.estimate_id')
            ->join('items', 'items.id', '=', 'estimate_item_details.item_id')
            ->orderBy('estimate_item_details.sort_order','asc')
            ->get()->each(function ($value) {
                $value->item_images = $value->item_images ? json_decode($value->item_images) : [];
                $value->stocks = Stock::where('item_id', $value->item_id)
                    ->where('organization_id', request()->get('_current_user')->current_organization_id)
                    ->with(['warehouse' => function ($query) {
                        $query->setEagerLoads([]);
                    }])
                    ->get();
                return $value;
            });
    }

    public static function OrganizationTotalEstimates($org_id)
    {
        return self::whereIn('status', ['draft','confirmed', 'packed', 'shipped', 'fulfilled','invoiced', 'closed'])
            ->where('organization_id', $org_id)->count();
    }

    public static function OrganizationSODrafts($org_id)
    {
        return self::whereIn('status', ['draft'])
            ->where('organization_id', $org_id)->count();
    }

    public static function OrganizationSOConfirmed($org_id)
    {
        return self::whereIn('status', ['confirmed'])
            ->where('organization_id', $org_id)->count();
    }

    public static function OrganizationSOClosed($org_id)
    {
        return self::whereIn('status', ['closed'])
            ->where('organization_id', $org_id)->count();
    }

    public static function OrganizationSOOnhold($org_id)
    {
        return self::whereIn('status', ['onhold'])
            ->where('organization_id', $org_id)->count();
    }

    public static function OrganizationSOVoid($org_id)
    {
        return self::whereIn('status', ['void'])
            ->where('organization_id', $org_id)->count();
    }

    public static function OrganizationSOShipped($org_id)
    {
        //return self::whereIn('shipment_status', ['delivered'])->where('organization_id', $org_id)->count();
        $salesArray = EstimatesItemDetail::select('estimates.id')
            ->leftJoin('estimates', 'estimate_item_details.estimate_id', '=', 'estimates.id')
            ->where(['estimates.organization_id' => $org_id])
            ->groupBy('estimate_item_details.estimate_id')
            ->havingRaw(DB::raw("sum(quantity) = sum(shipped)"))
            ->pluck('estimates.id')->toArray();
        return Estimates::whereIn('id', $salesArray)
            ->where('status', '!=', 'draft')
            ->where('status', '!=', 'void')
            ->where('organization_id', '=', $org_id)
            ->count();
    }

    public static function OrganizationSOQuantityShipped($org_id)
    {
        $estimatesDetails = EstimatesItemDetail::select('estimate_item_details.shipped')
            ->leftJoin('estimates', 'estimate_item_details.estimate_id', '=', 'estimates.id')
            ->where(['estimates.organization_id' => $org_id])
            ->groupBy('estimate_item_details.estimate_id')
            ->havingRaw(DB::raw("sum(quantity) = sum(shipped)"))->get();

        return formatNumber($estimatesDetails->sum('shipped'), 'quantity');
    }

    public static function OrganizationSODropShipped($org_id)
    {
        $salesArray = EstimatesItemDetail::select('estimates.id')
            ->leftJoin('estimates', 'estimate_item_details.estimate_id', '=', 'estimates.id')
            ->where(['estimates.organization_id' => $org_id])
            ->groupBy('estimate_item_details.estimate_id')
            ->havingRaw(DB::raw("sum(dropshipped) > 0"))
            ->pluck('estimates.id')->toArray();
        return Estimates::whereIn('id', $salesArray)
            ->where('dropship_status', '=', 'dropshipped')
            ->where('organization_id', '=', $org_id)
            ->count();
    }

    public static function OrganizationSOQuantityDropShipped($org_id)
    {
        $estimatesDetails = EstimatesItemDetail::select('estimate_item_details.dropshipped')
            ->leftJoin('estimates', 'estimate_item_details.estimate_id', '=', 'estimates.id')
            ->where(['estimates.organization_id' => $org_id])
            ->havingRaw(DB::raw("dropshipped > 0"))->get();

        return formatNumber($estimatesDetails->sum('dropshipped'), 'quantity');
    }

    public static function OrganizationSOBackordered($org_id)
    {
        $salesArray = EstimatesItemDetail::select('estimates.id')
            ->leftJoin('estimates', 'estimate_item_details.estimate_id', '=', 'estimates.id')
            ->where(['estimates.organization_id' => $org_id])
            ->groupBy('estimate_item_details.estimate_id')
            ->havingRaw(DB::raw("sum(backordered) > 0"))
            ->pluck('estimates.id')->toArray();
        return Estimates::whereIn('id', $salesArray)
            ->where('organization_id', '=', $org_id)
            ->whereIn('backorder_status', ['partially backordered', 'backordered'])
            ->count();
    }

    public static function OrganizationSOQuantityBackordered($org_id)
    {
        $estimatesDetails = EstimatesItemDetail::select('estimate_item_details.backordered')
            ->leftJoin('estimates', 'estimate_item_details.estimate_id', '=', 'estimates.id')
            ->where(['estimates.organization_id' => $org_id])
            ->havingRaw(DB::raw("backordered > 0"))->get();

        return formatNumber($estimatesDetails->sum('backordered'), 'quantity');
    }

    public static function OrganizationSOFulfilled($org_id)
    {
        $salesArray = EstimatesItemDetail::select('estimates.id')
            ->leftJoin('estimates', 'estimate_item_details.estimate_id', '=', 'estimates.id')
            ->where(['estimates.organization_id' => $org_id])
            ->groupBy('estimate_item_details.estimate_id')
            ->havingRaw(DB::raw("sum(quantity) = sum(delivered)"))
            ->pluck('estimates.id')->toArray();
        return Estimates::whereIn('id', $salesArray)
            ->where('organization_id', '=', $org_id)
            ->where('estimates.status', '!=', 'draft')
            ->where('estimates.status', '!=', 'void')
            ->count();
    }

    public static function OrganizationSOInvoiced($org_id)
    {
        $salesArray = EstimatesItemDetail::select('estimates.id')
            ->leftJoin('estimates', 'estimate_item_details.estimate_id', '=', 'estimates.id')
            ->where(['estimates.organization_id' => $org_id])
            ->groupBy('estimate_item_details.estimate_id')
            ->havingRaw(DB::raw("sum(quantity) >= sum(invoiced) AND sum(invoiced) > 0"))
            ->pluck('estimates.id')->toArray();

        return Estimates::whereIn('id', $salesArray)
            ->where('organization_id', '=', $org_id)
            ->where('estimates.status', '!=', 'void')
            ->where('estimates.status', '!=', 'draft')
            ->count();
    }

    public static function OrganizationSOQuantityInvoiced($org_id)
    {
        $estimatesDetails = EstimatesItemDetail::select('estimate_item_details.invoiced')
            ->leftJoin('estimates', 'estimate_item_details.estimate_id', '=', 'estimates.id')
            ->where(['estimates.organization_id' => $org_id])
            ->where("estimate_item_details.quantity", ">=", "estimate_item_details.invoiced")
            ->where("estimate_item_details.invoiced", ">", 0)->get();

        return formatNumber($estimatesDetails->sum('invoiced'), 'quantity');
    }

    public static function OrganizationSOPartialInvoiced($org_id)
    {
        $salesArray = EstimatesItemDetail::select('estimates.id')
            ->leftJoin('estimates', 'estimate_item_details.estimate_id', '=', 'estimates.id')
            ->where(['estimates.organization_id' => $org_id])
            ->groupBy('estimate_item_details.estimate_id')
            ->havingRaw(DB::raw("sum(quantity) > sum(invoiced) AND sum(invoiced) > 0"))
            ->pluck('estimates.id')->toArray();
        return Estimates::whereIn('id', $salesArray)
            ->where('organization_id', '=', $org_id)
            ->where('estimates.status', '!=', 'void')
            ->where('estimates.status', '!=', 'draft')
            ->count();
    }

    public static function OrganizationSOPartialQuantityInvoiced($org_id)
    {
        $salesArray = EstimatesItemDetail::select('estimates.id')
            ->leftJoin('estimates', 'estimate_item_details.estimate_id', '=', 'estimates.id')
            ->where(['estimates.organization_id' => $org_id])
            ->groupBy('estimate_item_details.estimate_id')
            ->havingRaw(DB::raw("sum(quantity) > sum(invoiced) AND sum(invoiced) > 0"))
            ->pluck('estimates.id')->toArray();
        $estimatesDetails = EstimatesItemDetail::select('id', 'invoiced')
            ->where(['organization_id' => $org_id])
            ->whereIn('estimate_id', $salesArray)
            ->where("invoiced", ">", 0)->get();

        return formatNumber($estimatesDetails->sum('invoiced'), 'quantity');
    }

    public static function OrganizationSOPartialPacked($org_id)
    {
        $salesArray = EstimatesItemDetail::select('estimates.id')
            ->leftJoin('estimates', 'estimate_item_details.estimate_id', '=', 'estimates.id')
            ->where(['estimates.organization_id' => $org_id])
            ->groupBy('estimate_item_details.estimate_id')
            ->havingRaw(DB::raw("sum(quantity) > sum(packed) AND sum(packed) > 0"))
            ->pluck('estimates.id')->toArray();
        return Estimates::whereIn('id', $salesArray)
            ->where('organization_id', '=', $org_id)
            ->where('estimates.status', '!=', 'void')
            ->where('estimates.status', '!=', 'draft')
            ->count();
    }

    public static function OrganizationSOPartialQuantityPacked($org_id)
    {
        $salesArray = EstimatesItemDetail::select('estimates.id')
            ->leftJoin('estimates', 'estimate_item_details.estimate_id', '=', 'estimates.id')
            ->where(['estimates.organization_id' => $org_id])
            ->groupBy('estimate_item_details.estimate_id')
            ->havingRaw(DB::raw("sum(quantity) > sum(packed) AND sum(packed) > 0"))
            ->pluck('estimates.id')->toArray();
        $estimatesDetails = EstimatesItemDetail::select('id', 'packed')
            ->where(['organization_id' => $org_id])
            ->whereIn('estimate_id', $salesArray)
            ->where("packed", ">", 0)->get();

        return formatNumber($estimatesDetails->sum('packed'), 'quantity');
    }

    public static function OrganizationPackagesNotShipped($org_id)
    {
        $salesArray = Package::select('estimates.id')
            ->leftJoin('estimates', 'packages.estimate_id', '=', 'estimates.id')
            ->where(['estimates.organization_id' => $org_id])
            ->where(["packages.status" => "not shipped"])
            ->pluck('estimates.id')->toArray();

        return Estimates::whereIn('id', $salesArray)
            ->where('organization_id', '=', $org_id)
            ->where('estimates.status', '!=', 'void')
            ->where('estimates.status', '!=', 'draft')
            ->count();
    }

    public static function OrganizationPackagesQuantityNotShipped($org_id)
    {
        $salesArray = Package::select('estimates.id')
            ->leftJoin('estimates', 'packages.estimate_id', '=', 'estimates.id')
            ->where(['estimates.organization_id' => $org_id])
            ->where(["packages.status" => "not shipped"])
            ->pluck('estimates.id')->toArray();

        $estimatesDetails = Package::select('id', 'total_quantity')
            ->where(['organization_id' => $org_id])
            ->where(['status' => "not shipped"])
            ->whereIn('estimate_id', $salesArray)
            ->where("total_quantity", ">", 0)->get();

        return formatNumber($estimatesDetails->sum('total_quantity'), 'quantity');
    }

    public static function OrganizationPackagesShipped($org_id)
    {
        $salesArray = Package::select('estimates.id')
            ->leftJoin('estimates', 'packages.estimate_id', '=', 'estimates.id')
            ->where(['estimates.organization_id' => $org_id])
            ->where(["packages.status" => "shipped"])
            ->pluck('estimates.id')->toArray();

        return Estimates::whereIn('id', $salesArray)
            ->where('organization_id', '=', $org_id)
            ->where('estimates.status', '!=', 'void')
            ->where('estimates.status', '!=', 'draft')
            ->count();
    }

    public static function OrganizationPackagesQuantityShipped($org_id)
    {
        $salesArray = Package::select('estimates.id')
            ->leftJoin('estimates', 'packages.estimate_id', '=', 'estimates.id')
            ->where(['estimates.organization_id' => $org_id])
            ->where(["packages.status" => "shipped"])
            ->pluck('estimates.id')->toArray();

        $estimatesDetails = Package::select('id', 'total_quantity')
            ->where(['organization_id' => $org_id])
            ->where(['status' => "shipped"])
            ->whereIn('estimate_id', $salesArray)
            ->where("total_quantity", ">", 0)->get();

        return formatNumber($estimatesDetails->sum('total_quantity'), 'quantity');
    }

    public static function OrganizationPackagesDelivered($org_id)
    {
        $salesArray = Package::select('estimates.id')
            ->leftJoin('estimates', 'packages.estimate_id', '=', 'estimates.id')
            ->where(['estimates.organization_id' => $org_id])
            ->where(["packages.status" => "delivered"])
            ->pluck('estimates.id')->toArray();

        return Estimates::whereIn('id', $salesArray)
            ->where('organization_id', '=', $org_id)
            ->where('estimates.status', '!=', 'void')
            ->where('estimates.status', '!=', 'draft')
            ->count();
    }

    public static function OrganizationPackagesQuantityDelivered($org_id)
    {
        $salesArray = Package::select('estimates.id')
            ->leftJoin('estimates', 'packages.estimate_id', '=', 'estimates.id')
            ->where(['estimates.organization_id' => $org_id])
            ->where(["packages.status" => "delivered"])
            ->pluck('estimates.id')->toArray();

        $estimatesDetails = Package::select('id', 'total_quantity')
            ->where(['organization_id' => $org_id])
            ->where(['status' => "delivered"])
            ->whereIn('estimate_id', $salesArray)
            ->where("total_quantity", ">", 0)->get();

      return formatNumber($estimatesDetails->sum('total_quantity'), 'quantity');
    }

    public static function OrganizationShipmentShipped($org_id)
    {
        $salesArray = Shipment::select('estimates.id')
            ->leftJoin('estimates', 'shipments.estimate_id', '=', 'estimates.id')
            ->where(['estimates.organization_id' => $org_id])
            ->where(["shipments.status" => "shipped"])
            ->pluck('estimates.id')->toArray();

        return Estimates::whereIn('id', $salesArray)
            ->where('organization_id', '=', $org_id)
            ->where('estimates.status', '!=', 'void')
            ->where('estimates.status', '!=', 'draft')
            ->count();
    }

    public static function OrganizationShipmentQuantityShipped($org_id)
    {
        $salesArray = Shipment::select('estimates.id')
            ->leftJoin('estimates', 'shipments.estimate_id', '=', 'estimates.id')
            ->where(['estimates.organization_id' => $org_id])
            ->where(["shipments.status" => "shipped"])
            ->pluck('estimates.id')->toArray();

        $estimatesDetails = Package::select('id', 'total_quantity')
            ->where(['organization_id' => $org_id])
            ->where(['status' => "shipped"])
            ->whereIn('estimate_id', $salesArray)
            ->where("total_quantity", ">", 0)->get();

        return formatNumber($estimatesDetails->sum('total_quantity'), 'quantity');
    }

    public static function OrganizationShipmentDelivered($org_id)
    {
        $salesArray = Shipment::select('estimates.id')
            ->leftJoin('estimates', 'shipments.estimate_id', '=', 'estimates.id')
            ->where(['estimates.organization_id' => $org_id])
            ->where(["shipments.status" => "delivered"])
            ->pluck('estimates.id')->toArray();

        return Estimates::whereIn('id', $salesArray)
            ->where('organization_id', '=', $org_id)
            ->where('estimates.status', '!=', 'void')
            ->where('estimates.status', '!=', 'draft')
            ->count();
    }

    public static function OrganizationShipmentQuantityDelivered($org_id)
    {
        $salesArray = Shipment::select('estimates.id')
            ->leftJoin('estimates', 'shipments.estimate_id', '=', 'estimates.id')
            ->where(['estimates.organization_id' => $org_id])
            ->where(["shipments.status" => "delivered"])
            ->pluck('estimates.id')->toArray();

        $estimatesDetails = Package::select('id', 'total_quantity')
            ->where(['organization_id' => $org_id])
            ->where(['status' => "delivered"])
            ->whereIn('estimate_id', $salesArray)
            ->where("total_quantity", ">", 0)->get();

        return formatNumber($estimatesDetails->sum('total_quantity'), 'quantity');
    }

    public static function OrganizationShipmentNotDelivered($org_id)
    {
        $salesArray = Shipment::select('estimates.id')
            ->leftJoin('estimates', 'shipments.estimate_id', '=', 'estimates.id')
            ->where(['estimates.organization_id' => $org_id])
            ->where("shipments.status", "!=", "delivered")
            ->pluck('estimates.id')->toArray();

        return Estimates::whereIn('id', $salesArray)
            ->where('organization_id', '=', $org_id)
            ->where('estimates.status', '!=', 'void')
            ->where('estimates.status', '!=', 'draft')
            ->count();
    }

    public static function OrganizationShipmentQuantityNotDelivered($org_id)
    {
        $salesArray = Shipment::select('estimates.id')
            ->leftJoin('estimates', 'shipments.estimate_id', '=', 'estimates.id')
            ->where(['estimates.organization_id' => $org_id])
            ->where("shipments.status", "!=", "delivered")
            ->pluck('estimates.id')->toArray();

        $estimatesDetails = Package::select('id', 'total_quantity')
            ->where(['organization_id' => $org_id])
            ->where('status', '!=', 'delivered')
            ->where('status', '=', 'shipped')
            ->whereIn('estimate_id', $salesArray)
            ->where("total_quantity", ">", 0)->get();

        return formatNumber($estimatesDetails->sum('total_quantity'), 'quantity');
    }

    public static function OrganizationShipmentNotShipped($org_id)
    {
        $packagesArray = Shipment::select('shipments.package_id')
            ->leftJoin('estimates', 'shipments.estimate_id', '=', 'estimates.id')
            ->where(['estimates.organization_id' => $org_id])
            ->whereIn("shipments.status", ["shipped", "delivered"])
            ->pluck('shipments.package_id')->toArray();

        $salesArray = Package::select('estimates.id')
            ->leftJoin('estimates', 'packages.estimate_id', '=', 'estimates.id')
            ->where(['estimates.organization_id' => $org_id])
            ->where(["packages.status" => "not shipped"])
            ->whereNotIn("packages.id", $packagesArray)
            ->pluck('estimates.id')->toArray();

        return Estimates::whereIn('id', $salesArray)
            ->where('organization_id', '=', $org_id)
            ->where('estimates.status', '!=', 'void')
            ->where('estimates.status', '!=', 'draft')
            ->count();
    }

    public static function OrganizationShipmentQuantityNotShipped($org_id)
    {
        $packagesArray = Shipment::select('shipments.package_id')
            ->leftJoin('estimates', 'shipments.estimate_id', '=', 'estimates.id')
            ->where(['estimates.organization_id' => $org_id])
            ->whereIn("shipments.status", ["shipped", "delivered"])
            ->pluck('shipments.package_id')->toArray();

        $salesArray = Package::select('estimates.id')
            ->leftJoin('estimates', 'packages.estimate_id', '=', 'estimates.id')
            ->where(['estimates.organization_id' => $org_id])
            ->where(["packages.status" => "not shipped"])
            ->whereNotIn("packages.id", $packagesArray)
            ->pluck('estimates.id')->toArray();

        $estimatesDetails = Package::select('id', 'total_quantity')
            ->where(['organization_id' => $org_id])
            ->where(['status' => "not shipped"])
            ->whereIn('estimate_id', $salesArray)
            ->where("total_quantity", ">", 0)->get();

        return formatNumber($estimatesDetails->sum('total_quantity'), 'quantity');
    }

    public static function OrganizationInvoiceDraft($org_id)
    {
        return $orgDraftInvoices = Invoice::where(["status" => "draft", "organization_id" => $org_id])->count();
    }

    public static function OrganizationInvoiceSent($org_id)
    {
        return $orgSentInvoices = Invoice::where(["status" => "sent", "organization_id" => $org_id])->count();
    }

    public static function OrganizationInvoicePartialPaid($org_id)
    {
        return $orgPartialPaidInvoices = Invoice::where(["status" => "partially paid", "organization_id" => $org_id])->count();
    }

    public static function OrganizationInvoiceVoid($org_id)
    {
        return $orgVoidInvoices = Invoice::where(["status" => "void", "organization_id" => $org_id])->count();
    }

    public static function OrganizationInvoicePaid($org_id)
    {
        return $orgPaidInvoices = Invoice::where(["status" => "paid", "organization_id" => $org_id])->count();
    }

    public static function OrganizationInvoiceOverdue($org_id)
    {
        return $orgOverdueInvoices = Invoice::whereNotIn('status', ['draft', 'void', 'paid'])
            ->where('due_date', '<', date('Y-m-d H:i:s'))
            ->where(["organization_id" => $org_id])
            ->count();
    }

    public static function OrganizationInvoiceOverdueAmount($org_id)
    {
        $orgOverdueInvoicesAmount = Invoice::whereNotIn('status', ['draft', 'void', 'paid'])
            ->where('due_date', '<', date('Y-m-d H:i:s'))
            ->where(["organization_id" => $org_id])
            ->sum('payment_due');

        return formatNumber($orgOverdueInvoicesAmount, 'price');
    }

    public static function OrganizationInvoiceOverduePercentage($org_id)
    {
        $totalInvoice = Invoice::where(['organization_id' => $org_id])
            ->count();

        if($totalInvoice > 0){
            return formatNumber(((Estimates::OrganizationInvoiceOverdue($org_id) / $totalInvoice) * 100), 'percent');
        }
        return 0;
    }

    public static function OrganizationInvoicePaymentReceived($org_id)
    {
        $orgInvoicesPaymentReceived = InvoicePaymentRecord::where(["organization_id" => $org_id])
            ->sum('payment_made');

        return formatNumber($orgInvoicesPaymentReceived, 'price');
    }

    public static function OrganizationSOQuantityReqPacking($org_id)
    {
        $SOQuantityReqPacking = Estimates::select(
            DB::raw('SUM(estimate_item_details.quantity - estimate_item_details.packed) AS final')
        )->leftJoin('estimate_item_details', function ($join) {
            $join->on('estimates.id', '=', 'estimate_item_details.estimate_id')
                ->where('estimate_item_details.dropshipped', 0)
                ->where('estimate_item_details.deleted_at', null);
        })->whereNotIn('estimates.status', ['draft', 'void'])
            ->where('estimates.organization_id', $org_id)
            ->first()
            ->final ?: 0;
        return formatNumber($SOQuantityReqPacking, 'quantity');
    }

    public static function OrganizationSOQuantityReqInvoicing($org_id)
    {
        $SOQuantityReqInvoicing = Estimates::select(
            DB::raw('SUM(estimate_item_details.quantity - estimate_item_details.invoiced) AS final')
        )->leftJoin('estimate_item_details', function ($join) {
            $join->on('estimates.id', '=', 'estimate_item_details.estimate_id')
                ->where('estimate_item_details.deleted_at', null);
        })->whereNotIn('estimates.status', ['draft', 'void'])
            ->where('estimates.organization_id', $org_id)
            ->first()
            ->final ?: 0;
        return formatNumber($SOQuantityReqInvoicing, 'quantity');
    }

    public static function OrganizationSOQuantityReqShipping($org_id)
    {
        $SOQuantityReqShipping = EstimatesItemDetail::select(
            DB::raw('sum(packed - shipped) AS final')
        )->where('dropshipped', 0)
            ->where('organization_id', $org_id)
            ->first()
            ->final;
        return formatNumber($SOQuantityReqShipping, 'quantity');
    }

    public static function OrganizationSOQuantityReqDelivery($org_id)
    {
        $SOQuantityReqDelivery = EstimatesItemDetail::select(
            DB::raw('sum(shipped - delivered) AS final')
        )->where('dropshipped', 0)
            ->where('organization_id', $org_id)
            ->first()
            ->final;
        return formatNumber($SOQuantityReqDelivery, 'quantity');
    }

    /**
     * Active sales orders ID's which are associate with market like woocom, shopify etc
     *
     * @return object
     */
    public static function marketplaceOrderIds()
    {
        return Estimates::select('estimates.id')->join('sync_orders', function ($join) {
            $join->on('estimates.id', '=', 'sync_orders.estimate_id')
                ->where('sync_orders.organization_id', request()->get('_current_user')->current_organization_id)
                //->where('sync_orders.status', 1)
                ->where('sync_orders.deleted_at', null);
        })
            //->where('estimates.is_active', 1)
            ->groupBy('estimates.id')
            ->pluck('id');
    }

    public static function woocomOrderIds($marketPlaceSlug)
    {
        return Estimates::select('estimates.id')->join('sync_orders', function ($join) {
            $join->on('estimates.id', '=', 'sync_orders.estimate_id')
                ->where('sync_orders.organization_id', request()->get('_current_user')->current_organization_id)
                ->where('sync_orders.deleted_at', null);
        })
            ->where('sync_orders.market_place', $marketPlaceSlug)
            ->groupBy('estimates.id');
    }

    /**
     * get ids for lock orders from woocom, shopify, amazon etc
     *
     * @return object
     */
    public static function lockOrderIds()
    {
        return Estimates::select('estimates.id')->join('sync_orders', function ($join) {
            $join->on('estimates.id', '=', 'sync_orders.estimate_id')
                ->where('sync_orders.organization_id', request()->get('_current_user')->current_organization_id)
                ->where('sync_orders.order_status', 1)
                ->where('sync_orders.deleted_at', null);
        })
            //->where('estimates.is_active', 1)
            ->groupBy('estimates.id')
            ->pluck('id');
    }

    public static function getSyncOrders(){
        return Estimates::select('estimates.id')->join('sync_orders', function ($join) {
            $join->on('estimates.id', '=', 'sync_orders.estimate_id')
                ->where('sync_orders.organization_id', request()->get('_current_user')->current_organization_id);
        })
            ->groupBy('estimates.id')
            ->pluck('id');
    }
    public static function checkESTNo($no,$orgId){
        return Estimates::withTrashed()->where('estimate_no', $no)->where('organization_id', $orgId)->exists();
    }
}
