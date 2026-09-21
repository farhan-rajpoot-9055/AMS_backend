<?php

namespace App\Http\Requests\CreditRefund;

use App\Rules\CreditRefund\CreditRefundAmountCheck;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreditRefundCreateRequest extends FormRequest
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
            'credit_note_id' => [
                'bail',
                'required',
                'integer',
                'min:1',
                Rule::exists('credit_notes', 'id')->where(function ($query) {
                    $query->where('organization_id', request()->get('_current_user')->current_organization_id)
                        ->whereNotIn('status',['draft', 'consumed'])->whereNull('deleted_at');
                })
            ],
            'refund_date' => 'required|string|date',
            'refund_credits' => [
                'bail',
                'required',
                'numeric',
                'gt:0',
                new CreditRefundAmountCheck()
            ],
            'refund_mode' => 'required|string|max:255',
            'note' => 'nullable|string|max:255',
            'reference' => 'nullable|string|max:50',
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
            'refund_credits.gt' => 'Payment amount has to be positive and greater than 0'
        ];
    }
}
