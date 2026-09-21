<?php

namespace App\Http\Requests\NumberPreference;

use App\Rules\NumberPreference\skuPreferenceCheck;
use Illuminate\Foundation\Http\FormRequest;
use App\Rules\Preference\stockPreferenceCheck;

class SkuPreferenceRequest extends FormRequest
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

            'terms' => 'nullable|string|max:1000',
            'skuFormat'   => 'required|max:3'
        ];
    }
}
