<?php

namespace App\Models\PackagePlan;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

class OrganizationPaymentHistory extends BaseModel
{
    use SoftDeletes;

    protected $table = 'organization_payment_history';
    protected $fillable = [
        'organization_id',
        'agreement_token', // if paypall then we save agreement token here and in stripe case we save stripe session id here
        'paypal_transaction_id',
        'response_status', // paypall or stripe
        'response',
        'payment_status',
        'price',
        'package_plan_id',
        'system_token',
        'stripe_subscription_id',
        'schedule_subscription_id',
        'schedule_subscription_response',
        'reason',
        'organization_package_plan_history_id',
        'user_id',
        'enabled',
        'status',
        'email_status',
        'created_at',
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

    public function user() {
        return $this->belongsTo('App\Models\User', 'user_id', 'id');
    }

    public function package_plan() {
        return $this->belongsTo('App\Models\PackagePlan\PackagePlan', 'package_plan_id', 'id');
    }

    public function organization() {
        return $this->belongsTo('App\Models\Organization\Organization', 'organization_id', 'id');
    }
}
