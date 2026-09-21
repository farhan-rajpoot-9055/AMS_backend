<?php

namespace App\Models\Invoice;
use App\Models\Bill\Bill;
use App\Models\Contact\Contact;
use App\Models\Estimates\Estimates;
use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class InvoiceTerm extends BaseModel
{
    use HasFactory, SoftDeletes;

    protected $table = "invoice_terms";
    protected $appends =    ['has_transactions'];
    protected $fillable = [
        'name',
        'value',
        'deletable',
        'created_by',
        'organization_id',
        'platform_type',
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

    public function getHasTransactionsAttribute()
    {
        $organizationId = $this->organization_id;
        if (Contact::where('organization_id', $organizationId)->
            where('invoice_term_id', $this->id)->first()
            || Estimates::where('organization_id', $organizationId)
                ->where('payment_term_name', $this->name)->first()
            || Invoice::where('organization_id', $organizationId)
                ->where('invoice_term_name', $this->name)->first()
            || Bill::where('organization_id', $organizationId)
                ->where('invoice_term_name', $this->name)->first()
        ){
            return true;
        }
        return false;
    }

}
