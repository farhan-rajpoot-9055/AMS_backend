<?php

namespace App\Http\Requests\Invite;

use App\Rules\Invite\CheckValidityOfEmail;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SendInviteFormRequest extends FormRequest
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
            "name" => [
                'required',
                'string',
                'max:255'
            ],
            "email" => [
                'required',
                'email',
                new CheckValidityOfEmail()
            ],
            "role_id" => [
                'required',
                'min:1',
                Rule::exists('roles', 'id')->where(function ($query) {
                    $query->where('organization_id', request()->get('_current_user')->current_organization_id);
                    $query->whereJsonContains('platform_type',config('app.platformtype_name'));
                    $query->whereNull('deleted_at');
                }),
            ]
        ];
    }
}
