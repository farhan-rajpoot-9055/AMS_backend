<?php

namespace App\Http\Requests\Preference;

use Illuminate\Foundation\Http\FormRequest;
use App\Rules\Preference\salesOrderPreferenceCheck;

class InternetConnectivityPreferenceRequest extends FormRequest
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
            'preference' => [
                'required',
                'array',
            ],
            'terms'                       => 'nullable|string|max:1000',
            'preference.show_status'      => 'required|boolean',
            'preference.no_of_intervals'  => 'required',
            'preference.waiting_time'     => 'required',
        ];
    }
}
