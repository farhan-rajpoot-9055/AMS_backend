<?php

namespace App\Http\Requests\NumberPreference;

use Illuminate\Foundation\Http\FormRequest;
use App\Rules\NumberPreference\purchaseOrderPreferenceCheck;

class PurchaseOrderPreferenceRequest extends FormRequest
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
                new purchaseOrderPreferenceCheck()
            ],
            'terms' => 'nullable|string|max:1000',
            'status.poFormat'   => 'required|max:3'
        ];
    }
}
