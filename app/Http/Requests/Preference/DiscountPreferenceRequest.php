<?php

namespace App\Http\Requests\Preference;

use Illuminate\Foundation\Http\FormRequest;
use App\Rules\Preference\discountPreferenceCheck;

class DiscountPreferenceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'status' => [
                'required',
                'array',
                new discountPreferenceCheck()
            ],
            'status.no_discount'   => 'required|boolean',
            'status.at_transaction_level'   => 'required|boolean',
            'status.at_individual_item_level'   => 'required|boolean',
        ];
    }
}
