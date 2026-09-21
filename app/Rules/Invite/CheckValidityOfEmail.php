<?php

namespace App\Rules\Invite;

use App\Models\Invite;
use App\Models\Organization\OrganizationUser;
use App\Models\User;
use Illuminate\Contracts\Validation\Rule;

class CheckValidityOfEmail implements Rule
{
    /**
     * @var
     */
    private $message;

    /**
     * @var User
     */
    private $userModel;

    /**
     * @var Invite
     */
    private $inviteModel;
    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public function __construct()
    {

        $this->userModel = new User();
        $this->inviteModel = new Invite();
    }

    /**
     * Determine if the validation rule passes.
     *
     * @param  string  $attribute
     * @param  mixed  $value
     * @return bool
     */
    public function passes($attribute, $value)
    {
        //dd($value);
        $check = $this->inviteModel->checkIfUserHasBeenInvited($value);
        if($check) {
//            dd($check);
            $this->message = $value . " has already been invited to join this organization.";
            return false;
        }
//        dd('as');

        $user = User::where('email', $value)->first();
        if (!$user) {
            return true;
        }

        if($this->userModel->CheckIfUserExistsInTheOrganization($user->id)) {
            $this->message = "An user with the same email already exists in your organization.";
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
