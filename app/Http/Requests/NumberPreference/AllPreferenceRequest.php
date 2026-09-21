<?php

namespace App\Http\Requests\NumberPreference;

use Illuminate\Foundation\Http\FormRequest;

class AllPreferenceRequest extends FormRequest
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
            'blFormat'  => 'required|max:3|alpha_num',
            'crFormat'  => 'required|max:3|alpha_num',
            'invFormat' => 'required|max:3|alpha_num',
//            'pkFormat'  => 'required|max:3|alpha_num',
            'poFormat'  => 'required|max:3|alpha_num',
//            'rcvFormat' => 'required|max:3|alpha_num',
//            'rrFormat'  => 'required|max:3|alpha_num',
            'soFormat'  => 'required|max:3|alpha_num',
//            'srFormat'  => 'required|max:3|alpha_num',
//            'shFormat'  => 'required|max:3|alpha_num',
            'estFormat' => 'required|max:3|alpha_num',
            'skuFormat' => 'required|max:3|alpha_num',
            //'advBilFormat'  => 'required|max:3|alpha_num',
            //'advInvFormat'  => 'required|max:3|alpha_num',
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
            'blFormat.required' => 'Bill Prefix can not be empty.',
            'crFormat.required' => 'Credit Note Prefix can not be empty.',
            'invFormat.required' => 'Invoice Prefix can not be empty.',
            'pkFormat.required' => 'Package Prefix can not be empty.',
            'poFormat.required' => 'Purchase Order Prefix can not be empty.',
            'rcvFormat.required' => 'Receive Prefix can not be empty.',
            'rrFormat.required' => 'Return Receive Prefix can not be empty.',
            'soFormat.required' => 'Sales Order Prefix can not be empty.',
            'srFormat.required' => 'Sales Return Prefix can not be empty.',
            'shFormat.required' => 'Shipment Prefix can not be empty.',
            'advBilFormat.required' => 'Advance Bill Prefix can not be empty.',
            'advInvFormat.required' => 'Advance Invoice Prefix can not be empty.',
            'estFormat.required' => 'Estimate Prefix can not be empty.',
        ];
    }
}
