<?php

namespace App\Http\Requests\NumberPreference;

use Illuminate\Foundation\Http\FormRequest;
use App\Rules\NumberPreference\salesReturnPreferenceCheck;

class SalesReturnPreferenceRequest extends FormRequest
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
              new salesReturnPreferenceCheck()
            ],
            'terms' => 'nullable|string|max:1000',
            'status.srFormat'   => 'required|max:3'
        ];
    }
}
