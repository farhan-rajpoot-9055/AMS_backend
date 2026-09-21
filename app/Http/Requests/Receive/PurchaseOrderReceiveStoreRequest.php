<?php

namespace App\Http\Requests\Receive;

use App\Rules\Receive\PurchaseOrderReceiveItemCheck;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PurchaseOrderReceiveStoreRequest extends FormRequest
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
            'receive_no' => [
                'bail',
                'required',
                Rule::unique('receives')->where(function ($query) {
                    $query->where('organization_id', request()->get('_current_user')->current_organization_id)
                        ->whereNull('deleted_at');
                })
            ],
            'receive_date' => [
                'required',
                'date'
            ],
            'type' => [
                'required',
                'in:billed,unbilled'
            ],
            'items' => [
                'bail',
                Rule::requiredIf(function () {
                    return request()->get('type') == 'unbilled';
                }),
                'array'
            ],
            'bill_ids' => [
                'bail',
                Rule::requiredIf(function () {
                    return request()->get('type') == 'billed';
                }),
                'array'
            ],
            'items.*' => [
                'bail',
                Rule::requiredIf(function () {
                    return request()->get('type') == 'unbilled';
                }),
                new PurchaseOrderReceiveItemCheck()
            ],
            'items.*.purchase_order_item_detail_id' => [
                'bail',
                Rule::requiredIf(function () {
                    return request()->get('type') == 'unbilled';
                }),
                'numeric',
                'gt:0',
            ],
            'items.*.quantity' => [
                'bail',
                Rule::requiredIf(function () {
                    return request()->get('type') == 'unbilled';
                }),
                'numeric',
                'gt:0',
            ],
            'bill_ids.*' => [
                'bail',
                Rule::requiredIf(function () {
                    return request()->get('type') == 'billed';
                }),
                'integer',
                'min:1',
                Rule::exists('bill_receive', 'bill_id')->where(function ($query) {
                    $query->where('organization_id', request()->get('_current_user')->current_organization_id)
                        ->where('purchase_order_id', request()->instance()->id)
                        ->whereNull('receive_id')
                        ->whereNull('deleted_at');
                })
            ]
        ];
    }
}