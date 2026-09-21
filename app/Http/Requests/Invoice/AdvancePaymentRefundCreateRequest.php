<?php

namespace App\Http\Requests\Invoice;

use App\Rules\Invoice\AdvancePaymentRefundAmountCheck;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdvancePaymentRefundCreateRequest extends FormRequest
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
            'advance_payment_id' => [
                'bail',
                'required',
                'integer',
                'min:1',
                Rule::exists('advance_payments', 'id')->where(function ($query) {
                    $query->where('organization_id', request()->get('_current_user')->current_organization_id)
                        ->whereNotIn('status',['consumed'])->whereNull('deleted_at');
                })
            ],
            'refund_date' => 'required|string|date',
            'amount' => [
                'bail',
                'required',
                'numeric',
                'gt:0',
                new AdvancePaymentRefundAmountCheck()
            ],
            'mode' => 'required|string|max:255',
            'note' => 'nullable|string|max:255',
            'reference' => 'nullable|string|max:255',
            'type' => 'required|string|max:10|in:invoice,bill',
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
            'amount.gt' => 'Payment amount has to be positive and greater than 0'
        ];
    }
}
