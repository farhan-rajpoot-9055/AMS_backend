<?php

namespace App\Rules\Role;

use App\Models\Role;
use Illuminate\Contracts\Validation\Rule;

class RoleAddSalesPersonValidation implements Rule
{
    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public function __construct()
    {
        //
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
        /*return !Role::where('type', 'sales')
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->exists();*/
        $this->slug_value = $value;
        // 22-Nov-2023 , Due to new requirement, now multiple roles have type of sales but currently all sales type role has different slug

        return !Role::where($attribute, $value)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->whereJsonContains('platform_type', config('app.platformtype_name'))
            ->exists();
    }

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message()
    {
        return 'Your organization already has a '.$this->slug_value.'.';
        //return 'Your organization already has a sales person.';
    }
}
