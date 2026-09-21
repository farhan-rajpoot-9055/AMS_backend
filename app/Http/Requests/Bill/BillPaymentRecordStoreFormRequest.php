<?php

namespace App\Http\Requests\Bill;

use App\Rules\CountNewlinesAsOne;
use App\Rules\PurchaseOrder\BillPaymentRecordAmountCheck;
use Illuminate\Foundation\Http\FormRequest;

class BillPaymentRecordStoreFormRequest extends FormRequest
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
            'payment_made' => [
                'bail',
                'required',
                'numeric',
                'gt:0',
                new BillPaymentRecordAmountCheck($this->route('id'))
            ],
            'payment_date' => [
                'required',
                'date'
            ],
            'payment_mode' => [
                'required',
                'string',
                'max:255'
            ],
            'reference' => [
                'nullable',
                'string',
                'max:50'
            ],
            'note' => [
                'nullable',
                'string',
                'max:255',
                new CountNewlinesAsOne()
            ],

        ];
    }
}
