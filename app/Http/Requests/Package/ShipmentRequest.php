<?php

namespace App\Http\Requests\Package;

use App\Rules\Package\ShipmentDateCheck;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Request;

class ShipmentRequest extends FormRequest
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
            'shipment_no' => 'required|string:255',
            'shipment_date' => [
                'required',
                'date',
                new ShipmentDateCheck(Request::get('package_id'))
            ],
            'package_id' => 'required|numeric',
            'carrier' => 'required|string:255',
            'note' => 'nullable|string:255',
            'shipping_charge' => 'bail|nullable|numeric|gt:0'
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
            'shipping_charge.gt' => 'Shipping charges should be greater than 0'
        ];
    }
}
