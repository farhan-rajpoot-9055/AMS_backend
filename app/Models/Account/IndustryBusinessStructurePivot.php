<?php

namespace App\Models\Account;

use App\Models\BaseModel;

class IndustryBusinessStructurePivot extends BaseModel
{

    protected $table = 'accounts_industry_business_pivot';

    protected $fillable = [ 'organization_type_id', 'business_type_id', 'account_id', 'is_active'];

    public $timestamps = false;
}
