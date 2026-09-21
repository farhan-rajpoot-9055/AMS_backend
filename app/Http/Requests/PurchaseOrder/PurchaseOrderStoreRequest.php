<?php

namespace App\Http\Requests\PurchaseOrder;

use App\Rules\CheckPurchaseAccountType;
use App\Rules\PurchaseOrder\PurchaseOrderBackorderSameWarehouseCheck;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Rules\PurchaseOrder\PurchaseOrderItemBackorderDropshipCheck;
use App\Rules\PurchaseOrder\PurchaseOrderDropshipSameCustomerCheck;

class PurchaseOrderStoreRequest extends FormRequest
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
            'purchase_order_no' => [
                'bail',
                'required',
                // remove this rule, reason mentioned in https://seebizz.atlassian.net/browse/SIQ-5223
                /*Rule::unique('purchase_orders')->where(function ($query) {
                    $query->where('organization_id', request()->get('_current_user')->current_organization_id)
                        ->whereNull('deleted_at');
                })*/
            ],
            'vendor_id' => [
                'bail',
                'required',
                'integer',
                'min:1',
                Rule::exists('contacts', 'id')->where(function ($query) {
                    $query->where('organization_id', request()->get('_current_user')->current_organization_id)->where('contact_type_id', 1)
                        ->whereNull('deleted_at');
                })
            ],
            'order_date' => [
                'required',
                'date'
            ],
            'expected_delivery_date' => [
                'bail',
                'required',
                'date',
                'after_or_equal:order_date',
            ],
            'reference' => [
                'nullable',
                'max:255'
            ],
            'terms_and_condition' => [
                'nullable',
                'max:1000'
            ],
            'warehouse_id' => [
                'bail',
                Rule::requiredIf(function () {
                    return request()->get('type') != 'dropship';
                }),
                'integer',
                'min:1',
                Rule::exists('warehouses', 'id')->where(function ($query) {
                    $query->where('organization_id', request()->get('_current_user')->current_organization_id)
                        ->whereNull('deleted_at');
                })
            ],
            'discount_type' => [
                'nullable',
                'in:amount,percent'
            ],
            'discount_transaction_level' => [
                'nullable',
                'numeric',
                'min:0'
            ],
            'adjustment' => [
                'nullable',
                'numeric'
            ],
            'type' => [
                'nullable',
                'in:backorder,dropship'
            ],
            'items' => [
                'required',
                'array',
                new PurchaseOrderDropshipSameCustomerCheck(),
                new PurchaseOrderBackorderSameWarehouseCheck()
            ],
            'items.*' => [
                new PurchaseOrderItemBackorderDropshipCheck()
            ],
            'items.*.id' => [
                'bail',
                'required',
                'integer',
                'min:1',
                Rule::exists('items', 'id')->where(function ($query) {
                    $query->where('organization_id', request()->get('_current_user')->current_organization_id)
                        ->whereNull('deleted_at');
                }),
            ],
            'items.*.account_id' => [
                'bail',
                'required',
                'integer',
                'min:1',
                new CheckPurchaseAccountType()
            ],
            'items.*.quantity' => [
                'bail',
                'required',
                'numeric',
                'gt:0',
            ],
            'items.*.extra_description' => [
                'nullable',
                'max:255',
                'string'
            ],
            'items.*.rate' => [
                'bail',
                'required',
                'numeric',
                'gt:-1',
            ],
            // 'items.*.tax_id' => [
            //     'bail',
            //     'nullable',
            //     'integer',
            //     'min:1',
            //     Rule::exists('taxes', 'id')->where(function ($query) {
            //         $query->where('organization_id', request()->get('_current_user')->current_organization_id);
            //         $query->orWhere('organization_id',null);
            //         $query->whereNull('deleted_at');
            //     }),
            // ],
            'items.*.sales_order_item_detail_id' => [
                'bail',
                'nullable',
                'integer',
                'min:1',
                Rule::requiredIf(function () {
                    return in_array(request()->get('type'), ['backorder', 'dropship']);
                })
            ],
            'items.*.tax_id'=> 'integer|nullable',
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
            'expected_delivery_date.after_or_equal' => 'Expected delivery date can not be set before order date.',
        ];
    }
}
