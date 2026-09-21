<?php

namespace App\Models\SalesReturn;

use App\Models\BaseModel;
use App\Models\Invoice\Invoice;
use Illuminate\Database\Eloquent\SoftDeletes;

class CreditUtilize extends BaseModel
{
    protected $table = "credit_utilize";
    use SoftDeletes;

    protected $fillable = [
        'invoice_id',
        'credit_note_id',
        'customer_id',
        'sales_order_id',
        'used_credits',
        'credit_utilize_date',
        'status',
        'is_active',
        'currency_id',
        'created_by',
        'organization_id',
        'platform_type'
    ];

    protected $appends = ['invoice_no','invoice_total','invoice_status'];
    /**
     * @param $value
     * @return float
     */
    public function getInvoiceNoAttribute($value)
    {
        $invoiceId = $this->invoice_id;
        if($invoiceId){
            $invoice = Invoice::where('id',$invoiceId)->first();
            if($invoice){
                return $invoice->invoice_no;
            }
        }
        return null;
    }
    /**
     * @param $value
     * @return float
     */
    public function getInvoiceTotalAttribute($value)
    {
        $invoiceId = $this->invoice_id;
        if($invoiceId){
            $invoice = Invoice::where('id',$invoiceId)->first();
            if($invoice){
                return $invoice->total;
            }
        }
        return null;
    }
    /**
     * @param $value
     * @return float
     */
    public function getInvoiceStatusAttribute($value)
    {
        $invoiceId = $this->invoice_id;
        if($invoiceId){
            $invoice = Invoice::where('id',$invoiceId)->first();
            if($invoice){
                return $invoice->status;
            }
        }
        return null;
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
     * Sets refund date
     *
     * @param $value
     */
    /*public function setCreditUtilizeDateAttribute($value){
        $this->attributes['credit_utilize_date'] = isset(request()->get('_current_organization')->time_zone) ?
            convertTimeToUtcZone($value, request()->get('_current_organization')->time_zone) : $value;
    }*/

    /**
     * Accessor of refund date attribute
     *
     * @param $value
     * @return string
     */
   /* public function getCreditUtilizeDateAttribute($value){
        return isset(request()->get('_current_organization')->time_zone) ?
            convertTimeToUserZone($value, request()->get('_current_organization')->time_zone) : $value;
    }*/

    public function credit_note()
    {
        return $this->hasOne('App\Models\SalesReturn\CreditNotes', 'id', 'credit_note_id');
    }

    public function invoice()
    {
        return $this->hasOne('App\Models\Invoice\Invoice', 'id', 'invoice_id');
    }

    public function sales_order()
    {
        return $this->hasOne('App\Models\SalesOrder\SalesOrder', 'id', 'sales_order_id');
    }

    /**
     * @param $value
     * @return float
     */
    public function getUsedCreditsAttribute($value)
    {
        return formatNumber($value, 'price');
    }


    /**
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function currency()
    {
        return $this->hasOne('App\Models\Currency\Currency', 'id', 'currency_id');
    }

    public function organization()
    {
        return $this->belongsTo(
            'App\Models\Organization\Organization',
            'organization_id',
            'id'
        )->with(['getCurrency', 'country']);
    }

    public static function AllUtilizedCreditNotes($invoice_id,$organizationId){
      return CreditUtilize::where(['invoice_id'=>$invoice_id, 'organization_id'=>$organizationId])->with(['invoice', 'credit_note','currency'])->get();
    }
}
