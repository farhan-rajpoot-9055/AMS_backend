<?php

namespace App\Http\Requests\Estimates;

use App\Rules\CountNewlinesAsOne;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EstimatesCreateRequest extends FormRequest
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

    public function prepareForValidation()
    {
        $items = $this->input('items', []);
        foreach ($items as &$item) {
            if ($item['rate'] == null || $item['rate'] == '') {
                $item['rate'] = 0;
            }
        }
        $this->merge(['items' => $items]);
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
                    $query->where('organization_id', request()->get('_current_user')->current_organization_id)
                        ->where('contact_type_id', 2)
                        ->where('is_active', 1)
                        ->whereNull('deleted_at');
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
            'delivery_method_id'              => 'integer|nullable',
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

            'estimate_date' => 'required|string|date',
            'expiry_date'        => [
                'required',
                'bail',
                'date',
                'after_or_equal:estimate_date',
            ],

            'estimate_no' => [
                'required',
                'string',
                'max:255',
                // remove this rule, reason mentioned in https://seebizz.atlassian.net/browse/SIQ-5223
                /*Rule::unique('sales_orders')->where(function ($query) {
                    return $query->where('organization_id', request()->_current_user->current_organization_id);
                })*/
            ],
            'reference'                     => 'string|max:50|nullable',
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
            'discount_level'                => 'string|in:transaction,item,no_discount|nullable',
            'discount_type'                 => 'string|in:amount,percent|nullable',

            'discount_transaction_level'    => 'required|numeric|min:0',
            'adjustment'                    => 'numeric',
            'shipping_charge'               => 'numeric|min:0',

            'items'                         => 'required|array',
            'items.*.id' => [
                'required',
                'integer',
                // Rule::exists('stocks', 'item_id')->where(function ($query) {
                //     return $query->where('organization_id', request()->_current_user->current_organization_id)
                //                  ->where('warehouse_id', request()->warehouse_id)
                //     ;
                // })
                Rule::exists('items', 'id')->where(function ($query) {
                    $query->where('is_active', 1);
                })
            ],
            'items.*.tax_id'                 => 'integer|nullable',
            // 'items.*.name'                => 'required|string|max:255|nullable',
            // 'items.*.unit'                => 'required|string|max:255',
            'items.*.quantity'               => 'bail|required|numeric|gt:0',
            'items.*.rate'                   => 'bail|required|numeric|gt:-1',
            'items.*.discount_item_level'    => 'required|numeric|min:0',
            'items.*.discount_type'          => 'string|in:amount,percent|nullable',
            'items.*.extra_description' => [
                'nullable',
                'string',
                'max:255',
                new CountNewlinesAsOne()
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
            'items.*.quantity.gt'                   => 'quantity has to be positive and greater than 0',
            'items.*.rate.gt'                       => 'Rate has to be positive and greater than -1',
            'items.*.id.exists'                     => 'Cannot create estimate against inactive/deleted Product',
            'expected_shipment_date.after_or_equal' => 'Expected shipment date can not be set before order date.',
            //'customer_id.exists'                    => 'Cannot create estimate against inactive Customer',
        ];
    }
}
