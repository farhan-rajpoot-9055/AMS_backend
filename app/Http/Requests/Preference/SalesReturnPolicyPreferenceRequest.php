<?php

namespace App\Http\Requests\Preference;

use Illuminate\Foundation\Http\FormRequest;
use App\Rules\Preference\SalesReturnPolicyPreferenceCheck;

class SalesReturnPolicyPreferenceRequest extends FormRequest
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
                new SalesReturnPolicyPreferenceCheck()
            ],
            'status.status'              => 'boolean',
            'status.adjustment'          => 'required|numeric|gt:-1',
            'status.adjustement_criteria'=> 'required|string',
        ];
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array
     */
    public function messages()
    {
        $request = $this->request->all();
        return [
            'status.adjustment.gt' => 'CN Deduction Value has to be positive and greater than -1',
            'status.adjustment.required' => ($request['status']['adjustement_criteria'] == 'percent') ? 'Percent value is required' : 'Amount value is required',
            //'status.adjustment.integer' => 'adjustment has to be integer',
        ];
    }
}
