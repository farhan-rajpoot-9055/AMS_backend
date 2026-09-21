<?php

namespace App\Http\Requests\Report;

use App\Rules\CountNewlinesAsOne;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AgingSummaryDetailsRequest extends FormRequest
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
            // 'customer_id' => 'required',
            // 'date_range' => 'required',
            // 'aging_by' => 'required',
            // 'interval_type' => 'required', 
            // 'number_of_columns' => 'required', 
            // 'interval_range' => 'required', 
            // 'show_by' => 'required',
            // 'interval' => 'required',            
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
            // 'customer_id.required' => 'Customer id is rquired',
            // 'date_range.required' => 'Date Range is rquired',
            // 'aging_by.required' => 'Aging by is rquired',
            // 'interval_type.required' => 'Interval type is required',
            // 'number_of_columns.required' => 'Please enter number of columns',
            // 'interval_range.required' => 'Please enter interval range',
            // 'show_by.required' => 'show by is required',
            // 'interval.required' => 'interval is required',
        ];
    }
}
