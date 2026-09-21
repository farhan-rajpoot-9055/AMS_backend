<?php

namespace App\Models\SalesReturn;

use function App\Helpers\formatDate;
use App\Models\BaseModel;
use App\Models\Invoice\Invoice;
use App\Models\Organization\Organization;
use App\Services\NumberPreferenceService;
use Illuminate\Database\Eloquent\SoftDeletes;
use ScoutElastic\Searchable;
use App\Traits\ElasticsearchRawTrait;
use App\ElasticIndexConfigurators\CreditNotesIndexConfigurator;

class CreditNotes extends BaseModel
{
    use SoftDeletes;

    protected $table = "credit_notes";
    protected $appends = ['invoice_no', 'invoice_status', 'total_credit', 'total_charges', 'balance',
                            'utilize_credits', 'refund_credits', 'symbol', 'is_attachment_deletable'];

    protected $indexConfigurator = CreditNotesIndexConfigurator::class;

    protected $fillable = [
        'invoice_id',
        'credit_note_no',
        'sale_order_id',
        'customer_id',
        'created_by',
        'organization_id',
        'deduction_status',
        'status',
        'credit_note_date',
        'deductions',
        'issued_credits',
        'directly_sold',
        'platform_type',
        'reference',
        'customer_note',
        'terms_and_condition',
        'journal_exec'
    ];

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
     * Get the indexable data array for the model.
     *
     * @return array
     */
    public function toSearchableArray()
    {
        //dd($this->saleOrder);
        return [
            //'sale_order_id' => strtolower($this->sale_order_id),
            //'sales_order_no' => strtolower($this->saleOrder->sales_order_no),
            //'invoice_id' => strtolower($this->invoice_id),
            'invoice_no' => strtolower(isset($this->invoice->invoice_no) ? $this->invoice->invoice_no : ""),
            'credit_note_no' => strtolower($this->credit_note_no),
            'customer' => strtolower($this->contact['display_name']),
            //'customer_id' => strtolower($this->customer_id),
            //'status' => strtolower($this->status),
            'organization_id' => strtolower($this->organization_id)
        ];
    }

    protected $mapping = [
        'properties' => [
            'id' => ['type' => 'integer'],
            'sale_order_id' => ['type' => 'integer'],
            'sales_order_no' => ['type' => 'text'],
            'invoice_id' => ['type' => 'integer'],
            'invoice_no' => ['type' => 'text'],
            'credit_note_no' => ['type' => 'text'],
            'customer' => ['type' => 'text'],
            'customer_id' => ['type' => 'integer'],
            'status' => ['type' => 'text'],
            'organization_id' => ['type' => 'integer']
        ]
    ];

    public function  getCustomerNoteAttribute($value){
        if($value === null){
            return $value = "";
        }
        return $value;
    }
    public function creditNoteDetails()
    {
        return $this->hasMany('App\Models\SalesReturn\CreditNoteDetails', 'credit_note_id', 'id')->with(['items'])->orderBy('sort_order');
    }

    public function contact(){
        return $this->hasOne('App\Models\Contact\Contact', 'id', 'customer_id');
    }

    public function itemTransactionContact(){
        return $this->hasOne('App\Models\Contact\Contact', 'id', 'customer_id')->select('id', 'display_name');
    }

    public function invoice(){
        return $this->hasOne('App\Models\Invoice\Invoice', 'id', 'invoice_id')->with("invoiceDetails");
    }

    public function saleOrder(){
        return $this->hasOne('App\Models\SalesOrder\SalesOrder', 'id', 'sale_order_id')->with(['saleReturn']);
    }

    public function credit_refunds()
    {
        return $this->hasMany('App\Models\SalesReturn\CreditRefund', 'credit_note_id', 'id');
    }

