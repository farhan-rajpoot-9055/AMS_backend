<?php

namespace App\Models\SalesReturn;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

class SalesReturnDetails extends BaseModel
{
    use SoftDeletes;

    protected $table = "sales_return_details";

    protected $fillable = [
        'sale_order_id',
        'sales_order_item_detail_id',
        'sales_return_id',
        'organization_id',
        'item_id',
        'status',
        'quantity',
        'warehouse_id',
        'target_warehouse_id',
        'sort_order',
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

    public function items()
    {
      return $this->belongsTo('App\Models\Item\Item', 'item_id', 'id')->with(['stocks']);
    }

    public function sales_return()
    {
        return $this->belongsTo('App\Models\SalesReturn\SaleReturn', 'sales_return_id','id');
    }

    public static function getSaleReturn($org_id, $sale_order_id, $item_id, $warehouse_id, $SR_id = null, $SOID = null){
        if($SR_id == null){
            return $saleReturn = self::where(['organization_id'=>$org_id, 'sale_order_id'=>$sale_order_id, 'sales_order_item_detail_id'=>$SOID, 'item_id'=>$item_id, 'warehouse_id'=>$warehouse_id, 'deleted_at'=>null])->first();
        }else{
            return $saleReturn = self::where(['organization_id'=>$org_id, 'sale_order_id'=>$sale_order_id, 'sales_order_item_detail_id'=>$SOID, 'item_id'=>$item_id, 'warehouse_id'=>$warehouse_id, 'sales_return_id'=>$SR_id, 'deleted_at'=>null])->first();
        }
    }

    public static function getAllSaleReturns($org_id, $sale_order_id, $item_id, $warehouse_id, $SR_id = null, $SOID = null){
      if($SR_id == null){
        return $saleReturn = self::where(['organization_id'=>$org_id, 'sale_order_id'=>$sale_order_id, 'sales_order_item_detail_id'=>$SOID, 'item_id'=>$item_id, 'warehouse_id'=>$warehouse_id, 'deleted_at'=>null])->orderby('sort_order')->get();
      }else{
        return $saleReturn = self::where(['organization_id'=>$org_id, 'sale_order_id'=>$sale_order_id, 'sales_order_item_detail_id'=>$SOID, 'item_id'=>$item_id, 'warehouse_id'=>$warehouse_id, 'sales_return_id'=>$SR_id, 'deleted_at'=>null])->orderby('sort_order')->get();
      }
    }
}
