<?php

namespace App\Models\Account;

use App\Models\BaseModel;

class OldAccountsMappingPivot extends BaseModel
{

    protected $table = 'old_accounts_mapping_pivot';

    protected $fillable = [ 'admin_account_title', 'admin_account_id', 'old_account_title', 'created_by'];

}
