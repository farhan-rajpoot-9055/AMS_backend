<?php

namespace App\Rules\Account;

use App\Models\Account\AccountSubType;
use App\Models\Account\Account;
use Illuminate\Contracts\Validation\Rule;

class AccountSubTypeReservedValidation implements Rule
{
    private $errorMessage;

    public function __construct()
    {

    }

    /**
     * Determine if the validation rule passes.
     *
     * @param string $attribute
     * @param mixed $value
     * @return bool
     */
    public function passes($attribute, $value)
    {
        // Check if the selected sub type is reserved or not
        $accountSubType = AccountSubType::where('id', $value)
            ->first();
        if($accountSubType->reserved == 0){
            return true;
        } else{
            $account = Account::where('account_subtype_id', $accountSubType->id)
                ->where('organization_id', request()->get('_current_user')->current_organization_id)
                ->first();
            if ($account) {
                $this->errorMessage = 'You cannot create an account under this subtype because it can have only one system generated account';
                return false;
            }
            return true;
        }
    }

    /**
     * Get the validation error message.
     *
     * @return string|array
     */
    public function message()
    {
        return $this->errorMessage;
    }
}