    public function credit_utilize()
    {
        return $this->hasMany('App\Models\SalesReturn\CreditUtilize', 'credit_note_id', 'id');
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function organization()
    {
        return $this->belongsTo('App\Models\Organization\Organization', 'organization_id', 'id');
    }


    /*public function customer(){
      return $this->hasOne('App\Models\Contact\Contact', 'id', 'customer_id');
    }*/

    function getInvoiceNoAttribute()
    {
        if(isset($this->invoice)){
            if(isset($this->invoice->invoice_no)){
                return $this->invoice->invoice_no;
            }else{
                return "";
            }
        }
        return "";
    }

    function getInvoiceStatusAttribute()
    {
        if(isset($this->invoice)){
            if(isset($this->invoice->status)){
                return $this->invoice->status;
            }else{
                return "";
            }
        }
        return "";
    }

    function getTotalCreditAttribute()
    {
        $organization = Organization::where('id',request()->_current_user->current_organization_id)->with('baseCurrency')->first();
        $symbol = $organization->baseCurrency->symbol;
        $total_credit = 0;
        if(count($this->creditNoteDetails) > 0){
            foreach ($this->creditNoteDetails as $creditNoteDetail){
                $total_credit = $total_credit + $creditNoteDetail->adjustment_amount;
            }
            return formatNumber(($total_credit),'price');
        }else{
            return formatNumber(($total_credit),'price');
        }
    }

    function getSymbolAttribute()
    {
        $organization = Organization::where('id',request()->_current_user->current_organization_id)->with('baseCurrency')->first();
        return $organization->baseCurrency->symbol;
    }

    function getTotalChargesAttribute()
    {
        $organization = Organization::where('id',request()->_current_user->current_organization_id)->with('baseCurrency')->first();
        $symbol = $organization->baseCurrency->symbol;
        $total_charges = 0;
        if(count($this->creditNoteDetails) > 0){
            foreach ($this->creditNoteDetails as $creditNoteDetail){
                if($creditNoteDetail->adjustement_criteria === 'amount') {
                    $total_charges = $total_charges + $creditNoteDetail->adjustment;
                }else {
                    $total_charges = $total_charges + (($creditNoteDetail->adjustment / 100) * $creditNoteDetail->adjustment_amount) ;
                }
            }
            return formatNumber(($total_charges),'price');
        }else{
            return formatNumber(($total_charges),'price');
        }
    }

    function getBalanceAttribute()
    {
        $total_used_credits = 0;
        //if(count($this->credit_refunds) > 0){
        foreach ($this->credit_refunds as $refund){
            $total_used_credits = $total_used_credits + $refund->refund_credits;
        }
        //}
        //if(count($this->credit_utilize) > 0){
        foreach ($this->credit_utilize as $utilize){
            $total_used_credits = $total_used_credits + $utilize->used_credits;
        }
        //}
        return formatNumber(($this->issued_credits - $total_used_credits),'price');
    }

    function getUtilizeCreditsAttribute(){
        $total_used_credits = 0;
        foreach ($this->credit_utilize as $utilize){
            $total_used_credits = $total_used_credits + $utilize->used_credits;
        }
        return formatNumber($total_used_credits,'price');
    }

    function getRefundCreditsAttribute()
    {
        $total_used_credits = 0;

        foreach ($this->credit_refunds as $refund){
            $total_used_credits = $total_used_credits + $refund->refund_credits;
        }
        return formatNumber($total_used_credits,'price');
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
     * Sets credit note date
     *
     * @param $value
     */
    /*public function setCreditNoteDateAttribute($value)
    {
        $this->attributes['credit_note_date'] = isset(request()->get('_current_organization')->time_zone) ?
            convertTimeToUtcZone($value, request()->get('_current_organization')->time_zone) : $value;
    }*/

    public static function AllUtilizeableCreditNotes($orgId,$customerId){
        return CreditNotes::select('id', 'credit_note_date', 'credit_note_no', 'status', 'issued_credits')
            ->whereIn('status', ['open', 'partially applied'])->where(['customer_id'=>$customerId,'organization_id'=>$orgId])->orderBy('credit_note_no', 'desc')->get();
    }

    public static function AllUtilizeableCreditNotesExists($orgId,$customerId){
        return CreditNotes::whereIn('status', ['open', 'partially applied'])
            ->where(['customer_id'=>$customerId,'organization_id'=>$orgId])->exists();
    }

    public static function AllRefundableCreditNotes($orgId){
        return CreditNotes::select('id', 'credit_note_date', 'invoice_id')->whereIn('status', ['open', 'partially applied'])->where('organization_id',$orgId)->with('invoice')->get();
    }

    public static function AllPaymentDueInvoices($orgId,$customerId){
        return Invoice::whereIn('status', ['sent', 'partially paid'])
            ->where(['customer_id'=>$customerId,'organization_id'=>$orgId])->orderBy('invoice_no', 'asc')->get();
    }

    public static function AllPaymentDueInvoicesByDate($orgId,$customerId){
        return Invoice::whereIn('status', ['sent', 'partially paid'])
            ->where(['customer_id'=>$customerId,'organization_id'=>$orgId])->orderBy('invoice_date', 'desc')->get();
    }

    /**
     * get next credit_note_no
     *
     * @param $orgId
     *
     * @return string
     */
    public static function getNextCreditNo($orgId){
        $crFormat = with(new NumberPreferenceService())->getCreditNotePreference()->preferences->crFormat;
        $crNo = CreditNotes::withTrashed()->where('organization_id', $orgId)->count() + 1;
        $crNo = str_pad($crNo, 6, '0', STR_PAD_LEFT);
        $finalPONumber = $crFormat.'-'.$crNo;
        while(CreditNotes::checkCRNo($finalPONumber,$orgId) === true){
            $crNo = $crNo + 1;
            $crNo = str_pad($crNo, 6, '0', STR_PAD_LEFT);
            $finalPONumber = $crFormat.'-'.$crNo;
            continue;
        }
        return $finalPONumber;
    }

    public static function checkCRNo($no,$orgId){
        return CreditNotes::withTrashed()->where('credit_note_no', $no)->where('organization_id', $orgId)->exists();
    }
}
