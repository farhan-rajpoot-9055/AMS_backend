<?php

namespace App\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class PaymentMode extends BaseModel
{
    use SoftDeletes, HasFactory;

    protected $table = 'payment_modes';

    protected $fillable = [
        'name',
        'is_active',
        'deletable',
        'created_by',
        'organization_id',
        'sortorder',
        'platform_type'
    ];

    /**
     * Find payment mode id for a specific organization
     *
     * @param  integer $paymentModeId
     * @param  integer $organizationId
     * @return mixed
     */
    public static function exists($paymentModeId, $organizationId)
    {
        return self::where('id', $paymentModeId)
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

    public static function defaultPaymentModes()
    {
        return [
            [
                
                'name' => 'Cash',
                'platform_type' => config('app.platform_type'),
                'created_by' => null
            ],
            [
                
                'name' => 'Check',
                'platform_type' => config('app.platform_type'),
                'created_by' => null
            ],
            [
                
                'name' => 'Credit Card',
                'platform_type' => config('app.platform_type'),
                'created_by' => null
            ],
            [
                
                'name' => 'Direct Deposit',
                'platform_type' => config('app.platform_type'),
                'created_by' => null
            ],
            [
                
                'name' => 'Mobile Payments',
                'platform_type' => config('app.platform_type'),
                'created_by' => null
            ],
            [
                
                'name' => 'Cashier\'s Check',
                'platform_type' => config('app.platform_type'),
                'created_by' => null
            ],
            [
                
                'name' => 'Cash on Delivery',
                'platform_type' => config('app.platform_type'),
                'created_by' => null
            ],
            [
                
                'name' => 'Money Order',
                'platform_type' => config('app.platform_type'),
                'created_by' => null
            ]
        ];
    }
}
