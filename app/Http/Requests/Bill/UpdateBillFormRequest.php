<?php

namespace App\Http\Requests\Bill;

use App\Rules\CheckPurchaseAccountType;
use App\Rules\CountNewlinesAsOne;
use App\Rules\PurchaseOrder\PurchaseOrderBillUpdateItemCheck;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBillFormRequest extends FormRequest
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
            'bill_no' => [
                'required',
                'string',
                'max:255',
                // remove this rule, reason mentioned in https://seebizz.atlassian.net/browse/SIQ-5223
                // Rule::unique('bills', 'bill_no')->ignore($this->route('id'))->where(function ($query) {
                //     $query->where('organization_id', request()->get('_current_user')->current_organization_id);
                //     $query->whereNull('deleted_at');
                // })
            ],
            'order_no' => [
                'nullable',
                'string',
                'max:255'
            ],
            'reference'    => 'string|max:50|nullable',
            'vendor_id' => [
                'bail',
                'required',
                'integer',
                'min:1',
                Rule::exists('contacts', 'id')->where(function ($query) {
                    $query->where('organization_id', request()->get('_current_user')->current_organization_id)
                        ->where('contact_type_id', 1)
                        ->whereNull('deleted_at');
                })
            ],
            'bill_date' => [
                'bail',
                'required',
                'date'
            ],
            'due_date' => [
                'bail',
                'required',
                'date',
                'after_or_equal:bill_date',
            ],
            'adjustment' => [
                'nullable',
                'numeric'
            ],
            'discount_type' => [
                'nullable',
                'in:percent,amount'
            ],
            'discount_transaction_level' => [
                'nullable',
                'numeric'
            ],
            'terms_and_condition' => [
                'string',
                'max:1000',
                'nullable',
                new CountNewlinesAsOne()
            ],
            'note' => [
                'nullable',
                'string',
                'max:255',
                new CountNewlinesAsOne()
            ],
            'items' => [
                'required',
                'array'
            ],
            'items.*' => [
                // new PurchaseOrderBillUpdateItemCheck(),
            ],
            'items.*.id' => [
                'bail',
                'required',
                'integer',
                'min:1',
                Rule::exists('items', 'id')->where(function ($query) {
                    $query->where('organization_id', request()->get('_current_user')->current_organization_id)
                        ->whereNull('deleted_at');
                })
            ],
            'items.*.purchase_order_item_detail_id' => [
                'bail',
                'nullable',
                'integer',
                'min:1'
            ],
            'items.*.bill_item_detail_id' => [
                'bail',
                'nullable',
                'integer',
                'min:1'
            ],
            'items.*.account_id' => [
                'bail',
                'required',
                'integer',
                'min:1',
                new CheckPurchaseAccountType()
            ],
            'items.*.warehouse_id' => [
                'bail',
                'nullable',
                'integer',
                'min:1',
                Rule::exists('warehouses', 'id')->where(function ($query) {
                    $query->where('organization_id', request()->get('_current_user')->current_organization_id)
                        ->whereNull('deleted_at');
                })
            ],
            'items.*.quantity' => [
                'bail',
                'required',
                'gt:0'
            ],
            'items.*.rate' => [
                'bail',
                'required',
                'numeric',
                'gt:-1'
            ],
            'items.*.tax_id'=> 'integer|nullable',
            // 'items.*.tax_id' => [
            //     'bail',
            //     'nullable',
            //     'integer',
            //     'min:1',
            //     Rule::exists('taxes', 'id')->where(function ($query) {
            //         $query->where('organization_id', request()->get('_current_user')->current_organization_id);
            //         $query->orWhere('organization_id',null);
            //         $query->whereNull('deleted_at');
            //     })
            // ],
            'items.*.extra_description' => [
                'string',
                'max:255',
                'nullable',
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
            'due_date.after_or_equal' => 'Due date can not be set before bill date.',
        ];
    }
}
