<?php

namespace App\Models\SalesReturn;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;
use ScoutElastic\Searchable;
use App\ElasticIndexConfigurators\SalesReturnIndexConfigurator;
use App\Traits\ElasticsearchRawTrait;

class SaleReturn extends BaseModel
{
    use SoftDeletes;

    protected $table = "sales_returns";
    protected $appends = ['return_quantity', 'return_items', 'status', 'back_stock'];

    protected $indexConfigurator = SalesReturnIndexConfigurator::class;

    protected $fillable = [
        'sale_order_id',
        'sales_return_no',
        'customer_id',
        'created_by',
        'organization_id',
        'sales_return_status',
        'sales_return_date',
        'add_back_stock',
        'return_reason',
        'return_reason_description',
        'shipped_id',
        'platform_type'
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
        //dd($this->salesOrder->sales_order_no);
        return [
          //'sale_order_id' => strtolower($this->sale_order_id),
          'sales_return_no' => strtolower($this->sales_return_no),
          'sales_order_no' => strtolower(($this->salesOrder) ? $this->salesOrder->sales_order_no : null),
          'customer' => strtolower(($this->customer) ? $this->customer->display_name : null),
          //'customer_id' => strtolower($this->customer_id),
          //'sales_return_status' => strtolower($this->sales_return_status),
          'return_reason' => strtolower($this->return_reason),
          'organization_id' => strtolower($this->organization_id)
        ];
    }

    protected $mapping = [
      'properties' => [
        'id' => ['type' => 'integer'],
        'sale_order_id' => ['type' => 'integer'],
        'sales_return_no' => ['type' => 'text'],
        'sales_order_no' => ['type' => 'text'],
        'customer' => ['type' => 'text'],
        'customer_id' => ['type' => 'integer'],
        'sales_return_status' => ['type' => 'text'],
        'return_reason' => ['type' => 'text'],
        'organization_id' => ['type' => 'integer']
      ]
    ];

    public function salesReturnDetails()
    {
        return $this->hasMany('App\Models\SalesReturn\SalesReturnDetails', 'sales_return_id', 'id')->with(['items'])->orderby('sort_order','ASC');
    }

    public function returnReceives(){
        return $this->hasMany('App\Models\SalesReturn\ReturnReceives', 'sales_return_id', 'id')->with("returnReceivesDetails");
    }

    public function salesOrder(){
        return $this->hasOne('App\Models\SalesOrder\SalesOrder', 'id', 'sale_order_id')->with("salesOrderDetails");
    }

    public function customer(){
        return $this->hasOne('App\Models\Contact\Contact', 'id', 'customer_id');
    }

    public function itemTransactionContact(){
        return $this->hasOne('App\Models\Contact\Contact', 'id', 'customer_id')->select('id', 'display_name');
    }

    function getReturnQuantityAttribute()
    {
        if(count($this->salesReturnDetails) > 0){
            $total_quantity = 0;
            foreach ($this->salesReturnDetails as $returnDetail){
                $total_quantity = $total_quantity + $returnDetail->quantity;
            }
            return $total_quantity;
        }else{
            return 0;
        }
    }

    function getReturnItemsAttribute()
    {
        if(count($this->salesReturnDetails) > 0){
            return count($this->salesReturnDetails);
        }else{
            return 0;
        }
    }

    function getBackStockAttribute()
    {
        if($this->add_back_stock == 1){
            return 'Yes';
        }else{
            return 'No';
        }
    }

    function getStatusAttribute()
    {
        if($this->sales_return_status == 'closed'){
            return 'received';
        }
        return $this->sales_return_status;
    }

    /**
     * Sets sales return date
     *
     * @param $value
     */
    /*public function setSalesReturnDateAttribute($value)
    {
        $this->attributes['sales_return_date'] = isset(request()->get('_current_organization')->time_zone) ?
            convertTimeToUtcZone($value, request()->get('_current_organization')->time_zone) : $value;
    }*/

}
