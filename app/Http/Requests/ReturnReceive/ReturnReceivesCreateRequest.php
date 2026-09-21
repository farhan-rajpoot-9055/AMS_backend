<?php

namespace App\Http\Requests\ReturnReceive;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReturnReceivesCreateRequest extends FormRequest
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
            'sale_order_id' => [
                'bail',
                'required',
                'integer',
                'min:1',
                Rule::exists('sales_orders', 'id')->where(function ($query) {
                    $query->where('organization_id', request()->get('_current_user')->current_organization_id)->where('deleted_at', null);
                })
            ],
            'return_receive_date' => 'required|string|date',
            'sales_return_id' => ['required', 'integer', 'min:1'],
            'return_receives_no' => [
                'required',
                'string',
                'max:255',
                // remove this rule, reason mentioned in https://seebizz.atlassian.net/browse/SIQ-5223
                /*Rule::unique('return_receives')->where(function ($query) {
                    return $query->where('organization_id', request()->_current_user->current_organization_id);
                })*/
            ],
            'items' => 'required|array',
            'items.*.item_id' => [
                'required',
                'integer'
            ],
            'items.*.quantity'=> 'bail|required|numeric',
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
