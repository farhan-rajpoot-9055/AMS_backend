<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Password\checkCurrentPasswordRequest;
use App\Http\Requests\Admin\Password\ForgetPasswordRequest;
use App\Http\Requests\Admin\Password\ForgetPasswordResetRequest;
use App\Http\Requests\User\PasswordResetFormRequest;
use App\Models\ForgetPassword;
use App\Models\User;
use App\Services\Password\PasswordService;
use Aws\CognitoIdentityProvider\Exception\CognitoIdentityProviderException;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class PasswordController extends Controller
{
    const USER_NOT_FOUND = 'UserNotFoundException';
    const USER_NOT_CONFIRMED = 'UserNotConfirmedException';
    const CODE_DELIVERY_FAILURE = 'CodeDeliveryFailureException';
    const CODE_MISMATCH = 'CodeMismatchException';
    const CODE_EXPIRED = 'ExpiredCodeException';

    private $passwordService;

    public function __construct()
    {
        $this->passwordService = new PasswordService();
    }

    /**
     * Sends password reset url through email
     *
     * @param ForgetPasswordRequest $request
     * @return JsonResponse
     */
    public function forgetPassword(ForgetPasswordRequest $request)
    {
        try {
            $user = User::where(['email' => $request->input('email')])->first();
            if(!$user){
                return response()->json(['message' => 'Account doesn\'t exist.'], 400);
            }else if($user->user_status != 'confirmed'){
                return response()->json(['message' => 'Account is not confirmed.'], 400);
            }else if($user->user_active != 'enabled'){
                return response()->json(['message' => 'Account is not active.'], 400);
            }

            $forgetPassword = $this->passwordService->forgetPassword($user);

            if($forgetPassword === true){
                return response()->json(['message' => 'Password reset code sent through email.']);
            }else{
                return response()->json(['message' => 'Verification code failed to deliver.'], 400);
            }
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'trace' => $e->getTrace()
                ], 500);
            }
            return response()->json(['message' => 'Oops! Something went wrong.'], 500);
        }
    }

    /**
     * Resets forgotten password of an user
     *
     * @param ForgetPasswordResetRequest $request
     * @return JsonResponse
     */
    public function forgetPasswordReset(ForgetPasswordResetRequest $request)
    {
        try {
//            $userEmail = ForgetPassword::where(['email' => $request->input('email')])->first();
            $userEmail =  ForgetPassword::where(['code' => $request->input('confirmation_code')])->first();

            if(!$userEmail){
                return response()->json(['message' => 'The provided code did not match.'], 400);
            }

            $forgetPassword = ForgetPassword::where(['email' => $userEmail->email, 'code' => $request->input('confirmation_code')])->first();

            if(!$forgetPassword){
                return response()->json(['message' => 'The provided code did not match.'], 400);
            }else if($forgetPassword->used === true){
                return response()->json(['message' => 'The provided code has already used.'], 400);
            }else if(date('Y-m-d h:i:s') > $forgetPassword->expire_at){
                return response()->json(['message' => 'The provided code has expired.'], 400);
            }

            $user = User::where(['email' => $userEmail->email])->first();

            if(!$user){
                return response()->json(['message' => 'Account doesn\'t exist.'], 400);
            }else if($user->user_status != 'confirmed'){
                return response()->json(['message' => 'Account is not confirmed.'], 400);
            }else if($user->user_active != 'enabled'){
                return response()->json(['message' => 'Account is not active.'], 400);
            }

            $data = array('email'=>$userEmail->email,
                  'code'=>$request->input('confirmation_code'),
                  'password'=>$request->input('password')
              );

            $passwordReset = $this->passwordService->forgetPasswordReset($data);

            return response()->json(['message' => 'Password reset successfully.']);
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'trace' => $e->getTrace()
                ], 500);
            }
            return response()->json(['message' => 'Oops! Something went wrong.'], 500);
        }
    }
    /**
     * Check current password is correct or wrong
     *
     * @param checkCurrentPasswordRequest $request
     * @return JsonResponse
     */
    public function checkCurrentPassword(checkCurrentPasswordRequest $request)
    {
        try {
            $user = User::where('email', $request->get('email'))->first();
            if(Hash::check($request->input('currentPassword'), $user->password) === false) {
                return response()->json(['message' => 'Invalid Password'], 401);
            }else{
                return response()->json(['message' =>'Password Match'],200);
            }
        } catch (\HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'trace' => $e->getTrace()
                ], 500);
            }
            return response()->json(['message' => 'Oops! Something went wrong.'], 500);
        }
    }
    /**
     * Resets password of an user
     *
     * @param PasswordResetRequest $request
     * @return JsonResponse
     */
    public function PasswordReset(PasswordResetFormRequest $request)
    {
        try {
            $user = User::where(['email' => $request->get('email')])->first();
            if(Hash::check($request->input('currentPassword'), $user->password) === false) {
                return response()->json(['message' => 'Invalid Password'], 401);
            }else{
                DB::beginTransaction();
                $user->password = $request->get('password');
                $user->save();
                DB::commit();
                return response()->json(['message' => 'Password reset successfully.']);
            }
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'trace' => $e->getTrace()
                ], 500);
            }
            return response()->json(['message' => 'Oops! Something went wrong.'], 500);
        }
    }
}
