<?php

namespace App\Models\Package;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

class PackageItemDetail extends BaseModel
{
    use SoftDeletes;

    protected $table = "package_item_details";

    protected $fillable = [
        'package_id',
        'sales_order_id',
        'sales_order_item_detail_id',
        'item_id',
        'item_name',
        'quantity',
        'stock_id',
        'created_by',
        'organization_id',
        'extra_description',
        'sort_order',
        'platform_type'
    ];

    public function item()
    {
        return $this->belongsTo('App\Models\Item\Item', 'item_id', 'id')->with(['stocks']);
    }

    public function getStocks()
    {
      return $this->belongsTo( 'App\Models\Stock', 'stock_id', 'id' )->with( [ 'warehouse' ] );
    }
    
    public function salesDetail()
    {
        return $this->belongsTo('App\Models\SalesOrder\SalesOrderItemDetail', 'item_id','item_id');
    }

    /**
     * @param $value
     * @return float
     */
    public function getQuantityAttribute($value)
    {
        return formatNumber($value, 'quantity');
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
