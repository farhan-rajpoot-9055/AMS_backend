<?php

namespace App\Models\SalesReturn;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

class ReturnReceiveDetails extends BaseModel
{
    use SoftDeletes;

    protected $table = "return_receive_details";

    protected $fillable = [
        'sale_order_id',
        'sales_order_item_detail_id',
        'return_receive_id',
        'sales_return_id',
        'organization_id',
        'item_id',
        'warehouse_id',
        'target_warehouse_id',
        'status',
        'quantity',
        'damaged_reason',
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

    public static function getReturnReceiveDetail($org_id, $sales_return_id, $item_id, $warehouse_id, $RR_id = null, $SOID = null, $field='warehouse_id'){
      if($RR_id == null){
        return $returnReceived = self::where(['organization_id'=>$org_id, 'sales_return_id'=>$sales_return_id, 'sales_order_item_detail_id'=>$SOID, 'item_id'=>$item_id, $field=>$warehouse_id, 'deleted_at'=>null])->first();
      }else{
        return $returnReceived = self::where(['organization_id'=>$org_id, 'sales_return_id'=>$sales_return_id, 'sales_order_item_detail_id'=>$SOID, 'item_id'=>$item_id, $field=>$warehouse_id, 'return_receive_id'=>$RR_id, 'deleted_at'=>null])->first();
      }
    }

    public static function getAllReturnReceivesDetails($org_id, $sales_return_id, $item_id, $warehouse_id, $RR_id = null, $SOID = null, $field='warehouse_id'){
      if($RR_id == null){
        return $saleReturn = self::where(['organization_id'=>$org_id, 'sales_return_id'=>$sales_return_id, 'sales_order_item_detail_id'=>$SOID, 'item_id'=>$item_id, $field=>$warehouse_id, 'deleted_at'=>null])->get();
      }else{
        return $saleReturn = self::where(['organization_id'=>$org_id, 'sales_return_id'=>$sales_return_id, 'sales_order_item_detail_id'=>$SOID, 'item_id'=>$item_id, $field=>$warehouse_id, 'return_receive_id'=>$RR_id, 'deleted_at'=>null])->get();
      }
    }
}
