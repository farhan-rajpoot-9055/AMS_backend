<?php

namespace App\Http\Requests\SalesReturn;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SalesReturnCreateRequest extends FormRequest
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
            'contact_person' => [
                'bail',
                'required',
                'integer',
                'min:1',
                Rule::exists('contacts', 'id')->where(function ($query) {
                    $query->where('organization_id', request()->get('_current_user')->current_organization_id)->where('contact_type_id', 2);
                })
            ],
            'return_date' => 'required|string|date',
            'return_note' => 'required|string',
            'shipment_id' => ['required', 'integer', 'min:1'],
            'sales_return_no' => [
                'required',
                'string',
                'max:255',
                // remove this rule, reason mentioned in https://seebizz.atlassian.net/browse/SIQ-5223
                /*Rule::unique('sales_returns')->where(function ($query) {
                    return $query->where('organization_id', request()->_current_user->current_organization_id);
                })*/
            ],
            'items' => 'required|array',
            'items.*.id' => [
                'required',
                'integer',
                // Rule::exists('stocks', 'item_id')->where(function ($query) {
                //     return $query->where('organization_id', request()->_current_user->current_organization_id)
                //                  ->where('warehouse_id', request()->warehouse_id)
                //     ;
                // })
            ],
            'items.*.quantity'                     => 'bail|required|numeric|gt:0',
            'items.*.sales_order_item_detail_id'   => 'bail|required|numeric|gt:0',
            'items.*.warehouse_id' => [
                'bail',
                'required',
                'integer',
                Rule::exists('warehouses', 'id')->where(function ($query) {
                  $query->where('organization_id', request()->get('_current_user')->current_organization_id);
                })
            ],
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
