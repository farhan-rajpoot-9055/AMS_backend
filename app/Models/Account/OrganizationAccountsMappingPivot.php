<?php

namespace App\Models\Account;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class OrganizationAccountsMappingPivot extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'organization_accounts_mapping_pivot';

    protected $fillable = [ 'category_id', 'type_id', 'subtype_id', 'admin_account_id', 'account_id',
        'mapping_account_id','organization_id', 'created_by' ];

    protected $hidden = [ 'created_at', 'updated_at', 'deleted_at' ];
}
