<?php

namespace App\Models\Bill;

use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\BaseModel;

class BillPaymentRecord extends BaseModel
{
    use SoftDeletes;

    protected $table = "bill_payment_records";

    protected $fillable = [ 
        'bill_id',
        'payment_made',
        'payment_date',
        'payment_no',
        'payment_mode',
        'reference',
        'note',
        'is_active',
        'advance_payment_id',
        'currency_id',
        'created_by',
        'organization_id',
        'platform_type'
    ];

    protected $appends = ['bill_no', 'unused_amount','bill_details'];

    /**
     * Returns formatted payment made
     *
     * @return float
     */
    public function getBillNoAttribute()
    {
        $bill_id = $this->bill_id;
        $bill = Bill::where('id',$bill_id)->first();
        if($bill){
            return $bill->bill_no;
        }
       return null;
    }

    /**
     * Returns formatted payment made
     *
     * @param $value
     * @return float
     */
    public function getPaymentMadeAttribute($value)
    {
        return formatNumber($value, 'price');
    }
    /**
     * Returns formatted payment made
     *
     * @return float
     */
    public function getBillDetailsAttribute()
    {
        $bill_id = $this->bill_id;
        $bill = Bill::where('id',$bill_id)->get();
        return $bill;
    }

    /**
     * Sets payment date
     *
     * @param $value
     */
    /*public function setPaymentDateAttribute($value)
    {
        $this->attributes['payment_date'] = isset(request()->get('_current_organization')->time_zone) ?
            convertTimeToUtcZone($value, request()->get('_current_organization')->time_zone) : $value;
    }*/

    /**
     * Accessor of payment date attribute
     *
     * @param $value
     * @return string
     */
    /*public function getPaymentDateAttribute($value)
    {
        return isset(request()->get('_current_organization')->time_zone) ?
            convertTimeToUserZone($value, request()->get('_current_organization')->time_zone) : $value;
    }*/
    public function getUnusedAmountAttribute(){
//       $billId = $this->bill_id;
//       $bill = Bill::where('id',$billId)->first();
//       if($bill){
//           return $bill->balance_due;
//       }
       return 0;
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
    public function bill()
    {
        return $this->hasOne('App\Models\Bill\Bill', 'id', 'bill_id')->with('vendor');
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

}
