<?php

namespace App\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\SalesOrder\SalesOrderItemDetail;
use App\Models\PurchaseOrder\PurchaseOrderItemDetail;
//use App\Models\Bill\BillItemDetail;
//use App\Models\Invoice\InvoiceItemDetail;

use Illuminate\Database\Eloquent\Factories\HasFactory;

class Tax extends BaseModel
{
    use SoftDeletes, HasFactory;
    protected $table = 'taxes';

    protected $fillable = [
        'name', 'rate', 'type', 'authority', 'created_by', 'organization_id', 'sortorder', 'platform_type','is_compound'
    ];

    /**
     * @param $value
     * @return float
     */
    public function getRateAttribute($value)
    {
        return formatNumber($value, 'tax_rate');
    }

    /**
     * Find tax id for a specific organization
     *
     * @param  integer $taxId
     * @param  integer $organizationId
     * @return mixed
     */
    public static function exists($taxId, $organizationId)
    {
        return self::where('id', $taxId)
            ->where('organization_id', $organizationId)
            ->exists();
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
     * Check that tax is already used in any transaction of a specific organization
     *
     * @param  integer $taxId
     * @param  integer $organizationId
     * @return bool
     */
    public static function hasTransactions($taxId, $organizationId)
    {
        if (SalesOrderItemDetail::where('organization_id', $organizationId)
                ->where('tax_id', $taxId)->first()
            || PurchaseOrderItemDetail::where('organization_id', $organizationId)
                ->where('tax_id', $taxId)->first()
//            || BillItemDetail::where('organization_id', $organizationId)
//                ->where('tax_id', $taxId)->first()
//            || InvoiceItemDetail::where('organization_id', $organizationId)
//                ->where('tax_id', $taxId)->first()
        ) {
            return true;
        }

        return false;
    }

    public static function defaultTaxes()
    {
        return [
            [

                'name' => '10 percent',
                'rate' => 10,
                'authority' => 'Government',
                'created_by' => 1
            ],
            [

                'name' => '20 percent',
                'rate' => 20,
                'authority' => 'Government',
                'created_by' => 1
            ],
            [

                'name' => '15 percent',
                'rate' => 15,
                'authority' => 'Government',
                'created_by' => 1
            ],
            [

                'name' => '5 percent',
                'rate' => 5,
                'authority' => 'Government',
                'created_by' => 1
            ]
        ];
    }

      /**
     * Make relation with taxDetails Model.
     */
    public function taxGroupDetails()
    {
        return $this->hasMany(TaxGroupDetails::class);
    }

}
