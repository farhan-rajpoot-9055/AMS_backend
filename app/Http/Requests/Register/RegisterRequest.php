<?php

namespace App\Http\Requests\Register;

use Illuminate\Foundation\Http\FormRequest;

use Illuminate\Support\Facades\App;

class RegisterRequest extends FormRequest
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
        /*if (!App::environment('testing')) {
            return [
              'name' => 'max:255',
              'email' => [
                'required',
                'email',
                'max:255',
                'unique:users',
                //'mailgun_email:disposable,mailbox,strict',
              ],
              'password' => 'required|string|min:8|confirmed',
              'password_confirmation' => 'required|string'
            ];
        }else{*/
            return [
              'name' => 'max:255',
              'email' => [
                'required',
                'email',
                'max:255',
                'unique:users',
              ],
              'password' => 'required|string|min:8|confirmed',
              'password_confirmation' => 'required|string'
            ];
        //}
    }
}