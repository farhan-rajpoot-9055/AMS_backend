<?php

namespace App\Models\Invoice;

use App\ElasticIndexConfigurators\InvoiceIndexConfigurator;
use App\Models\BaseModel;
use App\Models\Organization\Organization;
use App\Models\SalesOrder\SalesOrder;
use App\Models\SalesReturn\CreditNotes;
use App\Models\SalesReturn\CreditUtilize;
use App\Services\NumberPreferenceService;
use App\Traits\ElasticsearchRawTrait;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\SalesReturn\CreditNoteDetails;

use App\Models\Invoice\InvoiceItemDetail;
use Illuminate\Support\Arr;
use Laravel\Scout\Searchable;

class Invoice extends BaseModel
{
    //use Searchable;
    use SoftDeletes;
    use ElasticsearchRawTrait;

    protected $table = "invoices";

    protected $appends = ['payment_status', 'original_status', 'sync_order', 'is_attachment_deletable','paid_amount','symbol', 'exchanged_currency'];
    //protected $appends = ['payment_status', 'original_status'];

    /**
     * @var string
     */
    protected $indexConfigurator = InvoiceIndexConfigurator::class;

    protected $fillable = [
        'sales_order_id',
        'customer_id',
        'warehouse_id',
        'invoice_no',
        'status',
        'invoice_date',
        'due_date',
        'discount_transaction_level',
        'exchanged_discount_transaction_level',
        'discount_level',
        'discount_type',
        // 'terms',
        'shipping_charge',
        'exchanged_shipping_charge',
        'adjustment',
        'exchanged_adjustment',
        'total',
        'base_currency_id',
        'exchange_rate',
        'exchanged_total',
        'payment_due',
        'exchanged_payment_due',
        'note',
        'billing_address_id',
        'billing_address',
        'shipping_address_id',
        'shipping_address',
        'is_active',
        'currency_id',
        'sales_person_id',
        'invoice_term_name',
        'invoice_term_value',
        'created_by',
        'organization_id',
        'order_no',
        'terms_and_condition',
        'display_name',
        'platform_type',
        'profile_name',
        'start_date',
        'end_date',
        'repeat_duration',
        'next_recurring_inv_date',
        'recurring_invoice',
        'original_invoice_id',
        'recurring_status',
        'reference',
        'estimate_id',
        'journal_exec'
    ];

    /**
     * Get the indexable data array for the model.
     *
     * @return array
     */
    public function toSearchableArray()
    {
        return [
            'invoice_no' => strtolower($this->invoice_no),
            'customer' => strtolower($this->customer['display_name']),
            'order_no' => strtolower($this->order_no),
            'organization_id' => strtolower($this->organization_id)
        ];
    }
    public function  getNoteAttribute($value){
        if($value === null){
            return $value = "";
        }
        return $value;
    }

