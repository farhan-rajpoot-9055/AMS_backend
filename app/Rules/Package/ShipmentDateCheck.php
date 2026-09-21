<?php

namespace App\Rules\Package;

use App\Models\Package\Package;
use Illuminate\Contracts\Validation\Rule;

class ShipmentDateCheck implements Rule
{
    /**
     * @var
     */
    private $packageId;

    /**
     * ShipmentDateCheck constructor.
     * @param $packageId
     */
    public function __construct($packageId)
    {
        $this->packageId = $packageId;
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
        $package = Package::find($this->packageId);
        if ($value < $package->package_date) {
            return false;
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
        return 'Shipment date should be after or equal package date.';
    }
}
