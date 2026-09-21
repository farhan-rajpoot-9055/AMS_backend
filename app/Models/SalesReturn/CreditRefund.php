<?php

namespace App\Models\SalesReturn;

use App\Models\BaseModel;
use App\Rules\NumberPreference\returnReceivePreferenceCheck;
use Illuminate\Database\Eloquent\SoftDeletes;

class CreditRefund extends BaseModel
{
    protected $table = "credit_refunds";
    use SoftDeletes;

    protected $fillable = [
      'credit_note_id',
      'refund_credits',
      'customer_id',
      'refund_date',
      'refund_mode',
      'reference',
      'note',
      'is_active',
      'currency_id',
      'created_by',
      'organization_id',
      'platform_type'
    ];
 protected $appends =['credit_note_no'];


 public function  getCreditNoteNoAttribute(){
     $creditNoteId = $this->credit_note_id;
     $creditNoteNo = CreditNotes::where('id', $creditNoteId)->first();
     if($creditNoteNo){
         return $creditNoteNo->credit_note_no;
     }else{
         return null;
     }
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
    /*public function setRefundDateAttribute($value){
        $this->attributes['refund_date'] = isset(request()->get('_current_organization')->time_zone) ?
            convertTimeToUtcZone($value, request()->get('_current_organization')->time_zone) : $value;
    }*/

    /**
     * Accessor of refund date attribute
     *
     * @param $value
     * @return string
     */
    /*public function getRefundDateAttribute($value){
        return isset(request()->get('_current_organization')->time_zone) ?
            convertTimeToUserZone($value, request()->get('_current_organization')->time_zone) : $value;
    }*/

    public function credit_note()
    {
        return $this->hasOne('App\Models\SalesReturn\CreditNotes', 'id', 'credit_note_id');
    }

    public function customer()
    {
        return $this->hasOne('App\Models\Contact\Contact', 'id', 'customer_id');
    }

    /**
     * @param $value
     * @return float
     */
    public function getRefundCreditsAttribute($value)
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
}
