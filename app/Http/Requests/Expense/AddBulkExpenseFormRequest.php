<?php

namespace App\Http\Requests\Expense;

use Illuminate\Foundation\Http\FormRequest;

class AddBulkExpenseFormRequest extends FormRequest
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
            'expenses.*.date' => [
                'required',
                'date',
            ],
            'expenses.*.vendor_id' => [
                'nullable',
                'integer',
                'min:1'
            ],
            'expenses.*.total_amount' => [
                'bail',
                'required',
                'numeric',
                'gt:-1'
            ],
            'expenses.*.ref_number' => [
                'nullable',
                'max:255'
            ],
            'expenses.*.claim_reimbursement' => [
                'boolean',
            ],
            'expenses.*.tax_inclusive' => [
                'boolean',
            ],
            'expenses.*.currency_id' => [
                'bail',
                'required',
                'integer',
                'min:1'
            ],
            'expenses.*.customer_id' => [
                'nullable',
                'integer',
                'min:1'
            ],
            'expenses.*.report_id' => [
                'bail',
                'nullable',
                'integer',
                'min:1'
            ],
            'expenses.*.payment_mode_id' => [
                'bail',
                'nullable',
                'integer',
                'min:1'
            ],
            'expenses.*.itemize' => [
                'required',
                'boolean'
            ],
            'expense_details.*.category_id' => [
                'bail',
                'required',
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
                'string',
                'max:255'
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
            'expenses.*.date.required' => 'The date field is required. Please enter date in the format 2019-11-08.',
            'expenses.*.total_amount.required' => 'The total_amount field is required and greater then -1.',
            'expenses.*.currency_id.required' => 'The currency_id field is required and must be at least 1.',
            'expenses.*.itemize.required' => 'The itemize field is required and must be at least true or false.',
            'expense_details.*.category_id.required'=> 'The category_id field is required and must be at least 1.',
            'expense_details.*.tag_id.min' => 'The tag_id field is required and must be at least 1.',
            'expense_details.*.amount.required' => 'The total_amount field is required and greater then -1.',
            'expense_details.*.tax_id.integer' => 'The tax_id field is must be an integer.',
        ];
    }
}
