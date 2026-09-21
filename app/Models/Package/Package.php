<?php

namespace App\Models\Package;

use App\Models\BaseModel;
use App\Models\SalesOrder\SalesOrder;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\ElasticsearchRawTrait;

class Package extends BaseModel
{
    use SoftDeletes;

    protected $table = "packages";

    /**
     * @var string
     */
    protected $indexConfigurator = PackageIndexConfigurator::class;

    protected $fillable = [
        'package_no',
        'sales_order_id',
        'customer_id',
        'warehouse_id',
        'package_date',
        'status',
        'total_quantity',
        'created_by',
        'organization_id',
        'is_active',
        'platform_type'
    ];

    /**
     * Get the indexable data array for the model.
     *
     * @return array
     */
    public function toSearchableArray()
    {
        return [
            'package_no' => strtolower($this->package_no),
            'customer' => strtolower($this->customer['display_name']),
            'sales_order_no' => strtolower($this->salesorder['sales_order_no']),
            'organization_id' => strtolower($this->organization_id)
        ];
    }

    protected $mapping = [
      'properties' => [
        'id' => ['type' => 'integer'],
        'package_no' => ['type' => 'text'],
        'customer' => ['type' => 'text'],
        'sales_order_no' => ['type' => 'text'],
        'organization_id' => ['type' => 'integer']
      ]
    ];

    /**
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function customer()
    {
        return $this->hasOne('App\Models\Contact\Contact', 'id', 'customer_id');
    }

    /**
     * Sets package date
     *
     * @param $value
     */
    /*public function setPackageDateAttribute($value)
    {
        $this->attributes['package_date'] = isset(request()->get('_current_organization')->time_zone) ?
            convertTimeToUtcZone($value, request()->get('_current_organization')->time_zone) : $value;
    }*/

    /**
     * Accessor of package date attribute
     *
     * @param $value
     * @return string
     */
    /*public function getPackageDateAttribute($value)
    {
        return isset(request()->get('_current_organization')->time_zone) ?
            convertTimeToUserZone($value, request()->get('_current_organization')->time_zone): $value;
    }*/

    public function organization()
    {
        return $this->belongsTo(
            'App\Models\Organization\Organization',
            'organization_id',
            'id'
        )->with(['getCurrency', 'country']);
    }

    // public function packageDetails()
    // {
    //     return $this->hasMany('App\Models\Package\PackageItemDetail', 'package_id','id');
    // }
    public function packageDetails()
    {
        return $this->hasMany('App\Models\Package\PackageItemDetail', 'package_id','id')->with( [ 'item' ] )->orderBy('sort_order');
    }

    public function salesDetail()
    {
        return $this->hasMany('App\Models\SalesOrder\SalesOrderItemDetail', 'sales_order_id', 'sales_order_id');
    }


    public function salesorder()
    {
        return $this->hasOne(SalesOrder::class, 'id', 'sales_order_id')
            ->with(['contact', 'billingAddress', 'shippingAddress']);
    }


    public static function packageExist($packageId, $organizationId)
    {
        if (Package::where('organization_id', $organizationId)->where('id', $packageId)->first()) {
            return true;
        }
        return false;
    }

    /**
     * @param $value
     * @return float
     */
    public function getTotalQuantityAttribute($value)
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
