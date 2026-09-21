<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\EmailLoginRequest;
use App\Http\Requests\Auth\SSOLoginRequest;
use App\Http\Requests\Auth\TokenRequest;
use App\Models\Authentication;
use App\Models\Invite;
use App\Models\Organization\OrganizationUser;
use App\Models\User;
use App\Traits\SsoTrait;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpKernel\Exception\HttpException;

class AuthenticateController extends Controller
{
    use SsoTrait;
    const USER_NOT_FOUND = 'UserNotFoundException';
    const USER_NOT_CONFIRMED = 'UserNotConfirmedException';

    /**
     * Create a new AuthController instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('validate.token', ['except' => ['login', 'sso_login', 'ssoInfo', 'sso_logout', 'accessToken']]);
        //$this->middleware('custom-throttle:7,1')->only('accessToken');
        //$this->middleware('custom-throttle:7,1')->only('login','accessToken');
    }

    /**
     * Get token from AWS Cognito
     *
     * @param LoginRequest $request
     * @return JsonResponse
     */
    public function login(LoginRequest $request)
    {
        try {
            $user_agent = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : null;
            $ip = isset($_SERVER['HTTP_X_FORWARDED_FOR']) ? $_SERVER['HTTP_X_FORWARDED_FOR'] : $_SERVER['REMOTE_ADDR'];
            $loggedInUser = User::where('email', $request->input('email'))->first();
            if (!$loggedInUser) {
                return response()->json(['message' => "Couldn'".'t find your IMS Account'], 401);
            } else if ($loggedInUser->user_status != 'confirmed') {
                return response()->json(['message' => 'User account is not confirmed.'], 419);
            }else if ($loggedInUser->user_active != 'enabled') {
                return response()->json(['message' => 'Not an active user.'], 419);
            }

            if(Hash::check($request->input('password'), $loggedInUser->password) === false) {
                return response()->json(['message' => 'Invalid Password'], 401);
            }
            $token = uniqid() . md5(time());
            $token2 = uniqid() . md5(time()). str_random(10);
            $user = User::where('id',$loggedInUser->id)->first();
            $authentication = Authentication::where('user_id', $loggedInUser->id)->WhereJsonContains('platform_type', config('constants.BOOKS'))->first();
            $envUSERs = explode(',',config('constants.AUTO_LOGOUT_USER_EMAIL_EXCEPTIONS'));
            if(!in_array($user->email,$envUSERs)) {
                if (isset(auth()->user()->id)) {
                    Auth::logout();
                }
                $user->confirm_token = $token2;
                $user->login_status = true;
                $user->login_time = date('Y-m-d H:i:s');
                $user->force_logout = null;
                $user->ip = $ip;
                $user->user_agent = $user_agent;
                $user->save();
                auth()->login($user);
                if($authentication){
                    $authentication->update([
                        'token' => $token,
                        'last_used' => date('Y-m-d H:i:s'),
                        'user_agent' => $user_agent,
                        'ip_address' => $ip
                    ]);
                }
                else{
                    $authentication = Authentication::create([
                        'user_id' => $user->id,
                        'email' => $user->email,
                        'token' => $token,
                        'last_used' => date('Y-m-d H:i:s'),
                        'user_agent' => $user_agent,
                        'ip_address' => $ip,
                        'platform_type' => config('constants.JSONBOOKS')
                    ]);
                }
            }
            if(in_array($user->email,$envUSERs) && !$authentication){
                $authentication = Authentication::create([
                    'user_id' => $user->id,
                    'email' => $user->email,
                    'token' => $token,
                    'last_used' => date('Y-m-d H:i:s'),
                    'user_agent' => $user_agent,
                    'ip_address' => $ip,
                    'platform_type' => config('constants.JSONBOOKS')
                ]);
            }
            // remove auto logout for some specific users on request of Munaim, (specific user request 09-OCT-24)
            $loggedInUser = $user;
            User::logActivity($loggedInUser->id, User::SIGN_IN_LOG_SUBJECT, $loggedInUser->current_organization_id);
            return response()->json([
                'access_token' => $authentication->token,
                'refresh_token' => $authentication->token,
                'id_token' => $authentication->token,
                'token_type' => $authentication->token,
                'expires_in' => $authentication->token,
                'user' => $user
            ]);

        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'trace' => $e->getTrace()
                ], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    /**
     * Get token from SSO
     *
     * @param SSOLoginRequest $request
     * @return JsonResponse
     */
    public function sso_login(SSOLoginRequest $request)
    {
        try {
            $token = $request->input('token');
            $response = $this->verifyJwtSSO($token);
            if($response['code'] !== 200){
                abort($response['code'],$response['message']);
            }
            $userInfo = json_decode($response['data'], true);
            $tokenParts = explode(".", $userInfo['userToken']);
            //$tokenHeader = base64_decode($tokenParts[0]);
            $tokenPayload = base64_decode($tokenParts[1]);
            //$jwtHeader = json_decode($tokenHeader);
            $jwtPayload = json_decode($tokenPayload);
            if($jwtPayload && $jwtPayload->email){
                $loggedInUser = User::where('email', $jwtPayload->email)->first();

                if (!$loggedInUser) {
                    //return response()->json(['message' => "Couldn'".'t find your IMS Account'], 401);
                    // if user not found then get user from SSO and saved in IMS.
                    //echo "user not found and now create user \r\n";
                    $loggedInUser = $this->createSSoUser($jwtPayload->email,'books');
                }
                /*else if ($loggedInUser->user_status != 'confirmed') {
                    return response()->json(['message' => 'User account is not confirmed.'], 400);
                }
                else if ($loggedInUser->user_active != 'enabled') {
                    return response()->json(['message' => 'Not an active user.'], 401);
                }*/
                $user = User::where('id',$loggedInUser->id)->first();
                if($user->login_status == true && config('app.ims_integration') == true) {
                    $loggedInUser = $user;
                }
                else{
                    if (isset(auth()->user()->id)) {
                        Auth::logout();
                        $user->confirm_token = uniqid() . md5(time());
                        $user->login_status = true;
                        $user->login_time = date('Y-m-d H:i:s');
                        $user->save();
                        auth()->login($user);
                        $loggedInUser = $user;
                    } else {
                        $user->confirm_token = uniqid() . md5(time());
                        $user->login_status = true;
                        $user->login_time = date('Y-m-d H:i:s');
                        $user->save();
                        auth()->login($user);
                        $loggedInUser = $user;
                    }
                }

                User::logActivity($loggedInUser->id,User::SIGN_IN_LOG_SSO_SUBJECT,$loggedInUser->current_organization_id);

                return response()->json([
                    'access_token' => $loggedInUser->confirm_token,
                    'refresh_token' => $loggedInUser->confirm_token,
                    'id_token' => $loggedInUser->confirm_token,
                    'token_type' => $loggedInUser->confirm_token,
                    'expires_in' => $loggedInUser->confirm_token,
                    /*'decoded' => $jwtPayload,
                    'header' => $jwtHeader,*/
                ]);
            }
            else{
                abort(401,'token is not correct');
            }

        } catch (HttpException $e) {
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
     * Get the authenticated User.
     *
     * @return JsonResponse
     */
    public function user()
    {
        try {
            return response()->json(auth()->user());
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

    private function createSSoUser($email,$type){
        $response = $this->getSSOUserDetails($email);
        if ($response['code'] !== 200) {
            abort($response['code'], $response['message']);
        }
        // check $type value and decides value of platformtype
        if(isset($type) && $type != null){
            $str = explode(" ",$type);
            $platFormType = json_encode($str);
        }else{
            $platFormType = config('app.platform_type');
        }

        $userInfo = json_decode($response['data'], true);
        $fname = (isset($userInfo['userData']['firstName']) && $userInfo['userData']['firstName']) ? $userInfo['userData']['firstName'] : null;
        $lname = (isset($userInfo['userData']['lastName']) && $userInfo['userData']['lastName']) ? $userInfo['userData']['lastName'] : null;
        $user = User::create([
            'name' => $fname . ' ' . $lname,
            'email' => (isset($userInfo['userData']['email']) && $userInfo['userData']['email']) ? $userInfo['userData']['email'] : $email,
            'password' => $userInfo['userData']['password'],
            'confirm_token' => uniqid() . md5(time()),
            'confirm_token_date' => date('Y-m-d'),
            'user_status' => 'confirmed',
            'user_active' => 'enabled',
            'basic_role_id' => 1,
            'platform_type' => $platFormType,
            'created_by_platform' => $type
        ]);
        // update origin in sso from books
        $this->updateUserOrigin($email, $user->id, $type);
        return $user;
    }

    private function checkInvitedUser($email,$user,$invitationToken){
        $inviteDetails = Invite::where(['email' => $email,'token' => $invitationToken, 'has_joined' => 0])->first();
        if (!$inviteDetails) {
            return true;
        }
        $status = checkInvitedUserLimit($inviteDetails);
        if($status['status']) {
            OrganizationUser::create([
                "user_id" => $user->id,
                "role_id" => $inviteDetails->role_id,
                "organization_id" => $inviteDetails->organization_id,
                "platform_type" => $inviteDetails->platform_type,
            ]);
            $user->update(["platform_type" => $inviteDetails->platform_type]);
            $inviteDetails->update(["has_joined" => 1]);
            $response = $this->getUpdateInviteeUser($email, $inviteDetails->name);
            if ($response['code'] !== 200) {
                return true;
            }
        }
        //User::logActivity($user->id, User::SIGN_UP_LOG_SUBJECT, $inviteDetails->organization_id);
        return true;
    }

    /**
     * login user from wordpress or using event listener
     *
     * @param EmailLoginRequest $request
     * @return JsonResponse
     */
    public function ssoInfo(EmailLoginRequest $request)
    {
        try {
            $data = $request->all();
            $invitationToken = isset($data['invitation_token']) ? $data['invitation_token'] : null;
            $tokenParts = explode(".", $data['st']);
            //$tokenHeader = base64_decode($tokenParts[0]);
            $tokenPayload = base64_decode($tokenParts[1]);
            //$jwtHeader = json_decode($tokenHeader);
            $payload = json_decode($tokenPayload);
            $jwtPayload = stringDecode($payload->messageData);
            $ssoUserData = explode(':/:',$jwtPayload);
            //dd($ssoUserData);
            $loggedInUser = User::where('email', $ssoUserData[1])->first();
            //dd($loggedInUser);
            if (!$loggedInUser) {
                //return response()->json(['message' => "Couldn'".'t find your IMS Account'], 401);
                // if user not found then get user from SSO and saved in IMS.
                //dd($ssoUserData[1]);
                $plateFormType = isset($ssoUserData[6]) ? $ssoUserData[6] : "";
                $type = $this->checkPlateFormType($plateFormType);
                $loggedInUser = $this->createSSoUser($ssoUserData[1],$type);
            } else if ($loggedInUser->user_status != 'confirmed') {
                $loggedInUser->update([
                    'user_status' => 'confirmed',
                    'confirm_token_date' => date('Y-m-d'),
                    'user_active' => 'enabled'
                ]);
            } else if ($loggedInUser->user_active != 'enabled') {
                $loggedInUser->update(['user_active' => 'enabled']);
            }
            $user = User::where('id',$loggedInUser->id)->first();
            if($user->login_status == true) {
                $loggedInUser = $user;
            }
            else{
                if (isset(auth()->user()->id)) {
                    Auth::logout();
                    $user->confirm_token = uniqid() . md5(time());
                    $user->login_status = true;
                    $user->login_time = date('Y-m-d H:i:s');
                    $user->save();
                    auth()->login($user);
                    $loggedInUser = $user;
                } else {
                    $user->confirm_token = uniqid() . md5(time());
                    $user->login_status = true;
                    $user->login_time = date('Y-m-d H:i:s');
                    $user->save();
                    auth()->login($user);
                    $loggedInUser = $user;
                }
            }
            $desc = null;
            if(isset($data['location']) && $data['location'] == 'event_listener'){
                $desc = 'User login from sso using event listener.';
            }else{
                $desc = 'User login from sso using wordpress.';
            }
            if($invitationToken){
                $this->checkInvitedUser($user->email,$user,$invitationToken);
            }
            User::logActivity($loggedInUser->id, User::SIGN_IN_LOG_SUBJECT, $loggedInUser->current_organization_id,$desc);
            return response()->json([
                'access_token' => $loggedInUser->confirm_token,
                'refresh_token' => $loggedInUser->confirm_token,
                'id_token' => $loggedInUser->confirm_token,
                'token_type' => $loggedInUser->confirm_token,
                'expires_in' => $loggedInUser->confirm_token,
                'email'=>$ssoUserData[1],
                'name'=>$ssoUserData[2],
                'image'=>$ssoUserData[3],
                'user' => $user
            ]);

        } catch (HttpException $e) {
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
     * logout the authenticated User.
     *
     * @return JsonResponse
     */
    public function logout()
    {
        $token = uniqid() . md5(time());
        $token2 = uniqid() . md5(time()). str_random(10);
        $authentication = Authentication::where(['user_id' => request()->_current_user->id])->WhereJsonContains('platform_type', config('constants.BOOKS'))->first();
        if($authentication){
            $user = $authentication->user;
            $user->confirm_token = $token2;
            $user->login_status = false;
            $user->save();
            User::logActivity($authentication->user_id, User::SIGN_OUT_LOG_SUBJECT);
            $authentication->update([
                'token' => $token,
                'last_used' => date('Y-m-d H:i:s'),
            ]);
        }
        return response()->json(['message' => 'User successfully logged out'], 200);
    }

    /*public function logout() {
        auth()->logoutOtherDevices(auth()->user()->password);
        return response()->json(['message' => 'User successfully signed out'],200);
    }*/

    /**
     * logout the authenticated User from sso.
     *
     * @return JsonResponse
     */
    public function sso_logout()
    {
        if(Auth::user()) {
            $userId = auth()->user()->id;
            $orgId = auth()->user()->current_organization_id;
            Auth::logout();
            $user = User::where('id', $userId)->first();
            $user->confirm_token = uniqid() . md5(time());
            $user->login_status = false;
            $user->save();
            User::logActivity($userId, User::SIGN_OUT_LOG_SUBJECT, $orgId);
        }
        return response()->json(['message' => 'User successfully logged out'], 200);
    }

    /**
     * Get token from AWS Cognito
     *
     * @param TokenRequest $request
     * @return JsonResponse
     */
    public function accessToken(TokenRequest $request)
    {
        try {
            $authentication = Authentication::where(['token' => $request->input('accessToken')])->WhereJsonContains('platform_type', config('constants.BOOKS'))->first();
            //$loggedInUser = User::where('confirm_token', $request->input('accessToken'))->first();
            $loggedInUser = ($authentication) ? $authentication->user : null;
            if (!$loggedInUser) {
                return response()->json(['message' => "Couldn'".'t find your Account'], 401);
            } else if ($loggedInUser->user_status != 'confirmed') {
                return response()->json(['message' => 'User account is not confirmed.'], 401);
            }else if ($loggedInUser->user_active_books != 'enabled') {
                return response()->json(['message' => 'Not an active user.'], 401);
            }
//            else if ($loggedInUser->user_active != 'enabled') {
//                return response()->json(['message' => 'Not an active user.'], 401);
//            }

            $user = User::where('id',$loggedInUser->id)->first();

            return response()->json([
                'access_token' => $request->input('accessToken'),
                'refresh_token' => $request->input('accessToken'),
                'id_token' => $request->input('accessToken'),
                'token_type' => $request->input('accessToken'),
                'expires_in' => $request->input('accessToken'),
                'user' => $user
            ]);

        } catch (HttpException $e) {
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


    private function checkPlateFormType($type){
        // check if url has inventory, books, seebiz or expense
        $plateFormType = null;
        if (strpos($type,'inventory.seebiz') !== false) {
            $plateFormType = "ims";
        }
        else if (strpos($type,'books.seebiz') !== false) {
            $plateFormType = "books";
        }
        else if (strpos($type,'expense.seebiz') !== false) {
            $plateFormType = "expense";
        }
        else if (strpos($type,'seebiz') !== false) {
            $plateFormType = "seebiz";
        }
        return $plateFormType;
    }
}
