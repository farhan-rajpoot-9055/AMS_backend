<?php

namespace App\Http\Requests\Preference;

use Illuminate\Foundation\Http\FormRequest;

class InvoicePreferenceRequest extends FormRequest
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
            /*'status' => [
                'required',
                'array',
            ],
            'status.display_invoice_status'   => 'required|boolean',*/
            'terms' => 'nullable|string|max:1000',
        ];
    }
}
