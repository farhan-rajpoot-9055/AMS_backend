<?php

namespace App\Http\Requests\Item;

use App\Rules\CheckAttachmentFileType;
use App\Rules\CheckFileType;
use App\Rules\CheckPurchaseAccountType;
use App\Rules\CheckSalesAccountType;
use App\Rules\CountNewlinesAsOne;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AddItemFormRequest extends FormRequest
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
     * @return \Illuminate\Contracts\Validation\Validator
     */
    protected function getValidatorInstance()
    {
        $validator = parent::getValidatorInstance();

        $validator->sometimes('opening_stock_value', [
            'bail',
            'nullable',
            'numeric',
            'gt:-1'
        ], function ($input) {
            return $input->type == 'goods' && $input->inventory_type == 'inventory';
        });

        $validator->sometimes('opening_stock_value', [
            'bail',
            'required',
            'numeric',
            'gt:-1'
        ], function ($input) {
            return $input->type == 'goods'
                && $input->inventory_type == 'inventory'
                && collect($input->warehouses)->sum('opening_stock') >= 0;
        });

        $validator->sometimes('reorder_level', [
            'bail',
            'numeric',
            'gt:-1'
        ], function ($input) {
            return $input->type == 'goods' && $input->inventory_type == 'inventory';
        });

        $validator->sometimes('warehouses', [
            'required',
            'min:1',
        ], function ($input) {
            return $input->type == 'goods' && $input->inventory_type == 'inventory';
        });

        $validator->sometimes('warehouses.*.id', [
            'required',
            'numeric',
            'min:1',
            Rule::exists('warehouses', 'id')->where(function ($query) {
                $query->where('organization_id', request()->get('_current_user')->current_organization_id);
                $query->whereNull('deleted_at');
            })
        ], function ($input) {
            return !empty($input->warehouses) && $input->type == 'goods' && $input->inventory_type == 'inventory';
        });

        $validator->sometimes('warehouses.*.opening_stock', [
            'bail',
            'nullable',
            'numeric',
            //'gt:-1'
        ], function ($input) {
            return !empty($input->warehouses) && $input->type == 'goods' && $input->inventory_type == 'inventory';
        });

        $validator->sometimes('sku', [
            'required',
            'string',
            'max:255',
            'regex:/^[A-Za-z0-9_-]+$/',
            Rule::unique('items', 'sku')->where(function ($query) {
                $query->where('organization_id', request()->get('_current_user')->current_organization_id);
                $query->whereNull('deleted_at');
            })
        ], function ($input) {
            return $input->type == 'goods';
        });

        $validator->sometimes('unit', [
            'required',
            'max:255'
        ], function ($input) {
            return $input->type == 'goods';
        });

        return $validator;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'name' => [
                'required',
                'string',
                'max:240',
            ],
            'sku' => [
                'nullable',
                'max:50'
            ],
            'upc' => [
                'nullable',
                'max:13'
            ],
            'mpn' => [
                'nullable',
                'max:17'
            ],
            'ean' => [
                'nullable',
                'max:14'
            ],
            'isbn' => [
                'nullable',
                'max:17'
            ],
            'manufacturer' => [
                'nullable',
                'max:200'
            ],
            'brand' => [
                'nullable',
                'max:200'
            ],
            'dimensions' => [
                'nullable',
                'max:17'
            ],
            'weight' => [
                'nullable',
                'max:17'
            ],
            'type' => [
                'required',
                'in:goods,service'
            ],
            'sales_unit_price' => [
                'bail',
                'required',
                'numeric',
                'gt:-1'
            ],
//            'sales_account_id' => [
//                'required',
//                'numeric',
//                'min:1',
//                new CheckSalesAccountType()
//            ],
            'sales_description' => [
                new CountNewlinesAsOne(),
                'nullable',
//                'max:1000',
            ],
//            for books only
//            'tax_id' => [
//                'nullable',
//                'numeric',
//                'min:1',
//                Rule::exists('taxes', 'id')->where(function ($query) {
//                    $query->where('organization_id', request()->get('_current_user')->current_organization_id);
//                    $query->whereNull('deleted_at');
//                })
//            ],
            'purchase_unit_price' => [
                'bail',
                //'required',
                'numeric',
                'gt:-1'
            ],
//            'purchase_account_id' => [
//                'required',
//                'numeric',
//                'min:1',
//                new CheckPurchaseAccountType()
//            ],
            'purchase_description' => [
                'nullable',
                'string',
//                'max:1001',
                new CountNewlinesAsOne(),
            ],
            'vendor_id' => [
                'nullable',
                'numeric',
                'min:1',
                Rule::exists('contacts', 'id')->where(function ($query) {
                    $query->where('contact_type_id', 1);
                    $query->where('organization_id', request()->get('_current_user')->current_organization_id);
                    $query->whereNull('deleted_at');
                })
            ],
            'upload_images' => [
                'array',
                'nullable',
                'max:5'
            ],
            'upload_images.*' => [
                'file',
                'max:5120',
                'mimes:png,jpg,jpeg',
            ],
            'attachments' => [
                'array',
                'nullable',
                'max:5',
                new CheckAttachmentFileType()
            ],
            'attachments.*' => [
                'file',
                'max:5120',
                //'mimes:png,jpg,jpeg,doc,docx,csv,txt,pdf'
            ],
//            'inventory_type' => [
//                'required',
//                'in:inventory,noninventory'
//            ],
            'opening_stock_value' => [
                'nullable'
            ],
            'reorder_level' => [
                'nullable',
            ],
            'warehouses' => [
                'array',
                'nullable'
            ],
            'description' => [
                'nullable',
//                'max:1000',
                new CountNewlinesAsOne(),
            ],
            'notes' => [
//                'max:1000',
                new CountNewlinesAsOne(),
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
            'sku.unique' => 'The SKU has already been taken.',
            'opening_stock_value.gt' => 'Opening Stock Value is not valid',
            'warehouses.*.opening_stock.gt' => 'Opening Stock is not valid',
            'upload_images.*.mimes' => 'Please upload an allowed format. i.e .JPG, .JPEG, .PNG and .webP',
            'upload_images.*.max' => 'Image should be less than the allowed maximum Size i.e 5 MB',
            'upload_images.max' => 'Only allowed quantity (i.e 5 images) are allowed to be uploaded',
            'attachments.*.mimes' => 'Please upload an allowed format. i.e .JPG, .JPEG, .PNG, .DOC, CSV, and .PDF ',
            'attachments.*.max' => 'Attachment should be less than the allowed maximum Size i.e 5 MB',
            'attachments.max' => 'Only allowed quantity (i.e 5 attachments) are allowed to be uploaded',
        ];
    }
}
