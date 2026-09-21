<?php

namespace App\Http\Requests\Item;

use App\Rules\CheckPurchaseAccountType;
use App\Rules\CountNewlinesAsOne;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AddItemAdjustmentFormRequest extends FormRequest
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
            'type' => 'required|string|max:255',
            'date' => 'required|date',
            'purchase_account_id' => [
                'required',
                'numeric',
                'min:1',
                new CheckPurchaseAccountType()
            ],
            'reason' => 'required|string|max:255',
            'description' => [
                'nullable',
                'string',
                'max:1000',
                new CountNewlinesAsOne(),
            ],
            'warehouse_id' => [
                'required',
                'numeric',
                'min:1',
                Rule::exists('warehouses', 'id')->where(function ($query) {
                    $query->where('organization_id', request()->get('_current_user')->current_organization_id);
                }),
            ],
            'items' => 'required|array',
            'items.*.id' => 'bail|required|numeric|min:1',
            'items.*.adjusted_quantity' => 'bail|required|numeric|not_in:0'
        ];
    }
}
