<?php

namespace App\Http\Requests\Item;

use App\Rules\CheckPurchaseAccountType;
use App\Rules\CheckSalesAccountType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AddPrimaryImageRequest extends FormRequest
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
            'item_id' => [
                'required'
            ],
            'image_path' => [
                'required'
            ],
        ];
    }
}
