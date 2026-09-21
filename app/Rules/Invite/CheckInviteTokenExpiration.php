<?php

namespace App\Rules\Invite;

use App\Models\Invite;
use Illuminate\Contracts\Validation\Rule;

class CheckInviteTokenExpiration implements Rule
{
    private $message;

    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public function __construct()
    {
        //
    }

    /**
     * Determine if the validation rule passes.
     *
     * @param  string $attribute
     * @param  mixed $value
     * @return bool
     */
    public function passes($attribute, $value)
    {
        $inviteDetails = Invite::where('token', $value)
            ->where('has_joined', 0)->first();

        if (!$inviteDetails) {
            $this->message = "Your invitation is deleted or expired";
            return false;
        }

        $today = date('Y-m-d', strtotime('today'));
        $expireDate = date('Y-m-d', strtotime('+5 day', strtotime($inviteDetails->token_date)));
        if ($today > $expireDate) {
            $this->message = "Token has expired.";
            return false;
        }
            return true;
    }

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message()
    {
        return $this->message;
    }
}
