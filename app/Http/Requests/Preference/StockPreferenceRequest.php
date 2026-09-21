<?php

namespace App\Http\Requests\Preference;

use Illuminate\Foundation\Http\FormRequest;
use App\Rules\Preference\stockPreferenceCheck;

class StockPreferenceRequest extends FormRequest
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
            'status' => [
                'required',
                'array',
                new stockPreferenceCheck()
            ],
            'status.physical'   => 'required|boolean',
            'status.accounting'   => 'required|boolean',
        ];
    }
}
