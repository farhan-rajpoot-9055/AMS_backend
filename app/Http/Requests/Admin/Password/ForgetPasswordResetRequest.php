<?php

namespace App\Http\Requests\Admin\Password;

use Illuminate\Foundation\Http\FormRequest;

class ForgetPasswordResetRequest extends FormRequest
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
//            'email' => 'required|email',
            'confirmation_code' => 'required|string',
            'password' => 'required|min:8|confirmed',
//            'confirm_password' => 'required',
            'password_confirmation' => 'required',
        ];
    }
}