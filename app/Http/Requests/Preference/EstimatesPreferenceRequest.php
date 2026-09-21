<?php

namespace App\Http\Requests\Preference;

use Illuminate\Foundation\Http\FormRequest;
use App\Rules\Preference\estimatePreferenceCheck;

class EstimatesPreferenceRequest extends FormRequest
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
                //new estimatePreferenceCheck()
            ],
            'terms' => 'nullable|string|max:1000',
            //shoud be booloean and discussed with frontend team
            'status.estimate_to_invoice_status'   => 'nullable|string',
//            'status.estimate_to_saleorders_status'   => 'required|string',
            'status.estimate_expiry_age_value'   => 'required|numeric|gt:0',
            'status.estimate_expiry_age_type'   => 'required|string',
            'status.maximum_estimate_age_value'   => 'required|numeric|gt:0',
            'status.maximum_estimate_age_type'   => 'required|string',
        ];
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array
     */
    public function messages()
    {
        return [
            'status.estimate_expiry_age_value.required' => 'Minimum expiration time is required',
            'status.estimate_expiry_age_value.gt' => 'Minimum expiration time must be greater than 0',
            'status.estimate_expiry_age_value.numeric' => 'Minimum expiration time not a valid number',
            'status.maximum_estimate_age_value.required' => 'Estimate expired duration is required',
            'status.maximum_estimate_age_value.gt' => 'Estimate expired duration must be greater than 0',
            'status.maximum_estimate_age_value.numeric' => 'Estimate expired duration not a valid number',
        ];
    }
}
