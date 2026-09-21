<?php

namespace App\Models\Account;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TypeForAccountMapping extends Model
{
    use SoftDeletes;

    protected $table = 'types_for_mapping_accounts';

    protected $fillable = [ 'name', 'slug', 'type','drop_building_category_id', 'drop_building_type_id',
        'drop_building_subtype_id', 'is_active', 'created_by','for_organization' ];

    protected $hidden = [
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    public function user()
    {
        return $this->hasOne('App\Model\User', 'id', 'created_by');
    }
}
