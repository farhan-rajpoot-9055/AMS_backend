<?php

namespace App\Rules\Account;

use App\Models\Account\AccountType;
use Illuminate\Contracts\Validation\Rule;

class AccountTypeValidation implements Rule
{

    private $category_id;

    public function __construct($category_id)
    {
        $this->category_id = $category_id;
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
        // Check if the selected type is related to the selected category
        return AccountType::where('id', $value)
            ->where('account_category_id', $this->category_id)
            ->exists();
    }


    /**
     * Get the validation error message.
     *
     * @return string|array
     */
    public function message()
    {
        return 'The selected type is not related to the selected category.';
    }
}