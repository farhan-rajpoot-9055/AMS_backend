<?php

namespace App\Http\Requests\ReturnReceive;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReturnReceivesBulkMarkAsConfirmedRequest extends FormRequest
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
            'ids' => 'required|array',
            'ids.*' => [
                'bail',
                'required',
                'integer',
                'min:1',
                Rule::exists('sales_returns', 'id')->where(function($query)  {
                    $query->where('organization_id', request()->get('_current_user')->current_organization_id);
                    $query->whereNull('deleted_at');
                })
            ]
        ];
    }
}
