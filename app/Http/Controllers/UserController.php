<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\OrganizationUserUpdateFormRequst;
use App\Http\Requests\User\PasswordResetFormRequest;
use App\Http\Requests\User\UpdateUserFormRequest;
use App\Models\Organization\OrganizationUser;
use App\Models\User;
use App\Services\CheckLimitService;
use App\Services\User\UserService;
use DB;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;
use App\Models\Organization\Organization;


class UserController extends Controller
{
    /**
     * @var UserService
     */
    private $userService;
    private $checkLimitService;

    /**
     * UserController constructor.
     */
    public function __construct()
    {
        $this->userService = new UserService();
        $this->checkLimitService = new CheckLimitService();
    }

    /**
     * Get list of organization users
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        try {
            $view = $request->input('view') ?$request->input('view'): env('USER_LISTING');
            $page = (int)request()->page ?: 1;
            $search = request()->search ? request()->search : null;
            $userId = (isset(request()->userId) && request()->userId) ? request()->userId : null;

            return response()->json($this->userService->list($view,$page,$search,$userId));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'trace' => $e->getTrace()
                ], 500);
            }
            return response()->json("Oops! Something went wrong.", 500);
        }
    }

    /**
     * Get list of all organization users including invited users
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function allUsers(Request $request)
    {
        try {
            $view = $request->input('view') ?$request->input('view'): env('USER_LISTING');
            $page = (int)request()->page ?: 1;
            $search = request()->search ? request()->search : null;
            $userId = (isset(request()->userId) && request()->userId) ? request()->userId : null;
            $filter = (isset(request()->filter) && request()->filter) ? request()->filter : 'all';
            $orderBy = $request->input('order_by') ? strtolower($request->input('order_by')) : 'asc';
            $sortBy = $request->input('sort_by') ?: 'name';

            return response()->json($this->userService->allUsers($view,$page,$search,$userId,$filter,$orderBy,$sortBy));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'trace' => $e->getTrace()
                ], 500);
            }
            return response()->json("Oops! Something went wrong.", 500);
        }
    }

    /**
     * Get data required for an organization user edit
     *
     * @param integer $userId
     * @return \Illuminate\Http\JsonResponse
     */
    public function organizationUserEdit($userId)
    {
        try {
            return response()->json($this->userService->getOrganizationUserEditData($userId));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'trace' => $e->getTrace()
                ], 500);
            }
            return response()->json("Oops! Something went wrong.", 500);
        }
    }

    /**
     * Update organization user info
     *
     * @param OrganizationUserUpdateFormRequst $request
     * @param integer $userId
     * @return \Illuminate\Http\JsonResponse
     */
    public function organizationUserUpdate(OrganizationUserUpdateFormRequst $request, $userId)
    {
        try {
            $this->userService->organizationUserUpdate($request->all(), $userId);
            return response()->json(["message" => "User updated successfully."]);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\PDOException $e) {
            \Illuminate\Support\Facades\DB::rollBack();
            if (config('app.debug')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'trace' => $e->getTrace()
                ], 500);
            }
            return response()->json(['message' => 'Oops! Something went wrong.'], 500);
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'trace' => $e->getTrace()
                ], 500);
            }
            return response()->json("Oops! Something went wrong.", 500);
        }
    }

    /**
     * Delete organization user
     *
     * @param integer $userId
     * @return \Illuminate\Http\JsonResponse
     */
    public function organizationUserDelete($userId)
    {
        try {
            $this->userService->organizationUserDelete($userId);
            return response()->json(["message" => "User deleted successfully."]);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\PDOException $e) {
            \Illuminate\Support\Facades\DB::rollBack();
            if (config('app.debug')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'trace' => $e->getTrace()
                ], 500);
            }
            return response()->json(['message' => 'Oops! Something went wrong.'], 500);
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'trace' => $e->getTrace()
                ], 500);
            }
            return response()->json("Oops! Something went wrong.", 500);
        }
    }

    /**
     * Get data needed for user update
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function edit()
    {
        try {
            return response()->json($this->userService->getEditData());
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }
    }

    /**
     * Update user details
     *
     * @param UpdateUserFormRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(UpdateUserFormRequest $request)
    {
        try {
            $this->userService->update($request->all());
            return response()->json([
                "message" => "User details updated successfully."
            ]);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }
    }

    /**
     * Reset user password
     *
     * @param PasswordResetFormRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function passwordReset(PasswordResetFormRequest $request)
    {
        try {
            $this->userService->passwordReset($request->all());
            return response()->json([
                "message" => "Password updated successfully."
            ]);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }
    }

    public function userInfo()
    {
      try {
        if (request()->get('owner') == 'true') {
          $User = User::where('id',request()->get('_current_user')->id)->first();
          $UserInfo = null;
          if($User){
            //$UserInfo[0] = $User;
            $Organization = Organization::getOrganizationByUserId($User->id,request()->get('_current_user')->current_organization_id);
            //$UserInfo[1] = $Organization[0];
            //$UserInfo[2] = $Organization[0]->organizations->organization_type;
            $UserInfo = array(
              'token' => $User->confirm_token,
              'email' => $User->email,
              'phone' => $User->phone,
              'username' => str_replace(' ', '_', strtolower($User->name)),
              //'password' => 'seebiz123',
              'business_name' => '',
              'zip' => '',
              'fullAddress' => '',
              'type' => '',
              'country_id' => '',
              'city' => '',
              'province' => '',
              'country' => '',
              'address' => ''
            );
            if($Organization){
              if($Organization['organizations'][0]){
                $currentOrg = $Organization['organizations'][0]->organizations;
                $location = "";
                if($currentOrg->company_street){
                  $location = $currentOrg->company_street;
                }
                if($currentOrg->company_city){
                  if($location == ""){
                    $location = $currentOrg->company_city;
                  }else{
                    $location = $location.", ".$currentOrg->company_city;
                  }
                }
                if($currentOrg->company_province){
                  if($location == ""){
                    $location = $currentOrg->company_province;
                  }else{
                    $location = $location.", ".$currentOrg->company_province;
                  }
                }
                if($currentOrg->country->country_name){
                  if($location == ""){
                    $location = $currentOrg->country->country_name;
                  }else{
                    $location = $location.", ".$currentOrg->country->country_name;
                  }
                }


                $UserInfo['business_name'] = ($currentOrg->name) ? $currentOrg->name : $UserInfo['username'];
                $UserInfo['zip'] = $currentOrg->company_postal_code;
                $UserInfo['fullAddress'] = $location;
                //$UserInfo['type'] = $currentOrg->organization_type->label;
                $UserInfo['country_id'] = $currentOrg->country_id;
                $UserInfo['city'] = $currentOrg->company_city;
                $UserInfo['province'] = $currentOrg->company_province;
                $UserInfo['country'] = $currentOrg->country->country_name;
                $UserInfo['address'] = array(
                                          'state' => $currentOrg->country->country_code,
                                          'street' => $currentOrg->company_street,
                                          'zip' => $currentOrg->company_postal_code,
                                          'city' => $currentOrg->company_city,
                                          'country' => $currentOrg->country->country_name
                                        );
              }
            }
          }
          return response()->json($UserInfo);
        }
      } catch (HttpException $e) {
        return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
      } catch (Exception $e) {
        if (config('app.debug')) {
          return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
        }
        return response()->json(["message" => "Oops! Something went wrong."], 500);
      }
    }

    public function checkUsersLimit ($type)
    {
        $status = $this->checkLimitService->checkLimit('organization_user', $type);
        return $status;
    }
    /**
     * User mark as active
     *
     * @param integer $userId
     * @return JsonResponse
     */
    public function markAsActive($userId)
    {
        try {
//            $status = $this->checkUsersLimit('active');
            $status['status'] = true;
            if($status['status']) {
                $organizationId = request()->_current_user->current_organization_id;
                $organizationUser = OrganizationUser::where(['user_id' => $userId, 'organization_id' => $organizationId])->first();
                if ($organizationUser && $organizationUser->status == 1) {
                    return response()->json(["message" => "User Already active"], 400);
                }
                return response()->json([
                    $this->userService->markAsActiveOrInactive((int)$userId, 'active'),
                    "message" => "User activated successfully"]);
            } else {
                return response()->json($status, 400);
            }
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    /**
     * Contact mark as inactive
     *
     * @param integer $userId
     * @return JsonResponse
     */
    public function markAsInactive($userId)
    {
        try {
            $organizationId = request()->_current_user->current_organization_id;
            $organizationUser = OrganizationUser::where(['user_id'=>$userId, 'organization_id'=>$organizationId])->first();
            if($organizationUser && $organizationUser->status == 0){
                return response()->json(["message" => "User Already inactive"],400);
            }
            return response()->json([
                $this->userService->markAsActiveOrInactive((int)$userId, 'inactive'),
                "message" => "User inactived successfully"]);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }
}
