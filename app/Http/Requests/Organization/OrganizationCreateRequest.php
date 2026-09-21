<?php

namespace App\Http\Requests\Organization;

use App\Rules\CheckFileType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Validator;

class OrganizationCreateRequest extends FormRequest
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
        $rules = [
            'name' => 'required|string|max:100',
            'license_no' => 'max:60',
            'organization_type_id' => 'required',
            'company_street' => 'max:255',
            'company_province' => 'max:255',
            'company_postal_code' => 'max:15',
            'company_city' => 'max:255',
            'country_id' => [
                'bail',
                'nullable',
                'integer',
                'min:1',
                Rule::exists('countries', 'id')
            ],
            'company_website' => 'max:255',
            'primary_contact_name' => 'max:255',
            // 'primary_contact_email' => 'email|max:255',
//            'inventory_start_date' => 'required|date_format:m/d/Y',
            'fiscal_year_id' => 'required',
            'time_zone' => 'required',
            'base_currency_id' => 'required',
            'phone' => 'required',
        ];
        if ($this->isPhotoChange == 'true') {
            $rules['logo'] = [
                'file',
                'max:1024',
                'mimes:png,jpg,jpeg',
                new CheckFileType(),
            ];
        }
        return $rules;
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array
     */
    public function messages()
    {
        return [
            'logo.mimes' => 'Please upload an allowed format. i.e .JPG, .JPEG, .PNG and .webP',
            'logo.max' => 'Image should be less than the allowed maximum Size i.e 1 MB',
        ];
    }
}
