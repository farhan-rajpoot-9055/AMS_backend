<?php

namespace App\Services\Password;

use App\Mail\ResetPasswordMail;
use App\Models\ForgetPassword;
use App\Models\ResetPasswordCode;
use DB;
use Illuminate\Support\Facades\Mail;
use App\Models\User;
use App\Models\PasswordReset;
use App\Mail\ForgetPasswordMail;

class ResetPasswordService
{
    /**
     * Sends password reset email to user
     *
     * @param $user
     * @param $token
     */
    private function sendResetPasswordEmail($user, $token)
    {
        $domain = explode("@",$user->email);
        if(checkdnsrr($domain[1],"MX")) {
            Mail::to($user)->send(new ResetPasswordMail(
                $user->email,
                'Reset Password Code',
                $user->name,
                app('request')->header('origin') . '/myaccount?changePassword=true&q=' . $token,
                $token
            ));
        }
    }

    public function storeResetPassword()
    {
        $user = request()->_current_user;
        $user_id = request()->_current_user->id;
        $user_email = request()->_current_user->email;
        $timestamp = strtotime(date("h:i:s"));
        $randomKeyCode = substr(str_shuffle('0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ'), 0, 8);
        $code = $randomKeyCode;
        $resetPassword = ResetPasswordCode::where(['email'=>$user_email, 'user_id' => $user_id])->first();
        if($resetPassword){
            DB::beginTransaction();
            $resetPassword->reset_code = $code;
            $resetPassword->expire_time = date('Y-m-d H:i:s', strtotime('+30 minutes', strtotime(date('Y-m-d H:i:s'))));
            $resetPassword->used = false;
            $resetPassword->save();
            DB::commit();
        } else {
            DB::beginTransaction();
            $resetPassword = ResetPasswordCode::create([
                'user_id' => $user_id,
                'email' => $user_email,
                'reset_code' => $code,
                'expire_time' => date('Y-m-d H:i:s', strtotime('+30 minutes', strtotime(date('Y-m-d H:i:s')))),
                'used' => false
            ]);
            DB::commit();
        }
        $this->sendResetPasswordEmail($user, $code);
        if($resetPassword){
          return ['status' => true];
        }else{
          return ['status' => false];
        }
    }

    public function show($data)
    {
        if(!$data['code']){
            abort(404, 'Please send code');
        }
        $user_id = request()->_current_user->id;
        $user_email = request()->_current_user->email;
        $resetPassword = ResetPasswordCode::where(['email'=>$user_email, 'user_id' => $user_id])->first();
        if(!$resetPassword){
            abort(404, 'Invalid Code');
        }
        $date_now = date("Y-m-d H:i:s"); // this format is string comparable
        if($resetPassword->used){
            abort(422, 'Code is expired');
        }
        if ($date_now <= $resetPassword->expire_time) {
            if($data['code'] == $resetPassword->reset_code) {
                return ['status' => $date_now, 'code' => $resetPassword->reset_code, 'expire_time' => $resetPassword->expire_time, 'message' => 'Found'];
            }else{
                abort(422, 'Invalid Code');
            }

        }
        abort(422, 'Time Expired');
        // abort(404, 'Time Expires');
    }
}
