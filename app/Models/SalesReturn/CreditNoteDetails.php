<?php

namespace App\Models\SalesReturn;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

class CreditNoteDetails extends BaseModel
{
    use SoftDeletes;

    protected $table = "credit_note_details";
    protected $appends = ['return_charges'];

    protected $fillable = [
        'invoice_id',
        'invoice_item_details_id',
        'credit_note_id',
        'credit_note_date',
        'sale_order_id',
        'sales_order_item_detail_id',
        'sale_return_id',
        'return_receive_id',
        'organization_id',
        'item_id',
        'warehouse_id',
        'status',
        'adjustment_amount',
        'adjustment',
        'adjustement_criteria',
        'quantity_processed',
        'sort_order',
        'return_type',
        'platform_type',
        'extra_description'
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

    public function items()
    {
      return $this->belongsTo('App\Models\Item\Item', 'item_id', 'id')->with(['stocks']);
    }

    public function credit_note()
    {
        return $this->hasOne('App\Models\SalesReturn\CreditNotes', 'id', 'credit_note_id')->with('contact');
    }

    public function invoice_item_detail()
    {
        return $this->hasOne('App\Models\Invoice\InvoiceItemDetail', 'id', 'invoice_item_details_id');
    }

    function getReturnChargesAttribute()
    {
        if($this->adjustement_criteria === 'amount') {
            return $this->adjustment;
        }else {
            return ($this->adjustment / 100) * $this->adjustment_amount;
        }
    }
}
