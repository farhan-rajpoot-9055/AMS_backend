<?php

namespace App\Models;

use App\Models\BaseModel;
use App\Models\Bill\BillItemDetail;
use App\Models\Invoice\InvoiceItemDetail;
use App\Models\Organization\Organization;
use App\Models\SalesOrder\SalesOrderItemDetail;
use App\Models\SalesReturn\CreditNoteDetails;
use App\Models\SalesReturn\ReturnReceiveDetails;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Scopes\PlatformTypeScope;

class Warehouse extends BaseModel
{
    use SoftDeletes;

    protected $table = 'warehouses';
    protected $appends = ['is_primary'];

    protected $fillable = [
        'name',
        'address',
        'city',
        'state',
        'country_id',
        'zip_code',
        'phone',
        'email',
        'platform_type',
        'is_active',
        'created_by',
        'organization_id',
        'platform_type',
    ];

    /**
     * @return bool
     */
    public function getIsPrimaryAttribute()
    {

        if(isset(request()->get('_current_organization')->primary_warehouse_id)){
            if($this->id == request()->get('_current_organization')->primary_warehouse_id) {
                return true;
            }
            return false;
        }
        else{
            $org = Organization::where('id',$this->organization_id)->first();
            if($this->id == $org->primary_warehouse_id) {
                return true;
            }
            return false;
        }
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function country()
    {
        return $this->hasOne('App\Models\Country', 'id', 'country_id');
    }

    /**
     * Find warehouse id for a specific organization
     *
     * @param  integer $warehouseId
     * @param  integer $organizationId
     * @return mixed
     */
    public static function exists($warehouseId, $organizationId)
    {
        return self::where('id', $warehouseId)
            ->where('organization_id', $organizationId)
            ->exists();
    }

    /**
     * Find warehouse name for a specific organization
     *
     * @param  string $name
     * @param  integer $organizationId
     * @return mixed
     */
    public static function nameExists($name, $organizationId)
    {
        return self::where('name', $name)
            ->where('organization_id', $organizationId)
            ->exists();
    }
    
     /**
     * The "booted" method of the model.
     *
     * @return void
     */
    protected static function booted()
    {
//        static::addGlobalScope(new PlatformTypeScope);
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
     * Check that warehouse is already used in any transaction of a specific organization
     *
     * @param  integer $warehouseId
     * @param  integer $organizationId
     * @return bool
     */
    public static function hasTransactions($warehouseId, $organizationId)
    {
        if (Stock::where('warehouse_id', $warehouseId)->where('organization_id', $organizationId)->first()) {
            return true;
        }
        if(SalesOrderItemDetail::where(['warehouse_id' => $warehouseId, 'organization_id' => $organizationId])->first()){
            return true;
        }
//        if(BillItemDetail::where(['warehouse_id' => $warehouseId, 'organization_id' => $organizationId])->first()){
//            return true;
//        }
        if(InvoiceItemDetail::where(['warehouse_id' => $warehouseId, 'organization_id' => $organizationId])->first()){
            return true;
        }
//        If(ReturnReceiveDetails::where(['warehouse_id' => $warehouseId, 'organization_id' => $organizationId])->first()){
//            return true;
//        }
//        if(CreditNoteDetails::where(['warehouse_id' => $warehouseId, 'organization_id' => $organizationId])->first()){
//            return true;
//        }

        return false;
    }

    /**
     * Checks if a warehouse is primary for the current organization
     *
     * @param $warehouseId
     * @return mixed
     */
    public static function isWarehousePrimary($warehouseId)
    {
        return Organization::where('id', request()->get('_current_user')->current_organization_id)
            ->where('primary_warehouse_id', $warehouseId)
            ->exists();
    }

  /**
   * Find Warehouse by title for a specific organization
   *
   * @param $title
   * @param $organizationId
   * @return mixed
   */
  public static function findWarehouseByTitle($title, $organizationId)
  {
    return self::where('name', $title)
      ->where('organization_id', $organizationId)
      ->first();
  }

}

