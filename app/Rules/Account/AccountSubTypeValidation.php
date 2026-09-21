<?php

namespace App\Rules\Account;

use App\Models\Account\AccountSubType;
use Illuminate\Contracts\Validation\Rule;

class AccountSubTypeValidation implements Rule
{
    private $typeId;

    public function __construct($typeId)
    {
        $this->typeId = $typeId;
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
        return AccountSubType::where('id', $value)
            ->where('account_type_id', $this->typeId)
            ->exists();
    }

    /**
     * Get the validation error message.
     *
     * @return string|array
     */
    public function message()
    {
        return 'The selected subType is not related to the selected Type.';
    }
}