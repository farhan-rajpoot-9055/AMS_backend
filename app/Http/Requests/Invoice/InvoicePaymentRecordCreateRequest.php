<?php

namespace App\Http\Requests\Invoice;

use App\Rules\CountNewlinesAsOne;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Rules\InvoicePaymentRecord\InvoicePaymentRecordAmountCheck;

class InvoicePaymentRecordCreateRequest extends FormRequest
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
            'invoice_id' => [
                'bail',
                'required',
                'integer',
                'min:1',
                Rule::exists('invoices', 'id')->where(function ($query) {
                    $query->where('organization_id', request()->get('_current_user')->current_organization_id)
                        ->whereNotIn('status',['void', 'paid'])->whereNull('deleted_at');
                })
            ],
            'payment_date' => 'required|string|date',
            'payment_made' => [
                'bail',
                'required',
                'numeric',
                'gt:0',
                new InvoicePaymentRecordAmountCheck()
            ],
            'payment_mode' => 'required|string|max:255',
            'note' =>[
                'nullable',
                'string',
                'max:255',
                new CountNewlinesAsOne()
            ] ,
            'reference' => 'nullable|string|max:255',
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
            'payment_made.gt' => 'Payment amount has to be  greater than 0'
        ];
    }
}
