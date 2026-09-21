<?php

namespace App\Http\Requests\Preference;

use Illuminate\Foundation\Http\FormRequest;
use App\Rules\Preference\purchaseOrderPreferenceCheck;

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
            'status.bill'   => 'required|boolean',
            'status.receive'   => 'required|boolean',
        ];
    }
}
