<?php

namespace App\Http\Requests\Account;

use App\Rules\Account\AccountSubTypeReservedValidation;
use App\Rules\Account\AccountTypeValidation;
use App\Rules\Account\AccountSubTypeValidation;
use App\Rules\CountNewlinesAsOne;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AddAccountRequest extends FormRequest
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
            'account_category_id' => [
                'required',
                'integer',
                Rule::exists('account_categories', 'id')->where(function ($query) {
                    $query->where('is_active', 1)
                        ->whereNull('deleted_at');
                })
            ],
            'account_type_id' => [
                'bail',
                'required',
                'integer',
                'min:1',
                Rule::exists('account_types', 'id')->where(function ($query) {
                    $query->where('is_active', 1)
                        ->whereNull('deleted_at');
                }),
                new AccountTypeValidation($this->instance()->account_category_id)
            ],
            'account_subtype_id' => [
                'bail',
                'required',
                'integer',
                'min:1',
                Rule::exists('account_sub_types', 'id')->where(function ($query) {
                    $query->where('is_active', 1)
                        ->whereNull('deleted_at');
                }),
                new AccountSubTypeValidation($this->instance()->account_type_id),
                new AccountSubTypeReservedValidation()
            ],
            'title' => [ 'bail', 'required', 'string', 'max:100',
                Rule::unique('accounts', 'title')->where(function ($query) {
                    return $query->where('organization_id', request()->_current_user->current_organization_id)->whereNull('deleted_at');
                })],
            'description' => ['bail', 'nullable', 'string', 'max:1000',new CountNewlinesAsOne()],
            'account_no' => ['bail', 'nullable', 'string', 'max:100'],
            'bank_account_no' => ['bail', 'nullable', 'string', 'max:100'],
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
            'title.unique' => 'Account name already exists.',
            'title.required' => 'Account name is required.',
        ];
    }
}
