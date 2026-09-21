<?php

namespace App\Rules\Item;

use App\Models\Warehouse;
use Illuminate\Contracts\Validation\Rule;

class ChecksForGoodsItemType implements Rule
{
    private $itemArray;
    private $errorMessage;

    /**
     * Create a new rule instance.
     *
     * @param array $itemArray
     * @return void
     */
    public function __construct($itemArray)
    {
        $this->itemArray = $itemArray;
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
        if (strtolower($this->itemArray['Item Type']) == 'goods'
            && !empty($this->itemArray['Inventory Type'])
            && strtolower($this->itemArray['Inventory Type']) == 'inventory') {
            if (empty($this->itemArray['Opening Stock'])) {
                $this->errorMessage = 'Opening Stock field is not found';
                return false;
            }

            if (!is_numeric($this->itemArray['Opening Stock'])) {
                $this->errorMessage = 'Opening Stock field is not numeric';
                return false;
            }

            if (empty($this->itemArray['Opening Stock Value'])) {
                $this->errorMessage = 'Opening Stock Value field is not found';
                return false;
            }

            if (!is_numeric($this->itemArray['Opening Stock Value'])) {
                $this->errorMessage = 'Opening Stock Value field is not numeric';
                return false;
            }

            if (!empty($this->itemArray['Reorder Level']) && !is_numeric($this->itemArray['Reorder Level'])) {
                $this->errorMessage = 'Reorder Level field is not numeric';
                return false;
            }
        }

        return true;
    }

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message()
    {
        return $this->errorMessage;
    }
}
