<?php

namespace App\Models\Bill;

use App\Models\BaseModel;
use App\Models\Organization\Organization;
use App\Services\NumberPreferenceService;
use Illuminate\Database\Eloquent\SoftDeletes;

class Bill extends BaseModel
{
    use SoftDeletes;

    /**
     * @var string
     */
    protected $table = "bills";

    protected $appends = ['payment_status', 'original_status', 'is_receive_from_bill','is_attachment_deletable','currency_symbol'];

    /**
     * @var string
     */
    protected $indexConfigurator = BillIndexConfigurator::class;

    /**
     * @var array
     */
    protected $fillable = [
        'billing_address_id',
        'billing_address',
        'bill_no',
        'order_no',
        'status',
        'bill_date',
        'due_date',
        'total',
        'adjustment',
        'discount_transaction_level',
        'discount_type',
        'balance_due',
        'note',
        'currency_id',
        'vendor_id',
        'is_active',
        'is_billed_from_receive',
        'created_by',
        'organization_id',
        'terms_and_condition',
        'platform_type',
        'profile_name',
        'start_date',
        'end_date',
        'repeat_duration',
        'next_recurring_bills_date',
        'recurring_bills',
        'original_bills_id',
        'recurring_status',
        'invoice_term_name',
        'invoice_term_value',
        'reference',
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
            'bill_no' => strtolower($this->bill_no),
            'vendor' => strtolower($this->vendor['display_name']),
            'order_no' => strtolower($this->order_no),
            'organization_id' => strtolower($this->organization_id)
        ];
    }

    protected $mapping = [
      'properties' => [
        'id' => ['type' => 'integer'],
        'bill_no' => ['type' => 'text'],
        'vendor' => ['type' => 'text'],
        'order_no' => ['type' => 'text'],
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
    public function getCurrencySymbolAttribute($value)
    {
        $organization = Organization::where('id',request()->_current_user->current_organization_id)->with('baseCurrency')->first();
        return $organization->baseCurrency->symbol;
    }
    /**
     * Accessor for bill original_status attribute
     *
     * @return array|mixed
     */
    public function getOriginalStatusAttribute()
    {
        return $this->getOriginal('status');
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
    public function getBillingAddressAttribute($value)
    {
        return ($value) ? json_decode($value) : $value;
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

    /**
     *  Sets bill date
     *
     * @param $value
     */
    /*public function setBillDateAttribute($value)
    {
        $this->attributes['bill_date'] = isset(request()->get('_current_organization')->time_zone) ?
            convertTimeToUtcZone($value, request()->get('_current_organization')->time_zone) : $value;
    }*/

    /**
     * Accessor of bill date attribute
     *
     * @param $value
     * @return string
     */
    /*public function getBillDateAttribute($value)
    {
            return isset(request()->get('_current_organization')->time_zone) ?
            convertTimeToUserZone($value, request()->get('_current_organization')->time_zone) : $value;
    }*/

    /**
     *  Sets due date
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

    /**
     * Returns formatted adjustment
     *
     * @param $value
     * @return float
     */
    public function getAdjustmentAttribute($value)
    {
        return formatNumber($value, 'price');
    }

    /**
     * Returns formatted balance due
     *
     * @param $value
     * @return float
     */
    public function getBalanceDueAttribute($value)
    {
        return formatNumber($value, 'price');
    }


    /**
     * Returns the formatted total
     *
     * @param $value
     * @return float
     */
    public function getTotalAttribute($value)
    {
        return formatNumber($value, 'price');
    }

    /**
     * Returns the formatted discount transaction level
     *
     * @param $value
     * @return float
     */
    public function getDiscountTransactionLevelAttribute($value)
    {
        return formatNumber($value, 'price');
    }

    /**
     * Accessor to update bill overdue status
     * @param string $value
     * @return string
     */
    public function getStatusAttribute($value)
    {
        if ($value === 'paid' || $value === 'void' || $value === 'draft') return $value;
        if ($this->due_date < convertTimeToUserZone(date('Y-m-d H:i:s'), request()->get('_current_organization')->time_zone)) return 'overdue';
        //if ($this->due_date < date('Y-m-d H:i:s')) return 'overdue';
        return $value;
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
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

    /**
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function vendor()
    {
        return $this->hasOne('App\Models\Contact\Contact', 'id', 'vendor_id');
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function itemTransactionContact()
    {
        return $this->hasOne('App\Models\Contact\Contact', 'id', 'vendor_id')->select('id', 'display_name', 'contact_type_id');
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function billCreatedBy()
    {
        return $this->hasOne('App\Models\User', 'id', 'created_by');
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function billItemDetails()
    {
        return $this->hasMany('App\Models\Bill\BillItemDetail', 'bill_id', 'id')->with('item', 'tax')->orderBy('sort_order', 'ASC');
    }

    /**
     * Returns total number of overdue Bill.
     *
     * @return integer
     */
    public static function overdueBillQuantity()
    {
        return Bill::where('due_date', '<', date('Y-m-d H:i:s'))
            ->whereNotIn('status', ['draft', 'paid', 'void'])
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->count();
    }

    /**
     * Returns total number of overdue Bill Amount.
     *
     * @return double
     */
    public static function overdueBillAmount()
    {
        return formatNumber(Bill::where('due_date', '<', date('Y-m-d H:i:s'))
            ->whereNotIn('status', ['draft', 'paid', 'void'])
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->sum('balance_due'), 'price');
    }

    /**
     * Returns total number of overdue bill percentage.
     *
     * @return double|int
     */
    public static function overdueBillPercentage()
    {
        $totalBill = Bill::where('organization_id', request()->_current_user->current_organization_id)->count();

        if ($totalBill) {
            return formatNumber(self::overdueBillQuantity() / $totalBill * 100, 'percent');
        }

        return 0;
    }

    /**
     * Checks whether a bill by the given id exists
     *
     * @param integer $id
     * @return mixed
     */
    public static function doesBillExist($id)
    {
        return Bill::where('id', $id)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->exists();
    }

    public static function OrganizationBillDraft($org_id)
    {
        return $total_bill_draft = Bill::where(["status" => "draft"])
          ->where(["organization_id" => $org_id])->count();
    }

    public static function OrganizationBillOpen($org_id)
    {
        return $total_bill_open = Bill::where(["status" => "open"])
          ->where(["organization_id" => $org_id])->count();
    }

    public static function OrganizationBillPartialPaid($org_id)
    {
        return $total_bill_partial_paid = Bill::where(["status" => "partially paid"])
          ->where(["organization_id" => $org_id])->count();
    }

    public static function OrganizationBillPaid($org_id)
    {
        return $total_bill_paid = Bill::where(["status" => "paid"])
          ->where(["organization_id" => $org_id])->count();
    }


    public static function OrganizationBillPaymentReceived($org_id)
    {
        /*$total_bill_payment_received = Bill::whereIn('status', ['partially paid', 'paid'])
          ->where(["balance_due" => 0, "organization_id" => $org_id])
          ->sum('total');*/
        $total_bill_payment_received = Bill::whereIn('status', ['partially paid', 'paid'])
            ->where(["organization_id" => $org_id])
            ->sum('total');
        $total_bill_payment_due = Bill::whereIn('status', ['partially paid', 'paid'])
            ->where(["organization_id" => $org_id])
            ->sum('balance_due');
        $final_amount = $total_bill_payment_received - $total_bill_payment_due;
        return formatNumber($final_amount, 'price');
    }

    public static function OrganizationBillOverdue($org_id)
    {
        return $total_bill_overdue = Bill::where('due_date', '<', date('Y-m-d H:i:s'))
          ->whereNotIn('status', ['draft', 'paid', 'void'])
          ->where(["organization_id" => $org_id])->count();
    }

    public static function OrganizationBillOverdueBalance($org_id)
    {
        $total_bill_overdue_balance = Bill::where('due_date', '<', date('Y-m-d H:i:s'))
          ->whereNotIn('status', ['draft', 'paid', 'void'])
          ->where(["organization_id" => $org_id])->sum('balance_due');
        return formatNumber($total_bill_overdue_balance, 'price');
    }

    public static function OrganizationBillOverduePercent($org_id)
    {
        $total_bill_overdue = Bill::OrganizationBillOverdue($org_id);
        $total_bill = Bill::where(["organization_id" => $org_id])->count();

        if($total_bill > 0){
          return formatNumber((($total_bill_overdue / $total_bill) * 100), 'price');
        }
        return 0;
    }

    public function getIsReceiveFromBillAttribute(){
        // we can not edit bill which had receive items wo update is_billed_from_receive to 1 for frontend
        // so we can disable edit button there
        //only for Books
        // return  BillReceive::where('bill_id', $this->id)->whereNotNull('receive_id')->exists() ? 1 : 0;
    }

    public static function getNextBillNo($orgId){
        $billFormat = with(new NumberPreferenceService())->getBillPreference()->preferences->blFormat;
        $billNo = Bill::withTrashed()->where('organization_id', $orgId)->count() + 1;
        $billNo = str_pad($billNo, 6, '0', STR_PAD_LEFT);
        $finalBillNumber = $billFormat.'-'.$billNo;
        while(Bill::checkBillNo($finalBillNumber,$orgId) === true){
            $billNo = $billNo + 1;
            $billNo = str_pad($billNo, 6, '0', STR_PAD_LEFT);
            $finalBillNumber = $billFormat.'-'.$billNo;
            continue;
        }
        return $finalBillNumber;
    }
    public static function checkBillNo($no,$orgId){
        return Bill::withTrashed()->where('bill_no', $no)->where('organization_id', $orgId)->exists();
    }
}
