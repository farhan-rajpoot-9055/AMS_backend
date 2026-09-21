<?php

namespace App\Http\Requests\Tax;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TaxCreateRequest extends FormRequest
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
//        dd('asdd');
        return [
            'name' => [
                'required',
                'string',
                'max:80',
                Rule::unique('taxes')->where(function ($query) {
                    return $query->where('organization_id', request()->_current_user->current_organization_id)->whereNull('deleted_at');
                })],
            'rate' => 'bail|required|numeric|gt:0',
            'is_compound' => [
                'nullable',
                'boolean'
            ],
            'authority' => 'nullable|max:50'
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
            'rate.gt' => 'Rate must be greater than 0'
        ];
    }
}
