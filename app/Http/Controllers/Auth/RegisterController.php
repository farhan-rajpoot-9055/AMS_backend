<?php

namespace App\Http\Controllers\Auth;

use App\Cognito\CognitoClient;
use App\Http\Controllers\Controller;
use App\Http\Requests\Register\InviteRegisterRequest;
use App\Http\Requests\Register\RegisterConfirmRequest;
use App\Http\Requests\Register\RegisterQAConfirmRequest;
use App\Http\Requests\Register\RegisterRequest;
use App\Mail\WelcomeMail;
use App\Models\Email\WelcomeEmailLog;
use App\Services\EmailCheckService;
use App\Traits\CRMTrait;
use Illuminate\Http\Request;
use App\Models\User;
use App\Services\User\UserService;
use Aws\CognitoIdentityProvider\Exception\CognitoIdentityProviderException;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use PDOException;
use Symfony\Component\HttpKernel\Exception\HttpException;

use Illuminate\Support\Facades\App;

class RegisterController extends Controller
{
//    use CRMTrait;
    /**
     *  AWS Error Code
     */
    const USERNAME_EXISTS = 'UsernameExistsException';
    const INVALID_PASSWORD = 'InvalidPasswordException';

    /**
     * @var UserService
     */
    private $userService;

    /**
     * @var EmailCheckService
     */
    private $checkEmailService;

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest');
        $this->userService = new UserService();
        $this->checkEmailService = new EmailCheckService();
    }

    /**
     * Registers a new user
     *
     * @param RegisterRequest $request
     * @return JsonResponse
     * @throws Exception
     */
    public function store(RegisterRequest $request)
    {
        $domain = explode("@",$request->input('email'));
        if(!checkdnsrr($domain[1],"MX")) {
            return response()->json(['message' => 'Email Address Invalid.'], 400);
        }

        try {
            $user = User::where(['email'=>$request->input('email')])->first();
            if(isset($user->email)){

                return response()->json(['message' => 'Oops! User already exists.'], 400);
            }
            DB::beginTransaction();
            $data = $this->userService->store($request->all());
            /*$crmActivation = env('CRM_ACTIVATED',0);
            if($crmActivation == 1){
                $userData = [
                    "name" => $data->name,
                    "email" => $data->email,
                    "password" => $request->input('password'),
                    "business_name" => "ims",
                ];
                $crmInfo = $this->crmInfo($userData);
                //var_dump($crmInfo);
            }*/
            User::logActivity($data->id, User::SIGN_UP_LOG_SUBJECT);
            DB::commit();
            return response()->json([
                'message' => 'Successfully registered.',
                'data' => $data
            ]);
        } catch (HttpException $e) {
            DB::rollback();
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (PDOException $e) {
            DB::rollBack();
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => 'Oops! Something went wrong.'], 500);
        } catch (Exception $e) {
            DB::rollback();
            if (config('app.debug')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'trace' => $e->getTrace()
                ], 500);
            }
            return response()->json(['message' => 'Oops! Something went wrong.'], 500);
        }
    }

    public function confirm(RegisterConfirmRequest $request){
        try{
            $user = User::where(['confirm_token'=>$request->input('register_confirm_token')])->first();
            if(!$user){
                return response()->json(['error' => 'Oops! Invalid token provided.'], 400);
            }else if($user->user_status == "confirmed"){
                return response()->json(['msg' => 'Your account is already confirmed'], 200);
            }

            DB::beginTransaction();
            $user->confirm_token_date = date("Y-m-d h:i:s");
            $user->user_status = "confirmed";
            $user->save();
            $this->sendWelcomeMail($user);
            DB::commit();
            return response()->json([
                'message' => 'Successfully confirmed.',
                'data' => $user
            ]);

        }catch (HttpException $e) {
            DB::rollback();
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        }catch (Exception $e) {
            DB::rollback();
            if (config('app.debug')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'trace' => $e->getTrace()
                ], 500);
            }
            return response()->json(['message' => 'Oops! Something went wrong.'], 500);
        }
    }

    public function reconfirm(Request $request)
    {
        $domain = explode("@",$request->input('email'));
        if(!checkdnsrr($domain[1],"MX")) {
            return response()->json(['message' => 'Email Address Invalid.'], 400);
        }

        try {
            $user = User::where(['email'=>$request->input('email')])->first();
            if(!$user){
                return response()->json(['message' => 'Account doesn\'t exist.'], 400);
            }else if($user->user_status == 'confirmed'){
                return response()->json(['message' => 'Account already confirmed.'], 400);
            }else if($user->user_active != 'enabled'){
                return response()->json(['message' => 'Account is not active.'], 400);
            }

            $data = $this->userService->reconfirm($user);

            return response()->json([
                'message' => 'Successfully resend confirmation email.',
                'data' => $data
            ]);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (PDOException $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => 'Oops! Something went wrong.'], 500);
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
     * Registers the invited user
     *
     * @param InviteRegisterRequest $request
     * @return JsonResponse
     * @throws Exception
     */
    public function storeInvitedUser(InviteRegisterRequest $request)
    {
        $domain = explode("@",$request->input('email'));
        if(!checkdnsrr($domain[1],"MX")) {
            return response()->json(['message' => 'Email Address Invalid.'], 400);
        }

        try {
            $user = User::where(['email'=>$request->input('email')])->first();
            if(isset($user->email)){
                return response()->json(['message' => 'Oops! User already exists.'], 400);
            }
            DB::beginTransaction();
            $data = $this->userService->storeInvitedUser($request->all());

            //User::logActivity($data->id, User::SIGN_UP_LOG_SUBJECT);
            DB::commit();

            return response()->json([
                'message' => 'Successfully registered.'
            ]);
        } catch (HttpException $e) {
            DB::rollback();
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (PDOException $e) {
            DB::rollBack();
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => 'Oops! Something went wrong.'], 500);
        } catch (Exception $e) {
            DB::rollback();
            if (config('app.debug')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'trace' => $e->getTrace()
                ], 500);
            }
            return response()->json(['message' => 'Oops! Something went wrong.'], 500);
        }
    }



    public function qaConfirmAccount(RegisterQAConfirmRequest $request){
        if( env('APP_AUTOMATION') == "true123"){
            if($request->input('token') == '5ef1d3f167fbfcb51f2fa1243c6f397f2ebb16b7a219a'){
                try{
                    $user = User::where(['email'=>$request->input('email')])->first();
                    if(!$user){
                        return response()->json(['error' => 'Email Address Invalid.'], 400);
                    }else if($user->user_status == "confirmed"){
                        return response()->json(['msg' => 'Your account is already confirmed'], 200);
                    }

                    DB::beginTransaction();
                    $user->confirm_token_date = date("Y-m-d h:i:s");
                    $user->user_status = "confirmed";
                    $user->save();
                    DB::commit();
                    return response()->json([
                        'message' => 'Successfully confirmed.',
                        'data' => $user
                    ]);

                }catch (HttpException $e) {
                    DB::rollback();
                    return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
                }catch (Exception $e) {
                    DB::rollback();
                    if (config('app.debug')) {
                        return response()->json([
                            'message' => $e->getMessage(),
                            'trace' => $e->getTrace()
                        ], 500);
                    }
                    return response()->json(['message' => 'Oops! Something went wrong.'], 500);
                }
            }else{
                return response()->json(['message' => 'Oops! Something went wrong...'], 500);
            }
        }else{
            return response()->json(['message' => 'Oops! Something went wrong..'], 500);
        }

    }

    /**
     * Sends user confirmation email after registration
     * @param array $user
     */
    private function sendWelcomeMail($user)
    {
        $emailStatus = $this->checkEmailService->checkEmail($user->email);
        if($emailStatus['status']) {
            Mail::to($user)->send(new WelcomeMail(
                $user->email,
                'WELCOME to Books!',
                $user->name
            ));
            WelcomeEmailLog::create(['user_id' => $user->id, 'email_time' => date('Y-m-d H:i:s')]);
        }
    }

}
