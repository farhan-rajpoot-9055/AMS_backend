<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\Organization\OrganizationCreateRequest;
use App\Http\Requests\Organization\OrganizationLogoUpdateRequest;
use App\Models\Modules\GeneralModules;
use App\Models\Organization\Organization;
use App\Services\OrganizationService;
use App\Services\Role\RoleService;
use App\Traits\ModulesTrait;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use PDOException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use App\Models\DeploymentTime;

class OrganizationController extends Controller
{
    protected $organizationService;
    private $roleService;

    /**
     * OrganizationController constructor
     */
    public function __construct()
    {
        $this->organizationService = new OrganizationService;
        $this->roleService = new RoleService();
    }

    /**
     * get data for organization create
     * api: get/ organization/create
     *
     * @return JsonResponse
     */
    public function create()
    {
        try {
            return response()->json($this->organizationService->getCreateData());
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }
    }

    /**
     * Create new organization
     * api: POST/ organization
     *
     * @param OrganizationCreateRequest $request
     * @return JsonResponse
     */
    public function store(OrganizationCreateRequest $request)
    {


        $data = $request->all();
//        if(isset($data['primary_contact_email']) && $data['primary_contact_email'] != ''){
//            $domain = explode("@",$data['primary_contact_email']);
//            if(!checkdnsrr($domain[1],"MX")) {
//                return response()->json(['message' => 'Contact Email Address Invalid.'], 400);
//            }
//        }
        try {
            return response()->json(["message" => "Organization created successfully.", "data" => $this->organizationService->store($request->all())]);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (PDOException $e) {
            DB::rollBack();
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        } catch (Exception $e) {
            DB::rollBack();
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }

    }


    /**
     * get organization details
     * api: get/ organization/{id}
     *
     * @return JsonResponse
     */
    public function show($id)
    {

        try {
            return response()->json($this->organizationService->show($id));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }
    }

    /**
     * get data for organization data
     *
     * @param integer $organization_id
     * @return JsonResponse
     */
    public function edit($organization_id)
    {
        try {
            return response()->json($this->organizationService->getEditData($organization_id));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }
    }

    /**
     * Organization update
     * api: PUT/ organization/{id}
     *
     * @param OrganizationCreateRequest $request
     * @param integer $id organization ID
     * @return JsonResponse
     */
    public function update(OrganizationCreateRequest $request, $id)
    {
        try {
            $this->organizationService->update($request->all(), $id);
            return response()->json(["message" => "Organization updated successfully.",
            "data"=>$this->organizationService->update($request->all(), $id)
        ]);

        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (PDOException $e) {
            DB::rollBack();
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }

    }

    public function organizationProfile()
    {
        $organizationId = request()->get('_current_user')->current_organization_id;
        $profile = DB::table('organizations')
            ->join('currencies', 'organizations.base_currency_id', '=', 'currencies.id')
            ->select('organizations.*', 'currencies.name as base_currency_name')
            ->where('organizations.id', $organizationId)
            ->first();
        $profile->organization_type_name = $this->getSingleOrganizationType($profile->organization_type_id)->label;
        return response()->json($profile);
    }
    
    public function imsOrganizations()
    {
        try {
            return response()->json($this->organizationService->imsOrganizations());

        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (PDOException $e) {
            DB::rollBack();
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }
    }

    public function shareSpecificOrganizations( Request $request)
    {
        try {
            return response()->json($this->organizationService->shareSpecificOrganizations($request->org));

        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (PDOException $e) {
            DB::rollBack();
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }
    }

    /**
     * Update data for organization platform Type
     * api: post/ ims/share_all
     *
     * @return JsonResponse
     */
    public function shareAllOrganizations()
    {
        try {
            return response()->json($this->organizationService->shareAllOrganizations());
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }
    }

    /**
     * Update data for organization platform Type
     * api: post/ ims/share_all
     *
     * @return JsonResponse
     */
    public function unshareAllOrganizations()
    {
        try {
            return response()->json($this->organizationService->unshareAllOrganizations());
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }
    }

    /**
     * Update data for organization platform Type
     * api: post/ ims/share_all
     *
     * @return JsonResponse
     */
    public function shareOrganization($organizationId)
    {
        try {
            return response()->json($this->organizationService->shareOrganization($organizationId));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }
    }

    /**
     * update organization logo
     *
     * @param integer $id
     * @param OrganizationLogoUpdateRequest $request
     * @return JsonResponse
     */
    public function updateLogo($id, OrganizationLogoUpdateRequest $request)
    {
        try {
            $organization = $this->organizationService->updateOrganizationLogo($request->all(), $id);
            return response()->json(["message" => "Organization logo updated successfully.", "data" => $organization]);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('  app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }
    }

    /**
     * remove organization logo
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function removeLogo($id)
    {
        try {
            $this->organizationService->removeOrganizationLogo($id);
            return response()->json(["message" => "Organization logo removed successfully."]);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('  app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }
        // $org = Organization::find( $id );
        // if( $org->organizationLogo ) {
        //     Storage::disk( 's3' )->delete( $org->logo );
        // }
        // return Organization::where('id', $id)->update([
        //     'logo' => null
        // ]);
    }

    /**
     * current user organization list
     * api: get/ organization/my_organizations
     *
     * @return JsonResponse
     */
    public function myOrganizations()
    {
        try {
            // cannot find the purpose of this so comment this code on 04-Jan-2023
            /*if (request()->get('owner') == 'true') {
                return response()->json(Organization::getUserOrganizations(request()->get('_current_user')->id,request()->get('_current_user')->current_organization_id, true));
            }*/
            $userId = null;
            if(!empty(request()->get('_current_user')->id)){
                $userId = request()->get('_current_user')->id;
            }
            $orgId = null;
            if(!empty(request()->get('_current_user')->current_organization_id)){
                $orgId = request()->get('_current_user')->current_organization_id;
            }
            $data = Organization::getUserOrganizations($userId,$orgId);
            $data['general_modules'] =  GeneralModules::where('active',1);
            if(config('constants.SHOW_OLD_ACCOUNTS')){
                $data['general_modules']->where('slug', '!=', 'accounts');
            }
            $data['general_modules'] = $data['general_modules']->get();
            //above where clause is only used in bugfix branch when we switch in accounts branch we will remove this clause
            $data['module_permission_status'] = config('app.module_permission');
            return response()->json($data);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }
    }

    /**
     * set default organization
     * api: get/ organization/set_default/{id}
     *
     * @return JsonResponse
     */
    public function organizationDefault($org_id)
    {
        try {
            $this->organizationService->setOrganizationDefault($org_id);
            return response()->json(["message" => "Organization set default successfully."]);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }
    }

    /**
     * set organization basic package
     * api: get/ organization/setOrganizationBasicPackage
     *
     * @return JsonResponse
     */
    public function setOrganizationBasicPackage()
    {
        try {
            return response()->json($this->organizationService->setOrganizationBasicPackage());
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }
    }

    public function deploymentTime(Request $request){
        try {
            return response()->json($this->organizationService->deploymentTime($request));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }
    }

    public function deploymentTimeLog(){
        try {
            $this->organizationService->deploymentTimeLog();
            return response()->json(['message' => 'success']);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }
    }
}