    function getSymbolAttribute()
    {
        $organization = Organization::where('id',request()->_current_user->current_organization_id)->with('baseCurrency')->first();
        return $organization->baseCurrency->symbol;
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
     * @param $value
     * @return array|mixed
     */
    public function getPaidAmountAttribute($value)
    {
        $total = $this->total;
        $paymentDue = $this->payment_due;

        return round($total - $paymentDue , 2);
    }

    protected $mapping = [
        'properties' => [
            'id' => ['type' => 'integer'],
            'invoice_no' => ['type' => 'text'],
            'customer' => ['type' => 'text'],
            'order_no' => ['type' => 'text'],
            'organization_id' => ['type' => 'integer']
        ]
    ];

    /**
     * Accessor for original_status attribute
     *
     * @return array|mixed
     */
    public function getOriginalStatusAttribute()
    {
        return $this->getOriginal('status');
    }

    /**
     * Function Override getOriginal
     *
     * @return Object|key
     */
    public function getOriginal($key = null, $default = null)
    {
        return  Arr::get($this->original, $key);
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
    public function estimate()
    {
        return $this->belongsTo('App\Models\Estimates\Estimates','estimate_id','id');
    }

    public function saleOrders($order_nos_array)
    {
        $saleOrders = SalesOrder::where(['organization_id' => request()->_current_user->current_organization_id])
            ->whereIn('id', $order_nos_array)
            //->with("saleReturn")
            ->with("salesOrderDetails")
            ->get();
        return $saleOrders;
    }

    public function allOrganCreditNotes($invoice_id, $saleOrderId, $saleRetId, $returnRecId, $itemId, $warehouse_id){
        $creditNotesDetails = CreditNoteDetails::where(['organization_id' => request()->_current_user->current_organization_id])
            ->where(['invoice_id'=>$invoice_id, 'sale_order_id'=>$saleOrderId, 'sale_return_id'=>$saleRetId, 'return_receive_id'=>$returnRecId, 'item_id'=>$itemId, 'warehouse_id'=>$warehouse_id])
            ->get();
        return $creditNotesDetails;
    }

    public function allOrganCreditNotesCompensated($saleOrderId, $saleRetId, $returnRecId, $itemId, $warehouse_id){
        $creditNotesDetails = CreditNoteDetails::where(['organization_id' => request()->_current_user->current_organization_id])
            ->where(['sale_order_id'=>$saleOrderId, 'sale_return_id'=>$saleRetId, 'return_receive_id'=>$returnRecId, 'item_id'=>$itemId, 'warehouse_id'=>$warehouse_id])
            ->get();
        return $creditNotesDetails;
    }

    public function allOrganCreditNotesWithoutSO($invoice_id, $itemId, $warehouse_id, $detailId = null){
        $creditNotesDetails = CreditNoteDetails::where(['organization_id' => request()->_current_user->current_organization_id])
            ->where(['invoice_id'=>$invoice_id, 'sale_order_id'=>null, 'sale_return_id'=>null, 'return_receive_id'=>null, 'item_id'=>$itemId, /*'warehouse_id'=>$warehouse_id,*/ 'invoice_item_details_id' => $detailId])
            ->get();
        return $creditNotesDetails;
    }

    public function itemInInvoice($invoice_id, $itemId, $warehouse_id){
        $invoiceDetail = InvoiceItemDetail::where(['organization_id' => request()->_current_user->current_organization_id])
            ->where(['invoice_id'=>$invoice_id, 'item_id'=>$itemId, 'warehouse_id'=>$warehouse_id, 'deleted_at'=>null])
            ->first();
        if($invoiceDetail){
            return "exist";
        }
        return "not exist";
    }

    public function itemInInvoiceCreditNote($invoice_id, $itemId, $warehouse_id = null){
        $invoiceDetail = InvoiceItemDetail::where(['organization_id' => request()->_current_user->current_organization_id])
            ->where(['invoice_id'=>$invoice_id, 'item_id'=>$itemId, 'deleted_at'=>null]);
        if($warehouse_id){
            $invoiceDetail = $invoiceDetail->where(['warehouse_id'=>$warehouse_id]);
        }
        $invoiceDetail = $invoiceDetail->first();
        if($invoiceDetail){
            return "exist";
        }
        return "not exist";
    }

    /**
     * Accessor of payment status
     *
     * @return mixed|null
     */
    public function getPaymentStatusAttribute()
    {
        return in_array($this->getOriginal('status'), ['paid', 'partially paid']) ? $this->getOriginal('status') : null;
    }

    public function getSyncOrderAttribute()
    {
/*        for books only
        $salesOrder = SalesOrder::where(['sales_order_no'=>$this->order_no,'organization_id'=>$this->organization_id])->with('sync_order')->first();
        $syncOrder = ($salesOrder && $salesOrder->sync_order) ? true : false;*/
        $syncOrder = false;
        return $syncOrder;
    }

    public function getOrderAssociationAttribute()
    {
        $salesOrder = SalesOrder::where(['sales_order_no'=>$this->order_no,'organization_id'=>$this->organization_id])->with('sync_order')->first();
        $syncOrder = ($salesOrder && $salesOrder->sync_order)
            ? $salesOrder->sync_order : [];
        if ($syncOrder) {
            return [
                array('id' => $syncOrder->id,
                    'market_place' => $syncOrder->market_place,
                    'store_id' => $syncOrder->store_id,
                    'store' => [
                        'name' => $syncOrder->store->name,
                        'id' => $syncOrder->store->id,
                        'store_url' => $syncOrder->store->store_url,
                    ])
            ];
        }
        else{
            return  [];
        }
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function customer()
    {
        return $this->hasOne('App\Models\Contact\Contact', 'id', 'customer_id');
    }

    public function itemTransactionContact()
    {
        return $this->hasOne('App\Models\Contact\Contact', 'id', 'customer_id')->select('id', 'display_name');
    }

    public function salesPerson()
    {
        return $this->belongsTo('App\Models\User', 'sales_person_id', 'id');
    }

    /**
     * Sets invoice date
     *
     * @param $value
     */
    /*public function setInvoiceDateAttribute($value)
    {
        $this->attributes['invoice_date'] = isset(request()->get('_current_organization')->time_zone) ?
            convertTimeToUtcZone($value, request()->get('_current_organization')->time_zone) : $value;
    }*/

    /**
     * Accessor of invoice date attribute
     *
     * @param $value
     * @return string
     */
    /*public function getInvoiceDateAttribute($value)
    {
        return isset(request()->get('_current_organization')->time_zone) ?
            convertTimeToUserZone($value, request()->get('_current_organization')->time_zone) : $value;
    }*/

    /**
     * Sets due date
     *
     * @param $value
     */
    /*public function setDueDateAttribute($value)
    {
        $this->attributes['due_date'] = isset(request()->get('_current_organization')->time_zone) ?
            convertTimeToUtcZone($value, request()->get('_current_organization')->time_zone) : $value;
    }*/

    /**
     * Accessor of due date attribute
     *
     * @param $value
     * @return string
     */
    /*public function getDueDateAttribute($value)
    {
        return isset(request()->get('_current_organization')->time_zone) ?
            convertTimeToUserZone($value, request()->get('_current_organization')->time_zone) : $value;
    }*/

    public function organization()
    {
        return $this->belongsTo(
            'App\Models\Organization\Organization',
            'organization_id',
            'id'
        )->with(['getCurrency', 'country']);
    }

    public function getStatusAttribute($value)
    {
        //echo $this->due_date . '---- '. convertTimeToUserZone(date('Y-m-d H:i:s'), request()->get('_current_organization')->time_zone);
        //echo "\r\n\r\n";
        if ($value === 'draft' || $value === 'void' || $value === 'paid') return $value;

        if(isset(request()->get('_current_organization')->time_zone)){
            $timeZone = request()->get('_current_organization')->time_zone;
        }
        else{
            $org = Organization::where('id',$this->organization_id)->first();
            $timeZone = $org->time_zone;
        }
        if ($this->due_date < convertTimeToUserZone(date('Y-m-d H:i:s'), $timeZone)) return 'overdue';

        //if ($this->due_date < convertTimeToUserZone(date('Y-m-d H:i:s'), request()->get('_current_organization')->time_zone)) return 'overdue';
        //if ($this->due_date < date('Y-m-d H:i:s')) return 'overdue';
        return $value;
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function currency()
    {
        return $this->hasOne('App\Models\Currency\Currency', 'id', 'currency_id');
    }

    public function invoiceDetails()
    {
        return $this->hasMany('App\Models\Invoice\InvoiceItemDetail', 'invoice_id', 'id')->with(['item', 'tax', 'salesOrderItemDetail'])->orderBy('sort_order', 'ASC');
    }

    public function creditNotes()
    {
        return $this->hasMany('App\Models\SalesReturn\CreditNotes', 'invoice_id', 'id')->with(['creditNoteDetails']);
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function invoiceCreatedBy()
    {
        return $this->hasOne('App\Models\User', 'id', 'created_by');
    }

    public static function invoiceExist($invoiceId, $organizationId)
    {
        if (Invoice::where('organization_id', $organizationId)->where('id', $invoiceId)->first()) {
            return true;
        }
        return false;
    }

    /**
     * @param $value
     * @return float
     */
    public function getDiscountTransactionLevelAttribute($value)
    {
        return $this->discount_type == 'percent' ? formatNumber($value,'percent') : formatNumber($value,'price');
    }

    /**
     * @param $value
     * @return float
     */
    public function getExchangedDiscountTransactionLevelAttribute($value)
    {
        return $this->discount_type == 'percent' ? formatNumber($value,'percent') : formatNumber($value,'price');
    }

    /**
     * @param $value
     * @return float
     */
    public function getShippingChargeAttribute($value)
    {
        return formatNumber($value,'price');
    }

    /**
     * @param $value
     * @return float
     */
    public function getExchangedShippingChargeAttribute($value)
    {
        return formatNumber($value,'price');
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
    public function getExchangedAdjustmentAttribute($value)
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
     * @param $value
     * @return float
     */
    public function getExchangedTotalAttribute($value)
    {
        return formatNumber($value, 'price');
    }

    /**
     * @param $value
     * @return float
     */
    public function getExchangeRateAttribute($value)
    {
        return formatNumber($value, 'price');
    }

    /**
     * @param $value
     * @return float
     */
    public function getPaymentDueAttribute($value)
    {
        return formatNumber($value, 'price');
    }

    /**
     * @param $value
     * @return float
     */
    public function getExchangedPaymentDueAttribute($value)
    {
        return formatNumber($value, 'price');
    }

    /**
     * Total overdue invoice quantity
     *
     * @return integer
     */
    public static function overdueInvoiceQuantity()
    {
        return Invoice::whereNotIn('status', ['draft', 'void', 'paid'])
            ->where('due_date', '<', date('Y-m-d H:i:s'))
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->count();
    }

    /**
     * Total overdue invoice amount
     *
     * @return double
     */
    public static function overdueInvoiceAmount()
    {
        $overdueInvoiceAmount = Invoice::whereNotIn('status', ['draft', 'void', 'paid'])
            ->where('due_date', '<', date('Y-m-d H:i:s'))
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->sum('payment_due');
        return formatNumber($overdueInvoiceAmount, 'price');
    }

    /**
     * Overdue invoice percentage
     *
     * @return double|int
     */
    public static function overdueInvoicePercentage()
    {
        $totalInvoice = Invoice::where('organization_id', request()->_current_user->current_organization_id)
            ->count();

        if ($totalInvoice) {
            return formatNumber(((self::overdueInvoiceQuantity() / $totalInvoice) * 100), 'percent');
        }
        return 0;
    }

    public static function paymentViaCredit($id,$orgId)
    {
        return CreditUtilize::where(['invoice_id' => $id,'organization_id'=>$orgId])->sum('used_credits');
    }

    public static function paymentRecord($id,$orgId)
    {
        return InvoicePaymentRecord::where(['invoice_id' => $id,'organization_id'=>$orgId])->sum('payment_made');
    }

    public static function exchangedPaymentRecord($id,$orgId)
    {
        return InvoicePaymentRecord::where(['invoice_id' => $id,'organization_id'=>$orgId])->sum('exchanged_payment_made');
    }

    
    public static function getNextInvoiceNo($orgId){
        $invFormat = with(new NumberPreferenceService())->getInvoicePreference($orgId)->preferences->invFormat;
        $invoiceNO = Invoice::withTrashed()->where('organization_id', $orgId)->count() + 1;
        $invoiceNO = str_pad($invoiceNO, 6, '0', STR_PAD_LEFT);
        $finalSONumber = $invFormat.'-'.$invoiceNO;
        while(Invoice::getCheckINVNo($finalSONumber,$orgId) === true){
            $invoiceNO = $invoiceNO + 1;
            $invoiceNO = str_pad($invoiceNO, 6, '0', STR_PAD_LEFT);
            $finalSONumber = $invFormat.'-'.$invoiceNO;
            continue;
        }
        return $finalSONumber;
    }

    public static function getCheckINVNo($no,$orgId){
        return Invoice::withTrashed()->where('invoice_no', $no)->where('organization_id', $orgId)->exists();
    }

    public function getExchangedCurrencyAttribute(){
        if($this->currency_id && $this->currency_id != request()->get('_current_organization')->base_currency_id){
            return true;
        }else{
            return false;
        }
    }
}
