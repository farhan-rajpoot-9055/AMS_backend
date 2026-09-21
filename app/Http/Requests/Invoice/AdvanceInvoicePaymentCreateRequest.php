<?php

namespace App\Http\Requests\Invoice;

use App\Rules\CountNewlinesAsOne;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdvanceInvoicePaymentCreateRequest extends FormRequest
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
            'customer_id' => [
                'bail',
                'required',
                'integer',
                'min:1',
                Rule::exists('contacts', 'id')->where(function ($query) {
                    $query->where('organization_id', request()->get('_current_user')->current_organization_id)->where('contact_type_id', 2);
                })
            ],
//            for books only
//            'payment_date' => 'required|string|date',
            'payment_no' => [
                'required',
                'max:255',
                // remove this rule, reason mentioned in https://seebizz.atlassian.net/browse/SIQ-5223
                /*Rule::unique('advance_payments')->where(function ($query) {
                    return $query->where('type','invoice')->where('organization_id', request()->_current_user->current_organization_id);
                })*/
            ],
            'payment_mode' => 'required|string|max:255',
            'reference'    => 'string|max:50|nullable',
            'note' =>[
                'nullable',
                'string',
                'max:255',
                new CountNewlinesAsOne()
            ] ,
            'payment'      => 'numeric|gt:0',
            'invoices'     => 'sometimes|array',
            'invoices.*.invoice_id' => 'required|integer',
            'invoices.*.payment' => 'required|numeric|gt:0',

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
            'payment.gt' => 'Amount Received has to be positive and greater than 0',
            'invoices.*.payment.gt' => 'Invoice Payment has to be positive and greater than 0',
        ];
    }
}
