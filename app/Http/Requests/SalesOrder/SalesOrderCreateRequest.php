<?php

namespace App\Http\Requests\SalesOrder;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SalesOrderCreateRequest extends FormRequest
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
            'billing_address_id' => [
                'nullable',
                'bail',
                'integer',
                'min:1',
                Rule::exists('contact_addresses', 'id')->where(function ($query) {
                    $query->where('organization_id', request()->get('_current_user')->current_organization_id);
                })
            ],
            'shipping_address_id' => [
                'nullable',
                'bail',
                'integer',
                'min:1',
                Rule::exists('contact_addresses', 'id')->where(function ($query) {
                    $query->where('organization_id', request()->get('_current_user')->current_organization_id);
                })
            ],
            'delivery_method_id'                => 'integer|nullable',
            'sales_person_id' => [
                'bail',
                'nullable',
                Rule::exists('organization_user', 'user_id')->where(function ($query) {
                    $query->where('organization_id', request()->get('_current_user')->current_organization_id);
                })
            ],
            'warehouse_id' => [
                'bail',
                'required',
                'integer',
                Rule::exists('warehouses', 'id')->where(function ($query) {
                    $query->where('organization_id', request()->get('_current_user')->current_organization_id);
                })
            ],

            'order_date'                 => 'required|string|date',
            'expected_shipment_date' => [
                'bail',
                'nullable',
                'date',
                'after_or_equal:order_date',
            ],

            'sales_order_no' => [
                'required',
                'string',
                'max:255',
                // remove this rule, reason mentioned in https://seebizz.atlassian.net/browse/SIQ-5223
                /*Rule::unique('sales_orders')->where(function ($query) {
                    return $query->where('organization_id', request()->_current_user->current_organization_id);
                })*/
            ],
            'reference'              => 'string|max:255|nullable',
            'customer_note'              => 'string|max:1000|nullable',
            'terms_and_condition'              => 'string|max:1000|nullable',
            'discount_level'              => 'string|in:transaction,item,no_discount|nullable',
            'discount_type'              => 'string|in:amount,percent|nullable',

            'discount_transaction_level'                     => 'required|numeric|min:0',
            'adjustment'                     => 'numeric',
            'shipping_charge'                     => 'numeric|min:0',

            'items'                     => 'required|array',
            'items.*.id' => [
                'required',
                'integer',
                // Rule::exists('stocks', 'item_id')->where(function ($query) {
                //     return $query->where('organization_id', request()->_current_user->current_organization_id)
                //                  ->where('warehouse_id', request()->warehouse_id)
                //     ;
                // })
            ],
            'items.*.tax_id'                     => 'integer|nullable',
            // 'items.*.name'                     => 'required|string|max:255|nullable',
            // 'items.*.unit'                     => 'required|string|max:255',
            'items.*.quantity'                     => 'bail|required|numeric|gt:0',
            'items.*.rate'                     => 'bail|required|numeric|gt:-1',
            'items.*.discount_item_level'                     => 'required|numeric|min:0',
            'items.*.discount_type'                     => 'string|in:amount,percent|nullable',
            'items.*.extra_description'                     => 'string|max:255|nullable',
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
            'items.*.rate.gt' => 'Rate has to be positive and greater than -1',
            'items.*.id.exists' => 'item not exist in given warehouse',
            'expected_shipment_date.after_or_equal' => 'Expected shipment date can not be set before order date.',
        ];
    }
}
