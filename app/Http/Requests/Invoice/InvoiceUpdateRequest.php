<?php

namespace App\Http\Requests\Invoice;

use App\Rules\CountNewlinesAsOne;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
// use App\Rules\Invoice\invoiceUpdateSalesOrderIdCheck;
// use App\Rules\Invoice\invoiceUpdateItemQuantityCheck;
use App\Rules\Invoice\InvoiceUpdateItemCheck;

class InvoiceUpdateRequest extends FormRequest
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
            'invoice_no' => [
                'bail',
                'required',
                'string',
                'max:255',
                Rule::unique('invoices')->where(function ($query) {
                    return $query->where('organization_id', request()->_current_user->current_organization_id)
                        ->whereNull('deleted_at')
                        ->where('id', '<>', request()->instance()->id);
                })

            ],
            'order_no' => [
                'nullable',
                'string',
                'max:255'
            ],
            'customer_id' => [
                'bail',
                'required',
                'integer',
                'min:1',
                Rule::exists('contacts', 'id')->where(function ($query) {
                    $query->where('organization_id', request()->get('_current_user')->current_organization_id)
                        ->where('contact_type_id', 2)
                        ->whereNull('deleted_at');
                })
            ],
            'invoice_date' => 'required|date',
            'due_date' => [
                'bail',
                'required',
                'date',
                'after_or_equal:invoice_date',
            ],
            'reference' => 'string|max:50|nullable',
            'note' =>[
                'nullable',
                'string',
                'max:255',
                new CountNewlinesAsOne()
            ] ,
            'discount_level' => 'nullable|string|in:transaction,item',
            'transaction_discount_type' => 'nullable|string|in:amount,percent',
            'discount_transaction_level' => 'required|numeric|min:0',
            'adjustment' => 'numeric',
            'shipping_charge' => 'numeric|min:0',
            'terms_and_condition' => [
                'string',
                'nullable',
                'max:1000',
                new CountNewlinesAsOne(),
            ],
            'items' => 'required|array',
            'items.*' => [
                'bail',
                'required',
                new InvoiceUpdateItemCheck()
            ],
            'items.*.id' => [
                'bail',
                'required',
                Rule::exists('items', 'id')->where(function ($query) {
                    $query->where('organization_id', request()->get('_current_user')->current_organization_id)
                        ->whereNull('deleted_at');
                }),
                'integer',
                'min:1',
            ],
            'items.*.sales_order_item_detail_id' => [
                'bail',
                'nullable',
                'integer',
                'min:1'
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
            // 'items.*.tax_id' => [
            //     'bail',
            //     'nullable',
            //     'integer',
            //     'min:1',
            //     Rule::exists('taxes', 'id')->where(function ($query) {
            //         $query->where('organization_id', request()->get('_current_user')->current_organization_id)
            //             ->orwhere('organization_id', null)
            //             ->whereNull('deleted_at');
            //     }),
            // ],
            'items.*.tax_id'=> 'integer|nullable',
            'items.*.quantity' => 'bail|required|numeric|gt:0',
            'items.*.extra_description' => [
                'nullable',
                'string',
                'max:255',
                new CountNewlinesAsOne()
            ],
            'items.*.rate' => 'bail|required|numeric|gt:-1',
            'items.*.discount_item_level' => 'required|numeric|min:0',
            'items.*.discount_type' => 'nullable|string|in:amount,percent',
            'invoice_term_name' => 'nullable|string|max:255',
            'invoice_term_value' => 'nullable|string',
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
            'items.*.rate.gt' => 'Price has to be positive and greater than -1',
            //'items.*.id.exists' => 'item not exist in given sales Order',
            'due_date.after_or_equal' => 'Due date can not be set before invoice date.',
        ];
    }
}
