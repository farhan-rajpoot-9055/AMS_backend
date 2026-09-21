<?php

namespace App\Rules;

use App\Models\Account\Account;
use Illuminate\Contracts\Validation\Rule;

class CheckPurchaseAccountType implements Rule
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

    /**
     * Determine if the validation rule passes.
     *
     * @param  string  $attribute
     * @param  mixed  $value
     * @return bool
     */
    public function passes($attribute, $value)
    {
        return Account::where('accounts.id', $value)
            ->where('accounts.organization_id', request()->get('_current_user')->current_organization_id)
            ->exists();
    }

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message()
    {
        return 'Invalid purchase account id.';
    }
}
