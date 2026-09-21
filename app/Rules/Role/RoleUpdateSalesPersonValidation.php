<?php

namespace App\Rules\Role;

use App\Models\Role;
use Illuminate\Contracts\Validation\Rule;

class RoleUpdateSalesPersonValidation implements Rule
{
    protected $roleId;

    /**
     * Create a new rule instance.
     *
     * @param int $roleId
     * @return void
     */
    public function __construct($roleId)
    {
        $this->roleId = $roleId;
    }
    protected $slug_value;
    /**
     * Determine if the validation rule passes.
     *
     * @param  string $attribute
     * @param  mixed $value
     * @return bool
     */
    public function passes($attribute, $value)
    {
        /* if (Role::isRoleOfTypeSales($this->roleId)) {
            return true;
        }

        return !Role::where('type', 'sales')
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->exists();*/

        // 22-Nov-2023 , Due to new requirement, now multiple roles have type of sales but currently all sales type role has different slug
        $this->slug_value = $value;
        if (Role::checkRoleSlug($this->roleId,$value)) {
            return true;
        }

        return !Role::where($attribute, $value)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->where('platform_type', config('app.platform_type'))
            ->exists();
    }

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message()
    {
        return 'Your organization already has a '.ucfirst($this->slug_value).'.';
        //return 'Your organization already has a sales person.';
    }
}
