<?php

namespace App\Models;

use App\Models\BaseModel;
use App\Models\Organization\OrganizationUser;
use Illuminate\Database\Eloquent\SoftDeletes;

class ImsOrganizationModulesInBooks extends BaseModel
{
    use SoftDeletes;

    protected $table = "ims_organization_modules_in_books";

    protected $fillable = [
        'organization_id',
        'permissions',
        'status',
        'created_by',
    ];

    /**
     * Checks if a role exists in the current organization
     * @param integer $id
     */
    public static function doesModulesExist($status)
    {
        return ImsOrganizationModulesInBooks::where('status', $status)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->exists();
    }

    public function organizations()
    {
        return $this->hasOne('App\Models\Organization\Organization', 'id', 'organization_id');
    }
}
