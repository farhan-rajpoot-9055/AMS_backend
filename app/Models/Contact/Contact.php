<?php

namespace App\Models\Contact;

use App\ElasticIndexConfigurators\ContactIndexConfigurator;
use App\Models\AdvancePayment\AdvancePayment;
use App\Models\BaseModel;
use App\Models\Estimates\Estimates;
use App\Models\Invoice\InvoiceTerm;
use App\Models\Item\Item;
use App\Models\PaymentMode;
use App\Models\PurchaseOrder\PurchaseOrder;
use App\Models\SalesOrder\SalesOrder;
use App\Models\SalesReturn\CreditNotes;
use App\Traits\ElasticsearchRawTrait;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Invoice\Invoice;
use App\Models\Bill\Bill;
use DB;
use Laravel\Scout\Searchable;

class Contact extends BaseModel
{
    //use Searchable;
    use SoftDeletes;
    use ElasticsearchRawTrait;

    protected $table = "contacts";

    /**
     * @var string
     */
    protected $indexConfigurator = ContactIndexConfigurator::class;

    protected $fillable = [
        'salutation',
        'first_name',
        'last_name',
        'display_name',
        'photo',
        'company_name',
        'email',
        'work_phone',
        'work_phone_secondary',
        'mobile',
        'mobile_secondary',
        'skype',
        'instagram',
        'facebook',
        'twitter',
        'note',
        'designation',
        'department',
        'website',
        'tax_payable',
        'payment_terms',
        'currency_id',
        'is_active',
        'contact_type_id',
        'platform_type',
        'created_by',
        'organization_id',
        'license_no',
        'permit_no',
        'invoice_term_id',
        'social_security_no',
        'language',
        'fax',
        'other_contacts',
        'payment_mode_id',
        'account_no',
        'billing_per_hour',
        'track_payment',
        'opening_balance',
        'as_of_date',
        'tax_exempt',
        'reason_exemption',
        'exemption_details',
        'tax_rate',
        'same_as_billing',
        'sales_person_id',
        'referred_by'
    ];
    protected $appends = ['contact_type', 'attach_with_item', 'has_transaction', 'payment_term_name', 'payment_term_value','payment_mode_name', 'is_attachment_deletable'];
    /**
     * Get the indexable data array for the model.
     *
     * @return array
     */

    public function toSearchableArray()
    {
        return [
            'display_name' => strtolower($this->display_name),
            'first_name' => strtolower($this->first_name),
            'last_name' => strtolower($this->last_name),
            'company' => strtolower($this->company_name),
            'email' => strtolower($this->email),
            'work_phone' => strtolower($this->work_phone),
            'work_phone_secondary' => strtolower($this->work_phone_secondary),
            'mobile' => strtolower($this->mobile),
            'mobile_secondary' => strtolower($this->mobile_secondary),
            'organization_id' => strtolower($this->organization_id)
        ];
    }

    public function  getNoteAttribute($value){
        if($value === null){
            return $value = "";
        }
        return $value;
    }

    public function getWorkPhoneAttribute($value){
        if($value === null || $value === "null"){
            return $value = null;
        }
        return $value;
    }

    public function getWorkPhoneSecondaryAttribute($value){
        if($value === null || $value === "null"){
            return $value = null;
        }
        return $value;
    }

    public function getMobileAttribute($value){
        if($value === null || $value === "null"){
            return $value = null;
        }
        return $value;
    }

    public function getMobileSecondaryAttribute($value){
        if($value === null || $value === "null"){
            return $value = null;
        }
        return $value;
    }

    protected function makeAllSearchableUsing($query)
    {
      return $query->limit(1000);
    }

