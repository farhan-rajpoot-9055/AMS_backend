<?php

namespace App\Http\Requests\Estimates;

use App\Rules\CountNewlinesAsOne;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Rules\Estimates\EstimatesItemDetailIdCheck;

class EstimatesUpdateRequest extends FormRequest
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
                Rule::unique('estimates')->where(function ($query) {
                    return $query->where('organization_id', request()->_current_user->current_organization_id)
                        ->where('id', '<>', request()->instance()->id);
                })
            ],
            'reference'                         => 'string|max:50|nullable',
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
            'discount_level'                    => 'string|in:transaction,item|nullable',
            'discount_type'                     => 'string|in:amount,percent|nullable',

            'discount_transaction_level'        => 'required|numeric|min:0',
            'adjustment'                        => 'required|numeric',
            'shipping_charge'                   => 'required|numeric|min:0',

            'items'                             => 'required|array',
            'items.*.id' => [
                'required',
                'integer',
            ],
            'items.*.sales_order_item_detail_id' => [
                'bail',
                'nullable',
                'integer',
                'min:1',
                new EstimatesItemDetailIdCheck()
            ],
            'items.*.tax_id'                     => 'integer|nullable',
            // 'items.*.name'                    => 'required|string|max:255|nullable',
            // 'items.*.unit'                    => 'required|string|max:255',
            'items.*.quantity'                   => 'bail|required|numeric|gt:0',
            'items.*.rate'                       => 'bail|required|numeric|gt:-1',
            'items.*.discount_item_level'        => 'required|numeric|min:0',
            'items.*.discount_type'              => 'string|in:amount,percent|nullable',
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
            'items.*.quantity.gt' => 'quantity has to be positive and greater than 0',
            'items.*.rate.gt' => 'Rate has to be positive and greater than -1',
            'items.*.id.exists' => 'item not exist in given warehouse',
            'expected_shipment_date.after_or_equal' => 'Expected shipment date can not be set before order date.',
        ];
    }

}
