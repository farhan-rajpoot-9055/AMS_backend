<?php

namespace App\Models\AdvancePayment;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

class PaymentRefund extends BaseModel
{
    use SoftDeletes;

    protected $table = 'refunds';
    
    protected $fillable = [ 
        'advance_payment_id',
        'customer_id',
        'refund_date',
        'amount',
        'mode',
        'reference',
        'note',
        'type', // invoice, bill
        'currency_id',
        'created_by',
        'organization_id',
        'platform_type'
    ];

    public function advance_payment()
    {
        return $this->hasOne('App\Models\AdvancePayment\AdvancePayment', 'id', 'advance_payment_id');
    }

    public function customer()
    {
        return $this->hasOne('App\Models\Contact\Contact', 'id', 'customer_id');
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
