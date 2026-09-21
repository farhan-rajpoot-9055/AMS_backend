<?php

namespace App\Models\Invoice;

use App\Models\BaseModel;
use App\Traits\PlatformType;
use App\Scopes\PlatformTypeScope;
use Illuminate\Database\Eloquent\SoftDeletes;

class InvoicePaymentRecord extends BaseModel
{
    protected $table = "invoice_payment_records";
    use SoftDeletes;
    // use PlatformType;

    protected $fillable = [
      'invoice_id',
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
      'created_by',
      'organization_id',
      'platform_type',
      'exchanged_payment_made'
    ];

    protected $appends = ['unused_amount', 'payment_type', 'is_attachment_deletable'];
 
     /**
     * The "booted" method of the model.
     *
     * @return void
     */
    protected static function booted()
    {
//        static::addGlobalScope(new PlatformTypeScope);
    }

    public function  getNoteAttribute($value){
        if($value === null){
            return $value = "";
        }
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

    public function getUnusedAmountAttribute(){
        return 0;
    }

    public function getPaymentTypeAttribute(){
        return 'invoice_payment';
    }

    /**
     * Sets payment date
     *
     * @param $value
     */
    /*public function setPaymentDateAttribute($value){
        $this->attributes['payment_date'] = isset(request()->get('_current_organization')->time_zone) ?
            convertTimeToUtcZone($value, request()->get('_current_organization')->time_zone) : $value;
    }*/

    /**
     * Accessor of shipment date attribute
     *
     * @param $value
     * @return string
     */
    /*public function getPaymentDateAttribute($value){
        return isset(request()->get('_current_organization')->time_zone) ?
            convertTimeToUserZone($value, request()->get('_current_organization')->time_zone) : $value;
    }*/

    public function getInvoice()
    {
        return $this->hasOne( 'App\Models\Invoice\Invoice', 'id', 'invoice_id' );
    }

    public function invoice()
    {
        return $this->hasOne('App\Models\Invoice\Invoice', 'id', 'invoice_id')->with('customer');
    }

    public function advance_payment()
    {
        return $this->hasOne('App\Models\AdvancePayment\AdvancePayment', 'id', 'advance_payment_id');
    }

    /**
     * @param $value
     * @return float
     */
    public function getPaymentMadeAttribute($value)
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
