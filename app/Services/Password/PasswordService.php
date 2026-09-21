<?php

namespace App\Services\Password;

use App\Models\Authentication;
use App\Models\ForgetPassword;
use DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use App\Models\User;
use App\Models\PasswordReset;
use App\Mail\ForgetPasswordMail;

class PasswordService
{
    /**
     * Sends password reset email to user
     *
     * @param $user
     * @param $token
     */
    private function sendForgetPasswordEmail($user, $token)
    {
        $domain = explode("@",$user->email);
        if(checkdnsrr($domain[1],"MX")) {
            Mail::to($user)->send(new ForgetPasswordMail(
                $user->email,
                'Reset your Books account password',
                $user->name,
                app('request')->header('origin') . '/reset-password?token=' . $token,
                $token
            ));
        }
    }

    /**
     * Handles forgotten password and sends email to the user with password reset url
     *
     * @param $user
     * @return mixed
     */
    public function forgetPassword($user)
    {
        DB::beginTransaction();
        ForgetPassword::where('email', $user->email)->delete();
        //PasswordReset::where('email', $user->email)->delete();.
        repeat:
        $uniqueCode = rand(10000,1000000);
        $result = ForgetPassword::where(['code' => $uniqueCode])->first();
        if($result){
            goto repeat;
        }
        $forgetPassword = ForgetPassword::create([
          'email' => $user->email,
          'code' => $uniqueCode,
          'expire_at' => date('Y-m-d h:i:s', strtotime('+30 minutes', strtotime(date('Y-m-d h:i:s')))),
          //'expire_at' => date('Y-m-d h:i:s'),
          'used' => false
        ]);

        /*$passwordReset = PasswordReset::create([
            'email' => $user->email,
            'token' => $forgetPassword->code
        ]);*/
        DB::commit();
        $this->sendForgetPasswordEmail($user, $forgetPassword->code);
        if($forgetPassword){
          return true;
        }
        return false;
    }

    /**
     * Password reset factory
     *
     * @param $token
     * @return mixed
     */
    private function passwordResetFactory($token)
    {
        $passwordReset = PasswordReset::where('token', $token)->first();
        if (!$passwordReset) {
            abort(422, 'Invalid password reset token.');
        }
        $today = date('Y-m-d', strtotime('today'));
        $expire_date = date('Y-m-d', strtotime('+1 day', strtotime($passwordReset->created_at)));
        if ($today > $expire_date) {
            abort(422, 'Password reset token expired.');
        }
        return $passwordReset;
    }

    /**
     * Resets forgotten password using token
     *
     * @param $data
     */
    public function forgetPasswordReset($data)
    {
        $passwordReset = ForgetPassword::where(['code'=>$data['code']])->first();
        DB::beginTransaction();
        $userDetails = User::where('email', $data['email'])->first();
        $userDetails->update(['password' => Hash::make($data['password'])]);
        $passwordReset->delete();
        Authentication::where('user_id', $userDetails->id)->delete();
        DB::commit();
    }
}
