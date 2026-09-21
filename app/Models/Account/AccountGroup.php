<?php

namespace App\Models\Account;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\BaseModel;

class AccountGroup extends BaseModel
{
    use HasFactory;

    protected $table = "account_groups";

    protected $fillable =
        [
        'name', 'type', 'is_active', 'sortorder', 'created_by', 'organization_id', 'platform_type'
    ];

    public function accounts()
    {
        return $this->hasMany('App\Models\Account\Account', 'account_group_id', 'id')->orderBy('title', 'asc');
    }
    // check account group already exists and also it's type
    public static function exists($name,$type,$organizationId){
      return  self::where(['name'=> $name, 'type'=> $type, 'organization_id'=> $organizationId])->first();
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

    public static function defaultAccountGroup()
    {
        return [
            [
                'type' => 'sales',
                'name' => 'Income'
            ],
            [
                'type' => 'purchase',
                'name' => 'Expense',
            ],
            [
                'type' => 'purchase',
                'name' => 'Cost of Goods Sold',
            ],
            [
                'type' => 'paid_through',
                'name' => 'Bank'
            ],
            [
                'type' => 'paid_through',
                'name' => 'Other Current Liability'
            ],
            [
                'type' => 'paid_through',
                'name' => 'Cash'
            ]
        ];
    }
}
