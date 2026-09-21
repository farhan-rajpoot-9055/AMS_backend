<?php

namespace App\Http\Requests\Bill;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ConvertToBillFormRequest extends FormRequest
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
            'bill_no' => [
                'required',
                'string',
                'max:255',
                // remove this rule, reason mentioned in https://seebizz.atlassian.net/browse/SIQ-5223
                /*Rule::unique('bills', 'bill_no')->where(function ($query) {
                    $query->where('organization_id', request()->get('_current_user')->current_organization_id);
                    $query->whereNull('deleted_at');
                })*/
            ],
            'order_no' => [
                'string',
                'max:255'
            ],
            'bill_date' => [
                'bail',
                'required',
                'date'
            ],
            'due_date' => [
                'bail',
                'required',
                'date',
                'after_or_equal:bill_date',
            ],
            'adjustment' => [
                'nullable',
                'numeric'
            ],
            'discount_type' => [
                'nullable',
                'in:percent,amount'
            ],
            'discount_transaction_level' => [
                'nullable',
                'numeric'
            ]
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
            'due_date.after_or_equal' => 'Due date can not be set before bill date.',
        ];
    }
}
