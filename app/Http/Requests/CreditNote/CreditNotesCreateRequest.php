<?php

namespace App\Http\Requests\CreditNote;

use App\Rules\CountNewlinesAsOne;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreditNotesCreateRequest extends FormRequest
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
            'reference'    => 'string|max:50|nullable',
            'sale_order_id' => [
                'bail',
                'nullable',
                'integer',
                'min:1',
                Rule::exists('sales_orders', 'id')->where(function ($query) {
                    $query->where('organization_id', request()->get('_current_user')->current_organization_id)->where('deleted_at', null);
                })
            ],
            'credit_note_date' => 'required|string|date',
            //'sale_return_id' => ['integer', 'min:1'],
            'credit_note_no' => [
                'required',
                'string',
                'max:255',
                // remove this rule, reason mentioned in https://seebizz.atlassian.net/browse/SIQ-5223
                /*Rule::unique('credit_notes')->where(function ($query) {
                    return $query->where('organization_id', request()->_current_user->current_organization_id);
                })*/
            ],
            'customer_note' =>[
                'nullable',
                'string',
                'max:1000',
                new CountNewlinesAsOne()
            ] ,
            'terms_and_condition' => [
                'string',
                'nullable',
                'max:1000',
                new CountNewlinesAsOne(),
            ],
            'items.*.extra_description' => [
                'nullable',
                'string',
                'max:255',
                new CountNewlinesAsOne()
            ],
            /*'items' => 'required|array',
            'items.*.item_id' => [
                'required',
                'integer'
            ],
            'items.*.sale_return_id' => ['nullable', 'integer', 'min:1'],
            'items.*.return_receive_id' => ['nullable', 'integer', 'min:1'],
            'items.*.credits' => 'bail|required|numeric',
            'items.*.adjustment' => 'bail|required|numeric',*/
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
            'items.*.quantity.gt' => 'quantity has to be positive and greater than 0',
            'items.*.rate.gt' => 'Rate has to be positive and greater than 0',
            'items.*.id.exists' => 'item not exist in given warehouse',
            'expected_shipment_date.after_or_equal' => 'Expected shipment date can not be set before order date.',
        ];
    }
}
