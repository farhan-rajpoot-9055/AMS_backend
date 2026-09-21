<?php

namespace App\Rules\Item;

use Illuminate\Contracts\Validation\Rule;

class ItemImageUpdateValidate implements Rule
{
    private $data;

    /**
     * ItemImageUpdateValidate constructor.
     * @param $images
     */
    public function __construct($images)
    {
        $this->data = $images == null ? [] : $images;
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
        $total = count($value) + count($this->data);
        return $total > 5 ? false : true;
    }

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message()
    {
        return 'You can not upload more than 5 images for an item.';
    }
}