    protected $mapping = [
      'properties' => [
        'id' => ['type' => 'integer'],
        'display_name' => ['type' => 'text'],
        'first_name' => ['type' => 'text'],
        'last_name' => ['type' => 'text'],
        'company' => ['type' => 'text'],
        'email' => ['type' => 'keyword'],
        'work_phone' => ['type' => 'text'],
        'work_phone_secondary' => ['type' => 'text'],
        'mobile' => ['type' => 'text'],
        'mobile_secondary' => ['type' => 'text'],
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

    // Get paymentMode Name
    public function getPaymentModeNameAttribute()
    {
        $paymentModeId = $this->payment_mode_id;
        if($paymentModeId != null){
            $paymentMode = PaymentMode::where('id',$paymentModeId)->first();
            return $paymentMode->name;
        }else{
            return null;
        }
    }

    // Get paymentTerm Name
    public function getPaymentTermNameAttribute()
    {
        $paymentTermId = $this->invoice_term_id;
        if($paymentTermId != null){
            $paymentTerm =  InvoiceTerm::where('id',$paymentTermId)->first();
            return ($paymentTerm) ? $paymentTerm->name : null;
        }
        else{
            return null;
        }
    }

    // Get paymentTerm Value
    public function getPaymentTermValueAttribute()
    {
        $paymentTermId = $this->invoice_term_id;
        if($paymentTermId != null){
            $paymentTerm =  InvoiceTerm::where('id',$paymentTermId)->first();
            return ($paymentTerm) ? $paymentTerm->value : null;
        }
        else{
            return null;
        }
    }

    // Get status of vendor of it is attach with item or not
    public function getAttachWithItemAttribute()
    {
        $item = Item::where(['vendor_id' => $this->id,'organization_id' => request()->_current_user->current_organization_id])->with(["vendor" => function($q){
            $q->where('contact_type_id', 1); // 1 is vendor
        }])->first();
        if ($item){
            return true;
        }
        return false;
    }
    // Get status of contact of transactions
    public function getHasTransactionAttribute()
    {
        if (
            SalesOrder::where('customer_id', $this->id)
                ->where('organization_id', request()->_current_user->current_organization_id)
                ->exists()
            || PurchaseOrder::where('vendor_id',  $this->id)
                ->where('organization_id', request()->_current_user->current_organization_id)
                ->exists()
            || Invoice::where('customer_id',  $this->id)
                ->where('organization_id', request()->_current_user->current_organization_id)
                ->exists()
            || Bill::where('vendor_id',  $this->id)
                ->where('organization_id', request()->_current_user->current_organization_id)
                ->exists()
            || Estimates::where('customer_id',  $this->id)
                ->where('organization_id', request()->_current_user->current_organization_id)
                ->exists()
            || AdvancePayment::where('customer_id',  $this->id)
                ->where('organization_id', request()->_current_user->current_organization_id)
                ->exists()
            || CreditNotes::where('customer_id',  $this->id)
                ->where('organization_id', request()->_current_user->current_organization_id)
                ->exists()
        ) {
            return true;
        }
        return false;
    }
    public function salesOrders()
    {
        return $this->hasManyThrough(
            'App\Models\SalesOrder\SalesOrderItemDetail',
            'App\Models\SalesOrder\SalesOrder',
            'customer_id',
            'sales_order_id',
            'id',
            'id'
        );
    }

    /**
     * Get vendor by display name
     *
     * @param string $displayName
     * @param integer $organizationId
     * @return mixed
     */
    public static function getVendorByDisplayName($displayName, $organizationId)
    {
        return self::where('display_name', $displayName)
            ->where('contact_type_id', 1)// vendor
            ->where('organization_id', $organizationId)
            ->first();
    }

    public function getContactTypeAttribute()
    {
        return $this->contact_type_id == 1 ? 'vendor' : 'customer';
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

    public static function getPayables($orgId,$contactId)
    {
        return 0;
        $temp = self::where('id', $contactId)
            ->where('organization_id', $orgId)
            ->first()
            ->bills()
            ->whereIn('bills.status', ['open', 'overdue', 'partially paid'])
            ->sum('balance_due');
        return formatNumber($temp,'price');
    }

    public static function getPayablesAll($orgId,$contactIds)
    {
        $temp = self::with('bills')->whereIn('contacts.id', $contactIds)
            ->where('contacts.organization_id', $orgId)
            //->first()
            //->whereIn('bills.status', ['open', 'overdue', 'partially paid'])
            ->groupby('contacts.id')->get();
        //->sum('bills.balance_due', 0);
        //dd(count($temp));
        $tmpBills = [];
        foreach($temp as $tm){
            $openingBalance = isset($tm->opening_balance) ? formatNumber($tm->opening_balance, 'price') : 0;
            $tmpBills[$tm->id] = $openingBalance;
            if(count($tm->bills) > 0){
                foreach($tm->bills as $bill){
                    if($bill->status == 'open' || $bill->status == 'overdue' || $bill->status == 'partially paid'){
                        if($bill->balance_due > 0){
                            $tmpBills[$tm->id] = formatNumber($tmpBills[$tm->id] + $bill->balance_due, 'price');
                        }
                    }
                }
            }
        }
        //dd($tmpBills);
        //dd(exit('end'));
        //return formatNumber($temp,'price');
        return $tmpBills;
    }

    public static function getReceivables($orgId,$contactId)
    {
        return 0;
        $paymentTotal = Invoice::join('invoice_payment_records', 'invoices.id', '=', 'invoice_payment_records.invoice_id')
            ->whereNull('invoice_payment_records.deleted_at')
            ->where('customer_id', $contactId)
            ->whereNull('invoices.deleted_at')
            ->whereNotIn('invoices.status', ['void', 'draft'])
            ->where('invoices.organization_id', $orgId)
            ->sum('invoice_payment_records.payment_made');

        $creditPayment = Invoice::join('credit_utilize', 'invoices.id', '=', 'credit_utilize.invoice_id')
            ->whereNull('credit_utilize.deleted_at')
            ->where('invoices.customer_id', $contactId)
            ->whereNull('invoices.deleted_at')
            ->whereNotIn('invoices.status', ['void', 'draft'])
            ->where('invoices.organization_id', $orgId)
            ->sum('credit_utilize.used_credits');

        $amountTotal = Invoice::where('customer_id', $contactId)
            ->whereNull('invoices.deleted_at')
            ->whereNotIn('invoices.status', ['void', 'draft'])
            ->where('invoices.organization_id', $orgId)
            ->sum('invoices.total');
        return formatNumber(($amountTotal - ($paymentTotal+$creditPayment)),'price');
    }

    public static function getReceivablesAll($orgId, $contactIds)
    {
        $paymentTotal = Invoice::join('invoice_payment_records', 'invoices.id', '=', 'invoice_payment_records.invoice_id')
            ->whereNull('invoice_payment_records.deleted_at')
            ->whereIn('customer_id', $contactIds)
            ->whereNull('invoices.deleted_at')
            ->whereNotIn('invoices.status', ['void', 'draft'])
            ->where('invoices.organization_id', $orgId)
            //->groupby('customer_id')
            ->get();
        //->sum('invoice_payment_records.payment_made');
        $tempPaymentTotal = [];
        foreach($contactIds as $id){
            $tempPaymentTotal[$id] = formatNumber(0, 'price');
            foreach($paymentTotal as $pt){
                //var_dump("aaaaaa".$pt->customer_id)."\r\n";
                if($pt->payment_made > 0 && $pt->customer_id == $id){
                    $tempPaymentTotal[$id] = formatNumber($tempPaymentTotal[$id] +  $pt->payment_made, 'price');
                }
            }
        }
        /*foreach($tempPaymentTotal as $tpt){
            var_dump($tpt);
            echo "\r\n";
        }
        dd(count($tempPaymentTotal));*/

        $creditPayment = Invoice::join('credit_utilize', 'invoices.id', '=', 'credit_utilize.invoice_id')
            ->whereNull('credit_utilize.deleted_at')
            ->whereIn('invoices.customer_id', $contactIds)
            ->whereNull('invoices.deleted_at')
            ->whereNotIn('invoices.status', ['void', 'draft'])
            ->where('invoices.organization_id', $orgId)
            //->sum('credit_utilize.used_credits');
            ->get();
        $tempCreditPayment = [];
        foreach($contactIds as $id){
            $tempCreditPayment[$id] = formatNumber(0, 'price');
            foreach($creditPayment as $cp){
                //var_dump("aaaaaa".$cp->customer_id)."\r\n";
                if($cp->used_credits > 0 && $cp->customer_id == $id){
                    //var_dump("aaaaaa".$cp->customer_id."---->".$cp->used_credits);
                    //echo "<br />";
                    $tempCreditPayment[$id] = formatNumber($tempCreditPayment[$id] +  $cp->used_credits, 'price');
                }
            }
        }
        /*foreach($tempCreditPayment as $key => $tcp){
            var_dump($key."--->".$tcp);
            echo "<br />";
        }
        dd(count($tempCreditPayment));*/

        $amountTotal = Invoice::whereIn('customer_id', $contactIds)
            ->whereNull('invoices.deleted_at')
            ->whereNotIn('invoices.status', ['void', 'draft'])
            ->where('invoices.organization_id', $orgId)
            //->sum('invoices.total');
            ->get();

        $tempAmountTotal= [];
        foreach($contactIds as $id){
            $tempAmountTotal[$id] = formatNumber(0, 'price');
            foreach($amountTotal as $at){
                //var_dump("aaaaaa".$at->customer_id)."\r\n";
                if($at->total > 0 && $at->customer_id == $id){
                    //var_dump("aaaaaa".$at->customer_id."---->".$at->total);
                    //echo "<br />";
                    $tempAmountTotal[$id] = formatNumber($tempAmountTotal[$id] +  $at->total, 'price');
                }
            }
        }
        /*foreach($tempAmountTotal as $key => $tat){
            var_dump($key."--->".$tat);
            echo "<br />";
        }
        dd(count($tempAmountTotal));*/

        $finalRecieved = [];
        foreach($contactIds as $id){
            $finalRecieved[$id] = array(
                "paymentTotal"=>formatNumber($tempPaymentTotal[$id], 'price'),
                "creditPayment"=>formatNumber($tempCreditPayment[$id], 'price'),
                "amountTotal"=>formatNumber($tempAmountTotal[$id], 'price'),
                "receivedTotal"=>formatNumber(($tempAmountTotal[$id] - ($tempPaymentTotal[$id]+$tempCreditPayment[$id])), 'price'),
            );
        }

        return $finalRecieved;
    }

    public function contactAddresses()
    {
        return $this->hasMany('App\Models\Contact\ContactAddress', 'contact_id', 'id');
    }

    public function invoiceTerms()
    {
        return $this->hasOne('App\Models\Invoice\InvoiceTerm', 'id', 'invoice_term_id');
    }

    public function contactPersons()
    {
        return $this->hasMany('App\Models\Contact\ContactPerson', 'contact_id', 'id')->orderBy('created_at', 'desc');
    }

    public function currency()
    {
        return $this->belongsTo('App\Models\Currency\Currency', 'currency_id', 'id');
    }

    public function invoices()
    {
        return $this->hasMany('App\Models\Invoice\Invoice', 'customer_id', 'id');
    }

    public function purchaseOrders()
    {
        return $this->hasMany(
            'App\Models\PurchaseOrder\PurchaseOrder',
            'vendor_id',
            'id'
        );
    }

    public function purchaseOrderDetails()
    {
        return $this->hasManyThrough(
            'App\Models\PurchaseOrder\PurchaseOrderItemDetail',
            'App\Models\PurchaseOrder\PurchaseOrder',
            'vendor_id',
            'purchase_order_id',
            'id',
            'id'
        );
    }

    public function bills()
    {
        return $this->hasMany('App\Models\Bill\Bill', 'vendor_id', 'id');
    }

    public function receives()
    {
        return $this->hasManyThrough(
            'App\Models\Receive\Receive',
            'App\Models\PurchaseOrder\PurchaseOrder',
            'vendor_id',
            'purchase_order_id',
            'id',
            'id'
        )->with('receiveDetail');
    }

    public function customFields()
    {
        return $this->hasMany('App\Models\Contact\ContactCustomField', 'contact_id', 'id')->with('getCustomFieldLabel');
    }

    /**
     * Find contact id for a specific organization
     *
     * @param integer $contactId
     * @param integer $organizationId
     * @return mixed
     */
    public static function exists($contactId, $organizationId)
    {
        return self::where('id', $contactId)
            ->where('organization_id', $organizationId)
            ->exists();
    }

    /**
     * Find display name for a specific organization
     *
     * @param string $displayName
     * @param integer $organizationId
     * @return mixed
     */
    public static function displayNameExists($displayName, $organizationId)
    {
        return self::where('display_name', $displayName)
            ->where('organization_id', $organizationId)
            ->exists();
    }

    /**
     * Find email for a specific organization
     *
     * @param string $email
     * @param integer $organizationId
     * @return mixed
     */
    public static function emailExists($email, $organizationId)
    {
        return self::where('email', $email)
            ->where('organization_id', $organizationId)
            ->exists();
    }

    /**
     * Check that contact is already used in any transaction of a specific organization
     *
     * @param integer $contactId
     * @param integer $organizationId
     * @return bool
     */
    public static function hasTransactions($contactId, $organizationId)
    {
        if (SalesOrder::where('customer_id', $contactId)
                ->where('organization_id', $organizationId)
                ->exists()
            || PurchaseOrder::where('vendor_id', $contactId)
                ->where('organization_id', $organizationId)
                ->exists()
            || Invoice::where('customer_id', $contactId)
                ->where('organization_id', $organizationId)
                ->exists()
            || Bill::where('vendor_id', $contactId)
                ->where('organization_id', $organizationId)
                ->exists()
        ) {
            return true;
        }

        return false;
    }

    /**
     * Total payable of a vendor
     *
     * @param integer $contactId
     * @param integer $organizationId
     * @return mixed
     */
    public static function totalPayable($contactId, $organizationId)
    {
        /*$temp = self::where('id', $contactId)
            ->where('organization_id', $organizationId)
            ->first()
            ->bills()
            ->whereNotIn('bills.status', ['draft', 'void', 'paid'])
            ->sum('balance_due');
        return formatNumber($temp,'price');
        //return round($Temp, 2);*/
        $temp = self::where('id', $contactId)
            ->where('organization_id', $organizationId)->with('bills')
            ->first();
        $amount = 0;
        foreach($temp->bills as $bill){
            if($bill->status == 'overdue' || $bill->status == 'open' || $bill->status == 'partially paid'){
                $amount = $amount + $bill->balance_due;
            }
        }
        return formatNumber($amount,'price');
    }

    /**
     * Total Outstanding payable of a vendor
     *
     * @param integer $contactId
     * @param integer $organizationId
     * @return mixed
     */
    public static function totalOutstandingPayable($contactId, $organizationId)
    {
      /*$temp = self::where('id', $contactId)
        ->where('organization_id', $organizationId)
        ->first()
        ->bills()
        ->whereIn('bills.status', ['open', 'overdue', 'partially paid'])
        ->sum('balance_due');
      return formatNumber($temp,'price');
      //return round($Temp, 2);*/
        $temp = self::where('id', $contactId)
            ->where('organization_id', $organizationId)->with('bills')
            ->first();
        $amount = 0;
        foreach($temp->bills as $bill){
            if($bill->status == 'overdue'){
                $amount = $amount + $bill->balance_due;
            }
        }
        return formatNumber($amount,'price');
    }

    /**
     * Total items ordered quantity of a vendor
     *
     * @param integer $contactId
     * @param integer $organizationId
     * @return mixed
     */
    public static function totalItemsOrdered($contactId, $organizationId)
    {
        $items = self::where('id', $contactId)
            ->where('organization_id', $organizationId)
            ->first()
            ->purchaseOrderDetails()
            ->whereNotIn('purchase_orders.status', ['cancelled', 'draft'])
            ->sum('quantity');
        return formatNumber($items,'quantity');
    }

    /**
     * Total items to be received quantity of a vendor
     *
     * @param integer $contactId
     * @param integer $organizationId
     * @return mixed
     */
    public static function totalItemsToBeReceived($contactId, $organizationId)
    {
        $result = self::where('id', $contactId)
            ->where('organization_id', $organizationId)
            ->first()
            ->purchaseOrderDetails()
            ->whereNotIn('purchase_orders.status', ['cancelled', 'draft'])
            ->whereNotIn(DB::raw("IFNULL(type, '')"), ['dropship'])
            ->get(['quantity', 'received_quantity']);
        $items = $result->sum('quantity') - $result->sum('received_quantity');
        return formatNumber($items,'quantity');
        //return $result->sum('quantity') - $result->sum('received_quantity');
    }

    /**
     * Total receivable of a customer
     *
     * @param integer $contactId
     * @param integer $organizationId
     * @return mixed
     */
    public static function totalReceivable($contactId, $organizationId)
    {
        $paymentTotal = Invoice::join('invoice_payment_records', 'invoices.id', '=', 'invoice_payment_records.invoice_id')
            ->whereNull('invoice_payment_records.deleted_at')
            ->where('customer_id', $contactId)
            ->whereNull('invoices.deleted_at')
            ->whereNotIn('invoices.status', ['void', 'draft'])
            ->where('invoices.organization_id', $organizationId)
            ->sum('invoice_payment_records.payment_made');

        $creditPayment = Invoice::join('credit_utilize', 'invoices.id', '=', 'credit_utilize.invoice_id')
            ->whereNull('credit_utilize.deleted_at')
            ->where('invoices.customer_id', $contactId)
            ->whereNull('invoices.deleted_at')
            ->whereNotIn('invoices.status', ['void', 'draft'])
            ->where('invoices.organization_id', $organizationId)
            ->sum('credit_utilize.used_credits');

        $amountTotal = Invoice::where('customer_id', $contactId)
            ->whereNull('invoices.deleted_at')
            ->whereNotIn('invoices.status', ['void', 'draft'])
            ->where('invoices.organization_id', $organizationId)
            ->sum('invoices.total');

        /*$amount = Invoice::where('customer_id', $contactId)
            ->whereNull('invoices.deleted_at')
            ->whereNotIn('invoices.status', ['void', 'draft'])
            ->where('invoices.organization_id', $organizationId)
            //->where('invoices.invoice_date', '<', $startingDate)
            ->sum('invoices.payment_due');
        $amount = self::where('id', $contactId)
            ->where('organization_id', $organizationId)
            ->whereNull('deleted_at')
            ->first()
            ->invoices()
            ->whereNotIn('invoices.status', ['draft', 'void'])
            ->sum('payment_due');
        //var_dump('$paymentTotal', $paymentTotal);
        //var_dump('$amountTotal', $amountTotal);
        //var_dump('$amount', $amount);
        return formatNumber($amount,'price');*/
        return formatNumber(($amountTotal - ($paymentTotal + $creditPayment)),'price');
    }

    /**
     * Total sales quantity of a customer
     *
     * @param integer $contactId
     * @param integer $organizationId
     * @return mixed
     */
    public static function totalSales($contactId, $organizationId)
    {
        return self::where('id', $contactId)
            ->where('organization_id', $organizationId)
            ->first()
            ->salesOrders()
            ->whereNotIn('sales_orders.status', ['draft', 'void'])
            ->sum('quantity');
    }

    /**
     * Total invoiced quantity of a customer
     *
     * @param integer $contactId
     * @param integer $organizationId
     * @return mixed
     */
    public static function totalInvoiced($contactId, $organizationId)
    {
        return self::where('id', $contactId)
            ->where('organization_id', $organizationId)
            ->first()
            ->salesOrders()
            ->sum('invoiced');
    }

    /**
     * Total to be invoiced quantity of a customer
     *
     * @param integer $contactId
     * @param integer $organizationId
     * @return mixed
     */
    public static function totalToBeInvoiced($contactId, $organizationId)
    {
        $received = self::totalSales($contactId, $organizationId) - self::totalInvoiced($contactId, $organizationId);
        return formatNumber($received,'quantity');
    }

    /**
     * Total packed quantity of a customer
     *
     * @param integer $contactId
     * @param integer $organizationId
     * @return mixed
     */
    public static function totalPacked($contactId, $organizationId)
    {
        return self::where('id', $contactId)
            ->where('organization_id', $organizationId)
            ->first()
            ->salesOrders()
            ->sum('packed');
    }

    /**
     * Total to be packed quantity of a customer
     *
     * @param integer $contactId
     * @param integer $organizationId
     * @return mixed
     */
    public static function totalToBePacked($contactId, $organizationId)
    {
        $packed = self::totalSales($contactId, $organizationId) - self::totalPacked($contactId, $organizationId);
        return formatNumber($packed,'quantity');
    }

    /**
     * Total shipped quantity of a customer
     *
     * @param integer $contactId
     * @param integer $organizationId
     * @return mixed
     */
    public static function totalShipped($contactId, $organizationId)
    {
        return self::where('id', $contactId)
            ->where('organization_id', $organizationId)
            ->first()
            ->salesOrders()
            ->sum('shipped');
    }

    /**
     * Total to be shipped quantity of a customer
     *
     * @param integer $contactId
     * @param integer $organizationId
     * @return mixed
     */
    public static function totalToBeShipped($contactId, $organizationId)
    {
        $shipped = self::totalPacked($contactId, $organizationId) - self::totalShipped($contactId, $organizationId);
        return formatNumber($shipped,'quantity');
    }

    public static function isCurrencyEditable($contactId, $organizationId)
    {
        if (PurchaseOrder::where('vendor_id', $contactId)
                ->where('organization_id', $organizationId)
                ->exists()
            || SalesOrder::where('customer_id', $contactId)
                ->where('organization_id', $organizationId)
                ->exists()
        ) {
            return false;
        }

        return true;
    }

    public static function getTotalContactInOrganization($org_id){
        return Contact::where(['organization_id'=>$org_id])->count();
    }

    public static function getTotalCustomersInOrganization($org_id){
        return Contact::where(['contact_type_id'=> 2,'organization_id'=>$org_id])->count();
    }

    public static function getTotalVendorsInOrganization($org_id){
        return Contact::where(['contact_type_id'=> 1,'organization_id'=>$org_id])->count();
    }

    public static function getActiveContactsInOrganization($org_id){
        return Contact::where(['is_active'=> 1,'organization_id'=>$org_id])->count();
    }

    public static function getInactiveContactsInOrganization($org_id){
        return Contact::where(['is_active'=> 0,'organization_id'=>$org_id])->count();
    }

    // Get status of contact of transactions
    public static function hasTransaction($contactId,$organizationId)
    {
        if (
             Estimates::where('customer_id', $contactId)
                ->where('organization_id',$organizationId)
                ->exists()
            || Invoice::where('customer_id',  $contactId)
                ->where('organization_id', $organizationId)
                ->exists()
            || AdvancePayment::where('customer_id',  $contactId)
                ->where('organization_id', $organizationId)
                ->exists()
            || CreditNotes::where('customer_id',  $contactId)
                ->where('organization_id', $organizationId)
                ->exists()
            || PurchaseOrder::where('vendor_id',  $contactId)
                ->where('organization_id', $organizationId)
                ->exists()

            || Bill::where('vendor_id',  $contactId)
                ->where('organization_id', $organizationId)
                ->exists()
        ) {
            return true;
        }
        return false;
    }

    public static function getPendingInvoices($contacts, $orgId){
        foreach ($contacts as $contact){
            $invoices = Invoice::where('organization_id', $orgId)
                ->where('customer_id', $contact->id)
                ->whereNotIn('status', ['draft', 'void', 'paid'])
                ->count();
            $contact->pending_invoices = $invoices;
        }
        return $contacts;
    }

    public static function getPendingBills($contacts, $orgId){
        foreach ($contacts as $contact){
            $bills = Bill::where('organization_id', $orgId)
                ->where('vendor_id', $contact->id)
                ->whereNotIn('status', ['draft', 'void', 'paid'])
                ->count();
            $contact->pending_bills = $bills;
        }
        return $contacts;
    }
}
