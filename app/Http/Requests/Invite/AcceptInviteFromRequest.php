<?php

namespace App\Http\Requests\Invite;

use App\Rules\Invite\CheckInviteTokenExpiration;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AcceptInviteFromRequest extends FormRequest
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
            'token' => [
                new CheckInviteTokenExpiration()
            ]
        ];
    }
}
