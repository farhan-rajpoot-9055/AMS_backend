<?php

namespace App\Http\Requests\Package;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Request;
use Illuminate\Validation\Rule;
use App\Rules\Package\PackageUpdateSalesOrderIdCheck;
use App\Rules\Package\PackageUpdateItemQuantityCheck;
use App\Rules\Package\SalesOrderPackageDateCheck;

class PackageUpdateRequest extends FormRequest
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
            'sales_order_id' => [
                'bail',
                'required',
                'integer',
                'min:1',
                Rule::exists('sales_orders', 'id')->where(function ($query) {
                    $query->where('organization_id', request()->get('_current_user')->current_organization_id)
                        ->whereIn('status',['draft', 'confirmed'])->whereNull('deleted_at');
                }),
                new PackageUpdateSalesOrderIdCheck()
            ],
            'package_no' => [
                'bail',
                'required',
                'string',
                'max:255',
                Rule::unique('packages')->where(function ($query) {
                    return $query->where('organization_id', request()->_current_user->current_organization_id)
                                ->where('id', '<>', request()->instance()->id)
                                ->whereNull('deleted_at');
                })
            ],
            'package_date' => [
                'required',
                'string',
                'date',
                new SalesOrderPackageDateCheck(Request::get('sales_order_id'))
            ],
            'items' => 'required|array',
            'items.*.sales_order_item_detail_id' => [
                'bail',
                'required',
                'integer',
                'min:1',
                Rule::exists('sales_order_item_details', 'id')->where(function ($query) {
                    return $query->where('organization_id', request()->_current_user->current_organization_id)
                        ->where('sales_order_id', request()->sales_order_id)->whereNull('deleted_at');
                })
            ],
            // 'items.*.name'                     => 'required|string|max:255',
            // 'items.*.unit'                     => 'required|string|max:255',
            'items.*.quantity'                    => 'bail|required|numeric|gt:0',
            'items.*.extra_description'           => 'nullable|max:255|string',
            'items.*' => [
                'bail',
                'required',
                new PackageUpdateItemQuantityCheck()
            ],
        ];
    }
}
