<?php

namespace App\Http\Requests\Bill;

use App\Rules\CheckPurchaseAccountType;
use App\Rules\PurchaseOrder\PurchaseOrderBillUpdateItemCheck;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRecurringBillFormRequest extends FormRequest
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
            'profile_name' => [
                'bail',
                'required',
                'string',
                'max:255',
            ],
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
            'repeat_duration' => [
                'bail',
                'required',
                'string',
                'max:255',
            ],
            'start_date' => 'required|string|date',
            'end_date' => [
                'bail',
                'nullable',
                'date',
                'after_or_equal:start_date',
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
            'note' => [
                'nullable',
                'string',
                'max:255'
            ],
            'terms_and_condition' => [
                'string',
                'max:1000',
                'nullable'
            ],
            'items' => [
                'required',
                'array'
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
            'items.*.tax_id' => [
                'bail',
                'nullable',
                'integer',
                'min:1',
                Rule::exists('taxes', 'id')->where(function ($query) {
                    $query->where('organization_id', request()->get('_current_user')->current_organization_id);
                    $query->orWhere('organization_id',null);
                    $query->whereNull('deleted_at');
                })
            ],
            'items.*.extra_description' => [
                'string',
                'max:255',
                'nullable'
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
