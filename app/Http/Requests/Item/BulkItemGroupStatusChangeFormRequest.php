<?php

namespace App\Http\Requests\Item;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BulkItemGroupStatusChangeFormRequest extends FormRequest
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
            'ids' => [
                'array',
                'required'
            ],
            'ids.*' => [
                'bail',
                'required',
                'integer',
                'min:1',
                Rule::exists('item_groups', 'id')->where(function($query) {
                    $query->where('organization_id', request()->get('_current_user')->current_organization_id);
                    $query->whereNull('deleted_at');
                })
            ]
        ];
    }
}
