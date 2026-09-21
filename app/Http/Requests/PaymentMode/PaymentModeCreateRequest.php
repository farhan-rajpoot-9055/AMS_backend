<?php

namespace App\Http\Requests\PaymentMode;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaymentModeCreateRequest extends FormRequest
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
            'name' => [
                'bail',
                'required',
                'string',
                'max:255',
                Rule::unique('payment_modes')->where(function ($query) {
                    return $query->where('organization_id', request()->_current_user->current_organization_id)->orwhere('organization_id', null)->whereNull('deleted_at');
                })
            ]
        ];
    }
    public function messages()
    {
        return [
            'name.unique' => 'Payment Method of the same name is already added'
        ];
    }
}
