<?php

namespace App\Http\Requests\Expense;

use Illuminate\Foundation\Http\FormRequest;

class AddExpenseFormRequest extends FormRequest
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
            'date' => [
                'required',
                'date',
            ],
            'vendor_id' => [
                'nullable',
                'integer',
                'min:1'
            ],
            'total_amount' => [
                'bail',
                'required',
                'numeric',
                'gt:-1'
            ],
            'ref_number' => [
                'nullable',
                'max:255'
            ],
            'claim_reimbursement' => [
                'boolean',
            ],
            'tax_inclusive' => [
                'boolean',
            ],
            'currency_id' => [
                'bail',
                'nullable',
                'integer',
                'min:1'
            ],
            'customer_id' => [
                'nullable',
                'integer',
                'min:1'
            ],
            'report_id' => [
                'bail',
                'nullable',
                'integer',
                'min:1'
            ],
            'payment_mode_id' => [
                'bail',
                'nullable',
                'integer',
                'min:1'
            ],
            'itemize' => [
                'boolean'
            ],
            'expense_details.*.category_id' => [
                'bail',
                'nullable',
                'integer',
                'min:1'
            ],
            'expense_details.*.tag_id' => [
                'bail',
                'nullable',
                'integer',
                'min:1'
            ],
            'expense_details.*.description' => [
                'bail',
                'nullable',
                'string',
                'max:1000'
            ],
            'expense_details.*.amount' => [
                'bail',
                'required',
                'numeric',
                'gt:-1'
            ],
            'expense_details.*.tax_id' => [
                'bail',
                'nullable',
                'integer',
                'min:1'
            ],
            'expense_details.*.tax_value' => [
                'bail',
                'nullable',
                'string',
                'max:255'
            ],
            'expense_details.*.tax_type' => [
                'bail',
                'nullable',
                'string',
                'max:255'
            ],
            'expense_details.*.tax_amount' => [
                'bail',
                'nullable',
                'integer',
                'gt:-1'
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
            'date.required' => 'The date field is required. Please enter date in the format 2019-11-08.',
            'total_amount.required' => 'The total_amount field is required and greater then -1.',
            'claim_reimbursement.required' => 'The claim_reimbursement field is required and must be at least true or false.',
            'tax_inclusive.required' => 'The tax_inclusive field is required and must be at least true or false.',
            'currency_id.required' => 'The currency_id field is required and must be at least 1.',
            'itemize.required' => 'The itemize field is required and must be at least true or false.',
//            'expense_details.*.category_id.required'=> 'The category_id field is required and must be at least 1.',
            'expense_details.*.tag_id.min' => 'The tag_id field is required and must be at least 1.',
            'expense_details.*.amount.required' => 'The total_amount field is required and greater then -1.',
            'expense_details.*.tax_id.integer' => 'The tax_id field is required and must be at least 1.',
        ];
    }
}
