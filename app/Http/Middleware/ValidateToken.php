<?php

namespace App\Http\Middleware;

use App\Cognito\CognitoClient;
use App\Models\Authentication;
use App\Models\Organization\Organization;
use App\Models\Preference;
use App\Models\User;
use App\Services\User\UserService;
use Aws\CognitoIdentityProvider\Exception\CognitoIdentityProviderException;
use Carbon\Carbon;
use Closure;
use CoderCat\JWKToPEM\Exception\Base64DecodeException;
use CoderCat\JWKToPEM\Exception\JWKConverterException;
use CoderCat\JWKToPEM\JWKConverter;
use DomainException;
use Exception;
use Firebase\JWT\ExpiredException;
use Firebase\JWT\JWT;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;

class ValidateToken
{
    /**
     * Check if the provided token is valid or not
     *
     * @param $request
     * @param Closure $next
     * @return JsonResponse|mixed
     */
    public function handle($request, Closure $next)
    {
        //DB::enableQueryLog();
        $organization = $request->header('organization');
        try {
            $token = $request->header('authorization');
            if (!$token) {
                return response()->json(['message' => 'Require token.'], 401);
            }
            $authentication = Authentication::where(['token' => $token])->WhereJsonContains('platform_type', config('constants.BOOKS'))->first();
            //$cognitoUser = User::where('confirm_token', $token)->first();
            $cognitoUser = ($authentication) ? $authentication->user : null;
            if(!$cognitoUser){
                return response()->json(['message' => "Couldn'".'t find your Books Account'], 401);
            }else if ($cognitoUser->user_active_books != 'enabled') {
                return response()->json(['message' => 'Not an active user.'], 401);
            }

            if($organization && $organization != 'undefined' && $organization != '' && $organization != null) {
                if (!User::CheckUserExistsInOrganization($cognitoUser->id, $organization)) {
                    return response()->json(['message' => 'User does not exist in this organization.'], 401);
                }
                if (!User::checkUserOrganization($cognitoUser->id, $organization)) {
                    return response()->json(['message' => 'User is inactive in this organization.'], 401);
                }
            }
            auth()->login($cognitoUser);
            $requestArray = $request->all();
            $requestArray['_current_user'] = $cognitoUser;
            $authentication->update(['last_used' => date('Y-m-d H:i:s')]);
            if(!str_contains($request->url(), 'register/organization') && !str_contains($request->url(), 'auth/user') && !str_contains($request->url(), 'auth/logout')
                && !str_contains($request->url(), 'organizations/ims') && !str_contains($request->url(), 'organizations/ims/share_all')
                && !str_contains($request->url(), 'organizations/ims/share_all') && !str_contains($request->url(), 'organizations/ims/{id}')  && !str_contains($request->url(), 'organizations/shared_organizations')
                && !str_contains($request->url(), 'module_permissions') && !str_contains($request->url(), 'general_modules') && !str_contains($request->url(), 'organizations')){
                $validate = $this->validateOrganization($organization,$cognitoUser);
                if($validate['status'] == false){
                    return response()->json(['message' => $validate['msg']], $validate['resp_status']);
                }
                $requestArray['_current_organization_user'] = $validate['orgUser'];
                $requestArray['_current_organization'] = Organization::find($cognitoUser->current_organization_id);
                $requestArray['_current_organization_preferences'] = $this->organizationPreferences($cognitoUser->current_organization_id);
            }
            $request->replace($requestArray);
            return $next($request);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 401);
        } catch (ExpiredException $e) {
            $refreshToken = $request->header('refresh_token');

            if (!$refreshToken) {
                return response()->json(['message' => 'Need refresh token.'], 401);
            }
            $payload = $this->getPayload($token);
            $key = 'block_refresh_token_for_user_' . $payload->sub;
            $cachedBefore = (int)Cache::has($key);
            $user = User::where('email', $payload->email)->first();
            if ($cachedBefore) {
                auth()->login($user);
                $requestArray['_current_user'] = $user;
                if(!str_contains($request->url(), 'register/organization') && !str_contains($request->url(), 'auth/user') && !str_contains($request->url(), 'auth/logout')
                    && !str_contains($request->url(), 'organizations/ims') && !str_contains($request->url(), 'organizations/ims/share_all')
                    && !str_contains($request->url(), 'organizations/ims/share_all')
                    && !str_contains($request->url(), 'organizations/ims/{id}')  && !str_contains($request->url(), 'organizations/shared_organizations')
                    && !str_contains($request->url(), 'module_permissions') && !str_contains($request->url(), 'general_modules') && !str_contains($request->url(), 'organizations')){
                    $validate = $this->validateOrganization($organization,$user);
                    if($validate['status'] == false){
                        return response()->json(['message' => $validate['msg']], $validate['resp_status']);
                    }
                    $requestArray['_current_organization_user'] = $validate['orgUser'];
                    $requestArray['_current_organization'] = Organization::find($user->current_organization_id);
                    $requestArray['_current_organization_preferences'] = $this->organizationPreferences($user->current_organization_id);
                }
                $request->replace($requestArray);
                return $next($request);
            }

        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'trace' => $e->getTrace()
                ], 422);
            }
            return response()->json(['message' => 'Invalid token.'], 401);
        }

        $response = $next($request); // Token refreshed and continue.

        //$response->headers->set('Authorization', $refreshedToken['IdToken']);
        $response->headers->set('Authorization', $refreshToken);
        return $response;
    }

    public function getPayload($token)
    {
        $tokenExplode = explode('.', $token);
        list(, $body) = $tokenExplode;
        $urlSafe = JWT::urlsafeB64Decode($body);
        $payload = JWT::jsonDecode($urlSafe);

        return $payload;
    }

    public function getHeader($token)
    {
        $tokenExplode = explode('.', $token);
        list($header) = $tokenExplode;
        $urlSafe = JWT::urlsafeB64Decode($header);
        $decodedHeader = JWT::jsonDecode($urlSafe);

        return $decodedHeader;
    }

    public function verifyToken($token)
    {
        $pos = strpos($token, ".");
        if ($pos === false) {
            return false;
        }
        $decodedHeader = $this->getHeader($token);
        //return response()->json(['message' => $decodedHeader], 401);
        $payload = $this->getPayload($token);
        //return response()->json(['message' => $payload], 401);
        if(isset($decodedHeader->kid)) {
            $jwks = json_decode(file_get_contents(storage_path() . "/jwks.json"), true);

            $withKey = Arr::where($jwks['keys'], function ($value) use ($decodedHeader) {
                return $value['kid'] === $decodedHeader->kid;
            });

            $matchedKey = head($withKey);
            try {
                $key = (new JWKConverter())->toPEM($matchedKey);
                if ($key) {
                    return $payload;
                } else {
                    return response()->json(['message' => "Invalid User Account"], 401);
                }
                //$decoded = JWT::decode($token, $key, array('RS256'));
                //return $decoded;
            } catch (Base64DecodeException $e) {
                return response()->json(['message' => $e->getMessage()], 401);
            } catch (JWKConverterException $e) {
                return response()->json(['message' => $e->getMessage()], 401);
            }
        }else if(isset($payload->data->user_id)){
            return $payload;
        }else{
            return response()->json(['message' => "Invalid User Account"], 401);
        }
    }

    private function validateOrganization($organization,$user){
        if (!$organization) {
            return ['status' => false, 'msg' => 'Require organization.', 'resp_status' => 401];
        }
        $orgUser = User::checkUserOrganization($user->id,$organization);
        if (!$orgUser) {
            return ['status' => false, 'msg' => 'Invalid organization.', 'resp_status' => 401, 'orgUser' => $orgUser ];
        }
        return ['status' => true, 'msg' => '', 'resp_status' => 200, 'orgUser' => $orgUser];
    }

    private function organizationPreferences($orgId){
        $preferences = Preference::where('organization_id',$orgId)->get();
        $data = [];
        if(count($preferences) > 0){
            foreach ($preferences as $key=>$preference){
                $preference->preferences = json_decode($preference->preferences);
                $data[$preference->type] = $preference;
            }
        }
        return $data;
    }
}
