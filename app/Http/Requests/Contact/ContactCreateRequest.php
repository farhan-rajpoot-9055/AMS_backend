<?php

namespace App\Http\Requests\Contact;

use App\Rules\CheckAttachmentFileType;
use App\Rules\CheckFileType;
use App\Rules\CountNewlinesAsOne;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ContactCreateRequest extends FormRequest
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
            'salutation' => 'nullable|string|max:255',
            'first_name' => 'required|string|max:255',
            'last_name' => 'nullable|string|max:255',
            'display_name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('contacts')->where(function ($query) {
                    return $query->where('organization_id', request()->_current_user->current_organization_id)
                        ->whereNull('deleted_at');
                })
            ],
            'company_name' => 'nullable|string|max:255',
            'email' => [
                'bail',
                'nullable',
                /*'email',
                Rule::unique('contacts')->where(function ($query) {
                    return $query->where('organization_id', request()->_current_user->current_organization_id)
                        ->whereNull('deleted_at');
                })*/
            ],
            'work_phone' => 'nullable|string|max:20',
            'mobile' => 'nullable|string|max:255',
            'skype' => 'nullable|string|max:255',
            'facebook' => 'nullable|string|max:255',
            'twitter' => 'nullable|string|max:255',
            'instagram' => 'nullable|string|max:255',
            'license_no' => 'nullable|string|max:60',
            'social_security_no' => 'nullable|string|max:60',
            'note' =>[
                'nullable',
                'string',
//                'max:255',
                new CountNewlinesAsOne()
            ] ,
            'designation' => 'nullable|string|max:255',
            'department' => 'nullable|string|max:255',
            'website' => 'nullable|string|max:255',
            'currency_id' => 'required|integer|not_in:0',
            'contact_type_id' => 'required|integer',

            'bill_attention' => 'nullable|string|max:255',
            'bill_street' => 'nullable|string|max:255',
            'bill_country_id' => 'nullable|integer',
            'bill_city' => 'nullable|string|max:255',
            'bill_state' => 'nullable|string|max:255',
            'bill_zip_code' => 'nullable|string|max:15',
            'bill_fax' => 'nullable|string|max:255',
            'bill_phone' => 'nullable|string|max:20',

            'ship_attention' => 'nullable|string|max:255',
            'ship_street' => 'nullable|string|max:255',
            'ship_country_id' => 'nullable|integer',
            'ship_city' => 'nullable|string|max:255',
            'ship_state' => 'nullable|string|max:255',
            'ship_zip_code' => 'nullable|string|max:15',
            'ship_fax' => 'nullable|string|max:255',
            'ship_phone' => 'nullable|string|max:20',


            'photo' => [
                'nullable',
                'file',
                'max:1024',
                'mimes:png,jpg,jpeg',
                new CheckFileType(),
            ],
            'attachments' => [
                'array',
                'nullable',
                'max:5',
                new CheckAttachmentFileType()
            ],
            'attachments.*' => [
                'file',
                'max:5120',
                //'mimes:png,jpg,jpeg,doc,docx,csv,txt,pdf'
            ],
            'opening_balance' => [
                'bail',
                'nullable',
                'numeric',
                'gt:-1'
            ],
            'account_no' => [
                'bail',
                'nullable',
                'string',
                'max:100'
            ],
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
            'photo.mimes' => 'Please upload an allowed format. i.e .JPG, .JPEG, .PNG and .webP',
            'photo.max' => 'Image should be less than the allowed maximum Size i.e 1 MB',
            'attachments.*.mimes' => 'Please upload an allowed format. i.e .JPG, .JPEG, .PNG, .DOC, CSV, and .PDF ',
            'attachments.*.max' => 'Attachment should be less than the allowed maximum Size i.e 5 MB',
            'attachments.max' => 'Only allowed quantity (i.e 5 attachments) are allowed to be uploaded',
        ];
    }
}
