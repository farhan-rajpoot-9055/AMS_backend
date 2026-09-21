<?php

namespace App\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

class DeploymentTime extends BaseModel
{
    use SoftDeletes;

    protected $table = 'deployment_times';

    protected $fillable = [
        'is_active', 'platform_type', 'created_at', 'updated_at'
    ];

    /**
     * @param $value
     * @return float
     */
    /*public function getRateAttribute($value)
    {
        return formatNumber($value, 'tax_rate');
    }*/
}
