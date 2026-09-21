<?php

namespace App\Services;

use App\Models\Account\Account;
use App\Models\Account\AdminAccount;
use App\Models\Account\IndustryBusinessStructurePivot;
use App\Models\Account\OrganizationAccountsMappingPivot;
use App\Mail\DeploymentTimeLogMail;
use App\Models\Authentication;
use App\Models\BusinessType;
use App\Models\Country;
use App\Models\Currency\Currency;
use App\Models\Currency\GlobalCurrency;
use App\Models\DeploymentTime;
use App\Models\FiscalYear;
use App\Models\ImsOrganizationModulesInBooks;
use App\Models\Invoice\InvoiceTerm;
use App\Models\Item\ItemUnit;
use App\Models\Modules\GeneralModules;
use App\Models\Modules\ModulesPermissions;
use App\Models\NumberPreference;
use App\Models\Organization\DefaultUserOrganization;
use App\Models\Organization\Organization;
use App\Models\Organization\OrganizationPlatform;
use App\Models\Organization\OrganizationType;
use App\Models\Organization\OrganizationUser;
use App\Models\PackagePlan\PackagePlan;
use App\Models\PaymentMode;
use App\Models\PDFTemplate\OrganizationPdfTemplate;
use App\Models\Preference;
use App\Models\User;
use App\Services\Account\AccountGroupService;
use App\Services\Account\AccountService;
use App\Services\Invoice\InvoiceTermService;
use App\Services\Modules\ModulesPermissionsService;
use App\Services\PackagePlan\AssignOperatorService;
use App\Services\PackagePlan\OrganizationPackagePlanHistoryService;
use App\Services\PackagePlan\OrganizationPackagePlanService;
use App\Traits\ModulesTrait;
use App\Traits\OrganizationTrait;
use App\Traits\PreferenceTrait;
use DB;
use Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

// use Seebiz\SummaryFieldsEnhancer\SummaryFieldsEnhancer as SummaryFields;

class OrganizationService
{
    use PreferenceTrait;
    use OrganizationTrait;
    use ModulesTrait;

    private $organization;
    protected $invoiceTermService;
    private $warehouseService;
    private $organizationPackagePlanService;
    private $organizationPackagePlanHistoryService;
    private $activityLogService;
    private $assignOperatorService;
    private $accountService;
    private $accountGroupService;

    public function __construct()
    {
        $this->organization = new Organization();
        $this->invoiceTermService = new InvoiceTermService;
        $this->warehouseService = new WarehouseService();
        $this->organizationPackagePlanService = new OrganizationPackagePlanService();
        $this->organizationPackagePlanHistoryService = new OrganizationPackagePlanHistoryService();
        $this->activityLogService = new ActivityLogService();
        $this->assignOperatorService = new AssignOperatorService();
        $this->accountService = new AccountService();
        $this->accountGroupService = new AccountGroupService();

    }

    /**
     * organization details
     *
     * @param integer $id
     * @return object
     */
    public function show($id)
    {
        $authUser = Auth::user();
        $oldOrganizationId = $authUser->current_organization_id;
        $this->organization = Organization::where('id', $id)->with([
            'getCurrency:id,name,currency_code,symbol',
            'getType',
            'fiscalYear',
            'country'
        ])->find($id);
        if (!$this->organization) {
            abort(404, "Organization not found.");
        } else {
            $organizationUser = OrganizationUser::where(['user_id' => $authUser->id, 'organization_id' => $id, 'status' => 1])->first();
            if (!$organizationUser) {
                abort(404, "Access Denied");
            }
        }
        if ($authUser->current_organization_id !== $id) {
            $this->activityLogService->store('Switch Organization',
                'viewed',
                $this->organization->id,
                'organization',
                'Switch Organization from ' . $oldOrganizationId . ' to ' . $this->organization->id,
                'Organization');
        }
        //return is_llc response in string( 1 = "yes" ,2 = "no" , 3 = "not_sure" otherwise null)
        $this->organization->is_llc = $this->setIsLlcValue($this->organization->is_llc);
        $this->organization->dashboard_preferences = with(new PreferenceService())->getDashboardPreference()->preferences;
        $this->organization->internet_connectivity_preference = with(new PreferenceService())->getInternetConnectivityPreference()->preferences;
        return $this->organization;
    }

    /**
     * get organization create data
     *
     * @return array
     */
    public function getCreateData()
    {
        $organization_type_list = OrganizationType::where('label', '!=', 'Other')->orderBy('label')->get();
        $org_type = [
            'id' => 69,
            'label' => 'Other'
        ];
        $organization_type_list[] = $org_type;
        return ([
            'organization_type_list' => $organization_type_list,
            'fiscal_year_list' => FiscalYear::select(DB::raw('(fiscal_year) AS label'), 'id', 'fiscal_year')->get(),
            'currency_list' => GlobalCurrency::select(DB::raw('(name) AS label'), 'id', 'name', 'currency_code', 'symbol', 'exchange_rate', 'created_at', 'updated_at', 'deleted_at')->orderBy('currency_code', 'asc')->get(),
            //'currency_list' => GlobalCurrency::where(['currency_code'=>'USD'])->get(),
            'country_list' => Country::where('is_active', 1)->select(DB::raw('(country_name) AS label'), 'id', 'country_code', 'country_name', 'is_active')->get(),
            'business_type' => BusinessType::where('is_active', 1)->select( '*', DB::raw('(name) AS label'))->get()
        ]);
    }

    /**
     * get ims organization data
     *
     * @param integer $userId
     * @return array
     */
    public function imsOrganizations()
    {
        $userId = Auth::user()->id;
        $orgainzations = Organization::where('owner_id',$userId)
            ->whereJsonContains('platform_type',config('app.ims'))
//            ->whereRaw('not json_contains(platform_type, \'["books_deleted"]\')')
            ->where('is_active',1)
            ->get();
        foreach ($orgainzations as $index => $orgainzation){
            $decode_arr = $orgainzation->platform_type;
            $orgainzation->platform_type = $decode_arr;
        }
        $modules_permissions = GeneralModules::select(DB::raw('(name) AS label'),'id','name','slug', 'status','active','module_type','platform_type')
            ->where(['active'=>1]);
        if(config('constants.SHOW_OLD_ACCOUNTS')){
            $modules_permissions->where('slug', '!=', 'accounts');
        }
        $modules_permissions = $modules_permissions->get();
        //above where clause is only used in bugfix branch when we switch in accounts branch we will remove this clause
        return ([
            'ims_organizations' => $orgainzations,
            'general_modules' => $modules_permissions
        ]);

    }

    /**
     * share specific ims organization
     *
     * @param integer $userId
     * @return array
     */
    public function shareSpecificOrganizations($data)
    {

        $organizationIds = $data;
        $userId = Auth::user()->id;
        $organizations = DB::table('organizations')->whereIn('id',$organizationIds)->get();
        $organizationUsers = DB::table('organization_user')->whereIn('organization_id',$organizationIds)->get();
        DB::beginTransaction();
        foreach($organizations as $organization){
            $update_organization = DB::table('organizations')
                ->where('id', $organization->id)
                ->update(["platform_type" => config('app.sharedImsBooks')]); //["ims","books"]

            $decode_arr = json_decode_platform_type($organization->platform_type);
            $organization->platform_type = "ims,books";
            $this->createDefaultPreference($userId, $organization->id);
        }

        foreach($organizationUsers as $organizationUser){
            $update_organizationUsers = DB::table('organization_user')
                ->where('organization_id', $organizationUser->organization_id)
                ->update(["platform_type" =>  config('app.sharedImsBooks')]);

        }


        DB::commit();
        return $organizations;

    }

    /**
     * share ims organizations to Books
     *
     * @param integer $userId
     * @return array
     */
    public function shareAllOrganizations()
    {
        $userId = Auth::user()->id;
        $organizations = DB::table('organizations')->where('owner_id',$userId)->whereJsonContains('platform_type',config('app.ims'))->get();
        $organizationUsers = DB::table('organization_user')->where('user_id',$userId)->whereJsonContains('platform_type',config('app.ims'))->get();
        if (!$organizations) {
            abort(404, 'Organization not exist.');
        }
        foreach($organizations as $organization){
            $update_organization = DB::table('organizations')
                ->where('id', $organization->id)
                ->update(["platform_type" => config('app.sharedImsBooks')]); //["ims","books"]

            $decode_arr = json_decode_platform_type($organization->platform_type);
            $organization->platform_type = "ims,books";
        }
        foreach($organizationUsers as $organizationUser){
            $update_organizationUsers = DB::table('organization_user')
                ->where('organization_id', $organizationUser->organization_id)
                ->update(["platform_type" => config('app.sharedImsBooks')]); //["ims","books"]

        }

        return $organizations;

    }

    /**
     * share ims organizations to Books
     *
     * @param integer $userId
     * @return array
     */
    public function unshareAllOrganizations()
    {
        $userId = Auth::user()->id;
        $organizations = DB::table('organizations')->where('owner_id',$userId)->whereJsonContains('platform_type',config('app.ims'))->get();
        $organizationUsers = DB::table('organization_user')->where('user_id',$userId)->whereJsonContains('platform_type',config('app.ims'))->get();
        if (!$organizations) {
            abort(404, 'Organization not exist.');
        }
        foreach($organizations as $organization){
            $update_organization = DB::table('organizations')
                ->where('id', $organization->id)
                ->update(["platform_type" => config('app.jsonIms')]);  // ["ims"]

            $decode_arr = json_decode_platform_type($organization->platform_type);
            $organization->platform_type = config('app.ims');
        }
        foreach($organizationUsers as $organizationUser){
            $update_organizationUsers = DB::table('organization_user')
                ->where('organization_id', $organizationUser->organization_id)
                ->update(["platform_type" => config('app.jsonIms')]);  // ["ims"]

        }

        return $organizations;

    }

    /**
     * share ims organizations to Books
     *
     * @param integer $userId
     * @return array
     */
    public function shareOrganization($organizationId)
    {
        $userId = Auth::user()->id;
        $organization = DB::table('organizations')->where('owner_id',$userId)
        ->where('id', $organizationId)
        ->whereJsonContains('platform_type',config('app.ims')) //ims
        ->first();

        $organizationUser = DB::table('organization_user')->where('user_id',$userId)
        ->where('organization_id', $organizationId)
        ->whereJsonContains('platform_type',config('app.ims')) //ims
        ->first();

        if (!$organization) {
            abort(404, 'Organization not exist.');
        }

        if(in_array("books_deleted", json_decode($organization->platform_type))) {
            abort(404, 'Organization cannot be shared again.');
        }

        DB::beginTransaction();

        $update_organization = DB::table('organizations')
        ->where('id', $organization->id)->update([
            "platform_type" => config('app.sharedImsBooks'), //["ims","books"]
        ]);

        $decode_arr = json_decode_platform_type($organization->platform_type);
            $organization->platform_type = "ims,books";

        $update_organizationUsers = DB::table('organization_user')
                ->where('organization_id', $organizationUser->organization_id)->update([
            "platform_type" => config('app.sharedImsBooks'), //["ims","books"]
        ]);
//        $default = DefaultUserOrganization::create([
//            'default_organization_id' => $organizationId,
//            'user_id' => request()->get('_current_user')->id,
//            'platform_type' =>  config('app.sharedImsBooks') //["ims","books"]
//        ]);
        DB::commit();
        return $organization;

    }

    /**
     * get organization edit data
     *
     * @param integer $organizationId
     * @return array
     */
    public function getEditData($organizationId)
    {
        $authUser = Auth::user();
        $findOrg = false;
        foreach ($authUser->organizations as $org) {
            if ($org->organization_id == $organizationId) {
                $findOrg = true;
                break;
            } else {
                continue;
            }
        }
        if ($findOrg == false) {
            abort(422, "You can not edit this organization.");
        }
        $this->organization = Organization::where('id', $organizationId)->first();
        if (!$this->organization) {
            abort(404, 'Organization not exist.');
        }
        $organization_type_list = OrganizationType::where('label', '!=', 'Other')->orderBy('label')->get();
        $org_type = [
            'id' => 69,
            'label' => 'Other'
        ];
        $organization_type_list[] = $org_type;
        //return is_llc response in string( 1 = "yes" ,2 = "no" , 3 = "not_sure" otherwise null)
        $this->organization->is_llc = $this->setIsLlcValue($this->organization->is_llc);

        $currency = Currency::where('id',$this->organization->base_currency_id)->where('organization_id',$organizationId)->first();
        $currencyCode = GlobalCurrency::where('currency_code',$currency->currency_code)->first();
        $this->organization->global_currency_id = $currencyCode->id;

        return ([
            'organization' => $this->organization,
            'organization_type_list' => $organization_type_list,
            'fiscal_year_list' => FiscalYear::all(),
            'currency_list' => Currency::where('organization_id', $organizationId)->get(),
            'business_type' => BusinessType::all(),
            'country_list' => Country::where('is_active', 1)->get(),
            'all_currencies' => GlobalCurrency::orderBy('currency_code', 'asc')->get(),
            'disabled_currency' => !Organization::getCurrencyEditable($organizationId)
        ]);
    }


    /**
     * handle organization logo
     *
     * @param $logo
     * @param $authId
     * @param $organizationName
     * @param $organizationId
     * @return string
     */
    private function handleOrganizationLogo($logo, $authId, $organizationName,$organizationId)
    {
        if ($logo) {
            $fileName = strtolower(preg_replace("/[^a-zA-Z]/", "", $organizationName) . '-' . request()->get('_current_user')->id);
            $filePath = 'organization-image/' . request()->get('_current_user')->id . '/' . $fileName . '.'
                . strtolower($logo->getClientOriginalExtension());
//            dd($fileName ." ".$filePath);
            $diskName = GetDiskNameByPlatformTypeById($organizationId);
//            $storage = Storage::disk('s3')->put($filePath, mb_convert_encoding(file_get_contents($logo), 'UTF-8', 'UTF-8'),'public' ,'application/'.strtolower($logo->getClientOriginalExtension()));
            $storage = Storage::disk($diskName)->put($filePath, file_get_contents($logo), 'public', 'application/' . strtolower($logo->getClientOriginalExtension()));
            //$storage = Storage::disk('s3')->put($filePath, file_get_contents($logo) ,'public' ,'application/'.strtolower($logo->getClientOriginalExtension()));
            if ($storage) {
                return $filePath;
            }
            return null;
        }
        return null;
    }

    /**
     * insert organization data
     *
     * @param array $data
     * @return object
     */
    public function store($data)
    {
        $authUser = Auth::user();
        //$slug = isset($data['package_id']) ? $data['package_id'] : 'free-package';
        // when user create 1st organization , it's package plan will be trial package plan
        // if user select any package from wordpress website, that monthly package is set for trial except free-package
        // other wise trial package will be activated which package is set for trial
        $total_organizations = Organization::where(['owner_id' => $authUser->id])->count();
        $visit_package_plan_page = 0;
        // if user's first organization then assign operator to user.
        $assign_operator = false;

        if ($total_organizations > 0) {
            $package = PackagePlan::where('slug', '=', 'free-package')->first();
            $trial = 'regular';
        } else {
            $slug = (isset($data['package_id']) && $data['package_id']) ? $data['package_id'] : '';
            if ($slug && $slug != 'free-package') {
                $monthlySlug = explode("-yearly", $slug);
                $package = PackagePlan::where('slug', $monthlySlug[0])->first();
            } else {
                $package = PackagePlan::where('trial_package', 1)->first();
            }
            $trial = 'trial_package';
            $visit_package_plan_page = 1;
            $assign_operator = true;
        }
        // check organization_type_id here. if given that id will be saved otherwise find other in db and save that id in "organization_type_id".
        if(isset($data['organization_type_id']) && $data['organization_type_id'] && $data['organization_type_id'] != 'null'){
            $organizationTypeId = $data['organization_type_id'] ;
        }else {
            $organizationTypeId = OrganizationType::where('label','Other')->first()->id;
        }
        //check value of is_llc field
        $is_llc = $this->checkIsLlcValue(isset($data['is_llc']) ? $data['is_llc'] : null );
        //check is_legal_business checkbox
        $legalName = null;
        if( isset($data['is_legal_business']) && $data['is_legal_business'] == true){
            $legalName = $data['name'];
        }else{
            $legalName = isset($data['legal_name']) ? $data['legal_name'] : null;
        }
        DB::beginTransaction();
        $this->organization = Organization::create([
            "name" => isset($data['name']) ? $data['name'] : null,
            //"logo" => null,
            "organization_type_id" => $organizationTypeId,
            "company_street" => isset($data['company_street']) ? $data['company_street'] : null,
            "company_province" => isset($data['company_province']) ? $data['company_province'] : null,
            "company_postal_code" => isset($data['company_postal_code']) ? $data['company_postal_code'] : null,
            "company_city" => isset($data['company_city']) ? $data['company_city'] : null,
            "country_id" => isset($data['country_id']) ? $data['country_id'] : null,
            "company_website" => isset($data['company_website']) ? $data['company_website'] : null,
            "primary_contact_name" => isset($data['primary_contact_name']) ? $data['primary_contact_name'] : null,
            "primary_contact_email" => isset($data['primary_contact_email']) ? $data['primary_contact_email'] : "",
            // "inventory_start_date" => isset($data['inventory_start_date']) ? convertTimeToUtcZone($data['inventory_start_date'], $data['time_zone']) : null,
            "inventory_start_date" => date('Y-m-d H:i:s'),
            "fiscal_year_id" => isset($data['fiscal_year_id']) ? $data['fiscal_year_id'] : null,
            "time_zone" => isset($data['time_zone']) ? $data['time_zone'] : null,
            "owner_id" => $authUser->id,
            "phone" => isset($data['phone']) ? $data['phone'] : null,
            'is_active' => isset($data['is_active']) ? $data['is_active'] : 1,
            //"date_format" => isset($data['date_format']) ? $data['date_format'] : null,
            "date_format" => 'long6',  // 29-Aug-2018 - currently organization create from books plateform, it's format is medium2 for version1. in version2 books and ims has their own settings.
            "date_separator" => (isset($data['date_separator']) && $data['date_separator']) ? $data['date_separator'] : '/', // 29-Aug-2018 data separator for medium2 is /
            "license_no" => isset($data['license_no']) ? $data['license_no'] : '',
            "is_default" => isset($data['is_default']) ? $data['is_default'] : 0,
            'platform_type' => config('app.platform_type'),
            'is_llc' => isset($is_llc) ? $is_llc : null,
            'llc_type' => isset($data['business_type']) ? $data['business_type'] : null,
            'created_by_platform' => config('app.platform_type'),
            "legal_name" => $legalName,
            "number_type" => isset($data['number_type']) ? $data['number_type'] : 1,
            "number_value" => isset($data['number_value']) ? $data['number_value'] : null,
            'tax_form' => isset($data['tax_form']) ? $data['tax_form'] : null,
            "company_email" => isset($data['company_email']) ? $data['company_email'] : null,
            "language" => isset($data['language']) ? $data['language'] : null,
            "company_street_2" => isset($data['company_street_2']) ? $data['company_street_2'] : null,
            "company_address" => isset($data['company_address']) ? $data['company_address'] : null,
            "customer_address" => isset($data['customer_address']) ? $data['customer_address'] : null,
            "legal_address" => isset($data['legal_address']) ? $data['legal_address'] : null,
            "mapped_account_status" => true
        ]);

        if(isset($data['logo']) && $data['logo'] != null ){
            Organization::find($this->organization->id)->update([
                'logo' => $this->handleOrganizationLogo(isset($data['logo']) ? $data['logo'] : null, Auth::user()->id, $data['name'],$this->organization->id)
            ]);
        }
        /*$total_access = count($authUser->organizations);
        $total_created = array();
        foreach ($authUser->organizations as $organization) {
            if ($organization->role_id == 1) {
                $total_created[] = $organization;
            }
        }*/
        //$total_final_created = count($total_created);
        //SummaryFields::addOrganization($authUser->id, $this->organization->id, $total_final_created+1, $total_access+1);

        $createCurrency = $this->createDefaultCurrency(
            GlobalCurrency::find($data['base_currency_id']),
            $authUser->id,
            $this->organization->id
        );
//        return ($this->organization->id);
        $warehouse = $this->warehouseService->store([
            'name' => $data['name'],
            'address' => isset($data['company_street']) ? $data['company_street'] : null,
            'city' => isset($data['company_city']) ? $data['company_city'] : null,
            'state' => isset($data['company_province']) ? $data['company_province'] : null,
            'country_id' => isset($data['country_id']) ? $data['country_id'] : null,
            'zip_code' => isset($data['company_postal_code']) ? $data['company_postal_code'] : null,
            'phone' => $data['phone'],
            'email' => isset($data['primary_contact_email']) ? $data['primary_contact_email'] : null,
            'organization_id' => $this->organization->id,
            'created_by' => $authUser->id,
        ]);

        $this->updateUser($authUser->id, $this->organization->phone);
        $this->addPrimaryWarehouseToOrganization($warehouse->id, $this->organization->id);
        $this->addBaseCurrencyToOrganization($createCurrency->id, $this->organization->id);
//        only for books
        $this->createDefaultInvoiceTerms($authUser->id, $this->organization->id);
        //$this->createDefaultAccountGroup($authUser->id, $this->organization->id);
        //$this->createDefaultAccount($authUser->id, $this->organization->id);
        $this->createDefaultPreference($authUser->id, $this->organization->id);
        $this->createDefaultNumberPreference($authUser->id, $this->organization->id);
        $this->createDefaultItemUnits($authUser->id, $this->organization->id);
//        for books only
//        $this->createDefaultPaymentMethods($authUser->id, $this->organization->id);
        $this->createOrganizationUser($authUser->id, $this->organization->id);
        $this->createOrganizationPlatform($authUser->id, $this->organization->id);
        $generalData = GeneralModules::where('active',1)->whereJsonContains('platform_type', config('app.platformtype_name'));
        if(config('constants.SHOW_OLD_ACCOUNTS')){
            $generalData->where('slug', '!=', 'accounts');
        }
        $generalData = $generalData->get();
        with(new ModulesPermissionsService())->storeModulesPermissions($authUser->id, $this->organization->id,$generalData, true);
        $this->organizationPackagePlanService->store($this->organization->id,$authUser->id,$package, $trial, $visit_package_plan_page);
        $this->organization->visit_package_plan_page = $visit_package_plan_page;
//        if($assign_operator){
//            $this->assignOperatorService->assignOperator($authUser,$this->organization, $package);
//        }
        if(config('constants.SHOW_OLD_ACCOUNTS') == true){
            $this->createDefaultAccountGroup($authUser->id, $this->organization->id);
            $this->createDefaultAccount($authUser->id, $this->organization->id);
        }else{
            // assign admin accounts here
            $this->assignAccountsToOrganization($authUser->id, $this->organization, $createCurrency->id);
        }
        $this->organization->is_llc = $this->setIsLlcValue($this->organization->is_llc);
        OrganizationPdfTemplate::CreatePdfPreference($this->organization->id);
        DB::commit();
        return $this->organization;
    }

    /**
     * organization update
     *
     * @param array $data
     * @param integer $id
     * @return boolean
     */
    public function update($data, $id)
    {
        $userId = request()->get('_current_user')->id;
        // check user role here
        $orgUser = OrganizationUser::with('role')->where(['user_id' => $userId, 'organization_id' => $id])->first();
        if(!$orgUser){
            abort(422,'You are not authorized to update the organization.');
        }
        if($orgUser->role->name !== 'Super Admin'){
            abort(422,'You are not authorized to update the organization.');
        }
        $this->organization = Organization::where('id', $id)->first();
        if (!$this->organization) {
            abort(404, 'Organization not exist.');
        }
       /*if($this->organization['platform_type'] == "ims,books"){
           abort(422, 'Shared Organization cannot be updated.');
       }*/
        /*if ($this->organization->base_currency_id != $data['base_currency_id']) {
            //$currencyExist = Currency::where('organization_id', $id)->where('id', $data['base_currency_id'])->first();
            $currencyExist = GlobalCurrency::where('id', $data['base_currency_id'])->first();
            if (!Organization::getCurrencyEditable($id)) {
                abort(422, "Base currency can not be changed when there are transactions.");
            }
            if (!$currencyExist) {
                abort(422, "Currency does not exist.");
            }
        }*/
         if (isset($data['logo']) && $data['logo'] != $this->organization->logo) {
             $this->removeOrganizationLogo($id);
             $data['logo'] = $this->handleOrganizationLogo(isset($data['logo']) ? $data['logo'] : null, Auth::user()->id, $data['name'],$id);
         } else {
             $data['logo'] = $this->organization->logo;
         }
        // if ($this->organization->base_currency_id != $data['base_currency_id']) {
        //     $updateOrgCurrency = $this->updateOrganizationCurrency($data['base_currency_id'], $id);
        // } else {
        //     $updateOrgCurrency = $data['base_currency_id'];
        // }
        if ($data['currency_updated'] == true) {
            $updateOrgCurrency = $this->updateOrganizationCurrency($data['base_currency_id'], $id);
            $this->organization->update([
                'base_currency_id' =>  $updateOrgCurrency,
            ]);
        }

        $is_logo_deleted = json_decode($data['is_logo_deleted']);
        if ($is_logo_deleted) {
            $this->removeOrganizationLogo($id);
            $data['logo'] = null;
        }
         //check value of is_llc field
        $is_llc = $this->checkIsLlcValue(isset($data['is_llc']) ? $data['is_llc'] : null );
        //check is_legal_business checkbox
        $legalName = null;
        if( isset($data['is_legal_business']) && $data['is_legal_business'] == true){
            $legalName = $data['name'];
        }else{
            $legalName = isset($data['legal_name']) ? $data['legal_name'] : null;
        }
        $this->organization->update([
            "name" => isset($data['name']) ? $data['name'] : null,
            "logo" => $data['logo'],
            // "logo" => $this->handleOrganizationLogo(isset($data['logo']) ? $data['logo'] : null, Auth::user()->id),
            //"base_currency_id" => $data['base_currency_id'],
            "base_currency_id" => $updateOrgCurrency,
            "organization_type_id" => (isset($data['organization_type_id']) && $data['organization_type_id'] && $data['organization_type_id'] != 'null') ? $data['organization_type_id'] : 69,
            "company_street" => isset($data['company_street']) ? $data['company_street'] : null,
            "company_province" => isset($data['company_province']) ? $data['company_province'] : null,
            "company_postal_code" => isset($data['company_postal_code']) ? $data['company_postal_code'] : null,
            "company_city" => isset($data['company_city']) ? $data['company_city'] : null,
            "country_id" => isset($data['country_id']) ? $data['country_id'] : null,
            "company_website" => isset($data['company_website']) ? $data['company_website'] : null,
            "primary_contact_name" => isset($data['primary_contact_name']) ? $data['primary_contact_name'] : null,
            "primary_contact_email" => isset($data['primary_contact_email']) ? $data['primary_contact_email'] : null,
            "inventory_start_date" => isset($data['inventory_start_date']) ? convertTimeToUtcZone($data['inventory_start_date'], $data['time_zone']) : null,
            "fiscal_year_id" => isset($data['fiscal_year_id']) ? $data['fiscal_year_id'] : null,
            "time_zone" => isset($data['time_zone']) ? $data['time_zone'] : null,
            'is_active' => isset($data['is_active']) ? $data['is_active'] : 1,
            "phone" => isset($data['phone']) ? $data['phone'] : null,
            "date_format" => isset($data['date_format']) ? $data['date_format'] : null,
            "date_separator" => isset($data['date_separator']) ? $data['date_separator'] : null,
            'is_llc' =>isset($is_llc) ? $is_llc : null,
            'llc_type' => isset($data['business_type']) ? $data['business_type'] : null,
            "license_no" => isset($data['license_no']) ? $data['license_no'] : '',
            "legal_name" => $legalName,
            "number_type" => isset($data['number_type']) ? $data['number_type'] : null,
            "number_value" => isset($data['number_value']) ? $data['number_value'] : null,
            'tax_form' => isset($data['tax_form']) ? $data['tax_form'] : null,
            "company_email" => isset($data['company_email']) ? $data['company_email'] : null,
            "language" => isset($data['language']) ? $data['language'] : null,
            "company_street_2" => isset($data['company_street_2']) ? $data['company_street_2'] : null,
            "company_address" => isset($data['company_address']) ? $data['company_address'] : null,
            "customer_address" => isset($data['customer_address']) ? $data['customer_address'] : null,
            "legal_address" => isset($data['legal_address']) ? $data['legal_address'] : null,
        ]);

        return $this->organization;
    }

    public function updateOrganizationCurrency($currencyId, $orgId)
    {
        $currency = GlobalCurrency::where('id', $currencyId)->first();
        $orgBaseCurrency = Currency::where('organization_id', $orgId)->first();
        if ($orgBaseCurrency) {
            $orgBaseCurrency->name = $currency->name;
            $orgBaseCurrency->currency_code = $currency->currency_code;
            $orgBaseCurrency->symbol = $currency->symbol;
            $orgBaseCurrency->exchange_rate = $currency->exchange_rate;
            $orgBaseCurrency->save();
            return $orgBaseCurrency->id;
        } else {
            $createCurrency = $this->createDefaultCurrency(
                $currency,
                Auth::user()->id,
                $orgId
            );
            return $createCurrency->id;
        }

    }

    private function addPrimaryWarehouseToOrganization($warehouseId, $organizationId)
    {
        $this->organization = Organization::where('id', $organizationId)->first();
        if (!$this->organization) {
            abort(404, 'Organization not exist.');
        }
        $organization = Organization::find($organizationId);
        $organization->update([
            'primary_warehouse_id' => $warehouseId
        ]);
    }

    /**
     * add currency id to organization
     *
     * @param int $currencyId
     * @param int $organizationId
     * @return bool
     */
    private function addBaseCurrencyToOrganization($currencyId, $organizationId)
    {
        $this->organization = Organization::where('id', $organizationId)->first();
        if (!$this->organization) {
            abort(404, 'Organization not exist.');
        }
        return Organization::where('id', $organizationId)->update([
            "base_currency_id" => $currencyId
        ]);
    }

    /**
     * create default account group
     *
     * @param integer $userId
     * @param integer $organizationId
     * @return void
     */
    private function createDefaultAccountGroup($userId, $organizationId)
    {
        return $this->orgAccountGroup($userId, $organizationId);
    }

    /**
     * create default account
     *
     * @param integer $userId
     * @param integer $organizationId
     * @return void
     */
    private function createDefaultAccount($userId, $organizationId)
    {
        return $this->orgAccount($userId, $organizationId);
    }

    /**
     * create default preference
     *
     * @param integer $userId
     * @param integer $organizationId
     * @return void
     */
    public function createDefaultPreference($userId, $organizationId)
    {
        // return $this->saveDefaultPreference($userId, $organizationId);
        $preferences = [
            $this->getDefaultSalesOrderPreferencesArray($userId, $organizationId),
            $this->getDefaultEstimatesPreferencesArray($userId, $organizationId),
            $this->getDefaultPurchaseOrderPreferencesArray($userId, $organizationId),
            $this->getDefaultDiscountPreferencesArray($userId, $organizationId),
            $this->getDefaultInvoicePreferencesArray($userId, $organizationId),
            $this->getDefaultBillPreferencesArray($userId, $organizationId),
            $this->getDefaultStockTrackingPreferencesArray($userId, $organizationId),
            $this->getDefaultPdfSettingsPreferencesArray($userId, $organizationId),
            $this->getDefaultSaleReturnPolicyPreferencesArray($userId, $organizationId),
            $this->getDefaultDashboardPreferencesArray($userId, $organizationId),
            $this->getDefaultRolesPreferencesArray($userId, $organizationId),
            $this->getDefaultInternetConnectivityPreferencesArray($userId, $organizationId),
            $this->getDefaultGeneralPreferencesArray($userId, $organizationId),
        ];

        foreach($preferences as $preference){
        Preference::create($preference);
        }
    }


    /**
     * create default number preference
     *
     * @param integer $userId
     * @param integer $organizationId
     * @return void
     */
    private function createDefaultNumberPreference($userId, $organizationId)
    {
        $preference = [
            'type' => 'sku',
            'preferences' => '{"skuFormat":"BMS","startFrom":100,"startFromLocked":0}',
            'term' => 'auto',
            'created_by' => $userId,
            'organization_id' => $organizationId
        ];
        NumberPreference::create($preference);
    }

/**
*
* Start Preferences Array
*/
    public function getDefaultSalesOrderPreferencesArray($userId, $organizationId){

        return [
            "type" => 'salesorder',
            "preferences" => '{"invoice": true, "shipment": true, "show_admin_records" : false}',
            "terms" => '',
            "created_by" => $userId,
            "organization_id" => $organizationId,
            "platform_type" => config('app.platform_type'),
        ];
    }

    public function getDefaultStockTrackingPreferencesArray($userId, $organizationId){

        return [
            "type" => 'stocktracking',
            "preferences" => '{"physical": true, "accounting": false, "is_inventory_enable": true}',
            "terms" => null,
            "created_by" => $userId,
            "organization_id" => $organizationId,
            "platform_type" => config('app.platform_type'),
    ];

    }

    public function getDefaultDiscountPreferencesArray($userId, $organizationId){

        return [
            "type" => 'discount',
            "preferences" => '{"no_discount": false, "at_individual_item_level": true, "at_transaction_level": false}',
            "terms" => null,
            "created_by" => $userId,
            "organization_id" => $organizationId,
            "platform_type" => config('app.platform_type'),
        ];
    }

    public function getDefaultInvoicePreferencesArray($userId, $organizationId){

        return [
            "type" => 'invoice',
            "preferences" => '{"display_invoice_status": false, "show_admin_records" : false,"show_sales_rep_record" : false}',
            "terms" => null,
            "created_by" => $userId,
            "organization_id" => $organizationId,
            "platform_type" => config('app.platform_type'),
        ];
    }

    public function getDefaultBillPreferencesArray($userId, $organizationId){

        // 17-feb-2023   this line is uncommented if business logic is to show default payment term in bills preference
        // discussed with sir Basit
        // $invoiceTerm = InvoiceTerm::where('name', 'Due on Receipt')->where('organization_id' , null)->first();
        return [
            "type" => 'bill',
//            "preferences" => '{"display_bill_status": false, "is_billable": true, "bill_no_notification": true, "payment_terms": null}',
            "preferences" => '{"is_billable": true, "bill_no_notification": true}',
            "terms" => null,
            "created_by" => $userId,
            "organization_id" => $organizationId,
            "platform_type" => config('app.platform_type'),
        ];
    }

    public function getDefaultPurchaseOrderPreferencesArray($userId, $organizationId){

        return [
            "type" => 'purchaseorder',
            "preferences" => '{"bill": true, "receive": true}',
            "terms" => '',
            "created_by" => $userId,
            "organization_id" => $organizationId,
            "platform_type" => config('app.platform_type'),
        ];
    }

    public function getDefaultSaleReturnPolicyPreferencesArray($userId, $organizationId){

        return [
            "type" => 'salereturnpolicy',
            "preferences" => '{"status": false, "adjustment": 0, "adjustement_criteria": "amount"}',
            "terms" => '',
            "created_by" => $userId,
            "organization_id" => $organizationId,
            "platform_type" => config('app.platform_type'),
        ];
    }

    public function getDefaultPdfSettingsPreferencesArray($userId, $organizationId){

        return [
            "type" => 'pdf_settings',
            "preferences" => '{"country": false, "license_no": false, "ship_to": false}',
            "terms" => null,
            "created_by" => $userId,
            "organization_id" => $organizationId,
            "platform_type" => config('app.platform_type'),
        ];
    }

    public function getDefaultEstimatesPreferencesArray($userId, $organizationId){

        $defaultMaximumEstimateAge = str_replace('_', ' ',config('constants.MAXIMUM_ESTIMATE_AGE'));
        $defaultMaximumEstimateExpiryAge = str_replace('_', ' ',config('constants.ESTIMATE_EXPIRY_AGE'));
        return [
            "type" => 'estimates',
            "preferences" => '{"estimate_to_invoice_status": "draft", "estimate_to_saleorders_status": "send", "maximum_estimate_age": "'.$defaultMaximumEstimateAge.'","estimate_expiry_age": "'.$defaultMaximumEstimateExpiryAge.'", "show_admin_records" : false}',
            "terms" => null,
            "created_by" => $userId,
            "organization_id" => $organizationId,
            "platform_type" => config('app.platform_type'),
        ];
    }

    public function getDefaultDashboardPreferencesArray($userId, $organizationId){
        $today = date('Y-m-d H:i:s');
        return [
            "type" => 'dashboard',
            "preferences" => '{"sales_information":"total","package_and_shipment":"total","purchase_information":"total","receivables":"total","payable":"total","top_selling_items":"total","top_selling_items_filter2":"quantity","top_customers":"total","sales_vs_purchase":"month","sales_order_summary":"month"}',
            'updated_by' => null,
            "terms" => null,
            'created_at' => $today,
            'updated_at' => $today,
            "created_by" => $userId,
            "organization_id" => $organizationId,
            "platform_type" => config('app.platform_type'),
        ];
    }

    function getDefaultRolesPreferencesArray($userId, $organizationId){
        return [
            "type" => 'roles',
            "preferences" => '[{"name": "General Sales Manager", "slug": "general_sales_manager", "status": "inactive", "sortorder": 1},
                {"name": "National Sales Manager", "slug": "national_sales_manager", "status": "inactive", "sortorder": 2},
                {"name": "Regional Sales Manager", "slug": "regional_sales_manager", "status": "inactive", "sortorder": 3},
                {"name": "Sales Manager", "slug": "sales_manager", "status": "active", "sortorder": 4},
                {"name": "Sales Person", "slug": "sales_person", "status": "active", "sortorder": 5}]',
            "terms" => '',
            "created_by" => $userId,
            "organization_id" => $organizationId,
            "platform_type" => config('app.platform_type'),
        ];
    }

    public function getDefaultExpensePreferencesArray($userId, $organizationId)
    {
        return [
            "type" => config('expenses'),
            "preferences" => '{"is_expense_expire": false,"maximum_expense_age": 1,"customization_fields": [{"label": "Tax","is_pdf": false,"field_id": 1,"field_name": "tax","is_enabled": true,"is_editable": true,"module_type": "expense","is_mandatory": false,"field_data_type": "custom","field_name_formatted": "Tax","field_status": true},{"label": "Reference","is_pdf": false,"field_id": 2,"field_name": "reference","is_enabled": true,"is_editable": true,"module_type": "expense","is_mandatory": false,"field_data_type": "string","field_name_formatted": "Reference#","field_status": true},{"label": "Billable","is_pdf": false,"field_id": 3,"field_name": "is_billable","is_enabled": true,"is_editable": true,"module_type": "expense","is_mandatory": false,"field_data_type": "boolean_type","field_name_formatted": "Billable","field_status": true},{"label": "Customer","is_pdf": false,"field_id": 4,"field_name": "customer","is_enabled": true,"is_editable": true,"module_type": "expense","is_mandatory": false,"field_data_type": "custom","field_name_formatted": "Customer","field_status": true},{"label": "Claim Reimbursement","is_pdf": false,"field_id": 5,"field_name": "is_reimbursable","is_enabled": true,"is_editable": false,"module_type": "expense","is_mandatory": true,"field_data_type": "boolean_type","field_name_formatted": "Claim Reimbursement","field_status": true},{"label": "Description","is_pdf": false,"field_id": 6,"field_name": "description","is_enabled": true,"is_editable": true,"module_type": "expense","is_mandatory": false,"field_data_type": "string","field_name_formatted": "Description","field_status": true},{"label": "Payment Mode","is_pdf": false,"field_id": 7,"field_name": "payment_mode","is_enabled": true,"is_editable": true,"module_type": "expense","is_mandatory": false,"field_data_type": "custom","field_name_formatted": "Payment Mode","field_status": true},{"label": "Location","is_pdf": false,"field_id": 8,"field_name": "location","is_enabled": true,"is_editable": true,"module_type": "expense","is_mandatory": false,"field_data_type": "string","field_name_formatted": "Location","field_status": false},{"label": "Paid Through","is_pdf": false,"field_id": 9,"field_name": "paid_through","is_enabled": true,"is_editable": true,"module_type": "expense","is_mandatory": false,"field_data_type": "custom","field_name_formatted": "Paid Through","field_status": true},{"label": "Attendees","is_pdf": false,"field_id": 10,"field_name": "attendees","is_enabled": true,"is_editable": true,"module_type": "expense","is_mandatory": false,"field_data_type": "custom,","field_name_formatted": "Attendees","field_status": false},{"label": "Tax Inclusive","is_pdf": false,"field_id": 11,"field_name": "is_inclusive_tax","is_enabled": true,"is_editable": true,"module_type": "expense","is_mandatory": false,"field_data_type": "boolean_type","field_name_formatted": "Tax Inclusive","field_status": true},{"label": "Personal","is_pdf": false,"field_id": 12,"field_name": "is_personal","is_enabled": true,"is_editable": true,"module_type": "expense","is_mandatory": false,"field_data_type": "boolean_type","field_name_formatted": "Personal","field_status": true}]}',
            "terms" => '',
            "created_by" => $userId,
            "organization_id" => $organizationId,
            'platform_type' => config('constants.platform_type'),
        ];
    }

    function getDefaultInternetConnectivityPreferencesArray($userId, $organizationId){
        return [
            "type" => 'internet_connectivity',
            "preferences" => '{"show_status": true, "no_of_intervals": 3, "waiting_time": 10, "slug": "internet_connectivity", "status": "active", "sortorder": 1}',
            "terms" => '',
            "created_by" => $userId,
            "organization_id" => $organizationId,
            "platform_type" => config('app.platform_type'),
        ];
    }

    public function getDefaultGeneralPreferencesArray($userId, $organizationId){
        return [
            "type" => 'general',
            "preferences" => '{"item_column_label":"Product(s)", "item_column_value":"products"}',
            "terms" => null,
            "created_by" => $userId,
            "organization_id" => $organizationId,
            "platform_type" => config('app.platform_type'),
        ];
    }


    /**
     * create default payment methods
     *
     * @param integer $userId
     * @param integer $organizationId
     * @return void
     */
    private function createDefaultPaymentMethods($userId, $organizationId)
    {
        $paymentMethods = [
            [
                "name" => 'Cash',
                "deletable" => 0,
                "is_active" => 1,
                "created_by" => $userId,
                "organization_id" => $organizationId,
            ],
            [
                "name" => 'Check',
                "deletable" => 0,
                "is_active" => 1,
                "created_by" => $userId,
                "organization_id" => $organizationId,
            ],
            [
                "name" => 'Credit Card',
                "deletable" => 0,
                "is_active" => 1,
                "created_by" => $userId,
                "organization_id" => $organizationId,
            ],
            [
                "name" => 'Direct Deposit',
                "deletable" => 0,
                "is_active" => 1,
                "created_by" => $userId,
                "organization_id" => $organizationId,
            ],
            [
                "name" => 'Mobile Payments',
                "deletable" => 0,
                "is_active" => 1,
                "created_by" => $userId,
                "organization_id" => $organizationId,
            ],
            [
                "name" => 'Cashier\'s Check',
                "deletable" => 0,
                "is_active" => 1,
                "created_by" => $userId,
                "organization_id" => $organizationId,
            ],
            [
                "name" => 'Cash on Delivery',
                "deletable" => 0,
                "is_active" => 1,
                "created_by" => $userId,
                "organization_id" => $organizationId,
            ],
            [
                "name" => 'Money Order',
                "deletable" => 0,
                "is_active" => 1,
                "created_by" => $userId,
                "organization_id" => $organizationId,
            ],
        ];
        foreach ($paymentMethods as $pm) {
            PaymentMode::create($pm);
        }
    }

    /**
     * Create default item units
     *
     * @param integer $userId
     * @param integer $organizationId
     * @return void
     */
    private function createDefaultItemUnits($userId, $organizationId)
    {
//        factory(ItemUnit::class)->create([
//            'name' => 'kg',
//            'created_by' => $userId,
//            'organization_id' => $organizationId
//        ]);
//
//        factory(ItemUnit::class)->create([
//            'name' => 'piece',
//            'created_by' => $userId,
//            'organization_id' => $organizationId
//        ]);
//
//        factory(ItemUnit::class)->create([
//            'name' => 'litre',
//            'created_by' => $userId,
//            'organization_id' => $organizationId
//        ]);

        DB::table('item_units')->insert([
            [
                'name' => 'kg',
                'created_by' => $userId,
                'organization_id' => $organizationId,
                'platform_type' => config('app.platform_type'),
            ],
            [
                'name' => 'piece',
                'created_by' => $userId,
                'organization_id' => $organizationId,
                'platform_type' => config('app.platform_type'),
            ],
            [
                'name' => 'litre',
                'created_by' => $userId,
                'organization_id' => $organizationId,
                'platform_type' => config('app.platform_type'),
            ]

        ]);
    }

    /**
     * Create default invoice terms
     *
     * @param integer $userId
     * @param integer $organizationId
     * @return void
     */
    private function createDefaultInvoiceTerms($userId, $organizationId)
    {
        DB::table('invoice_terms')->insert([
            [
                "name" => "Custom",
                "value" => "custom",
                "deletable" => 0,
                'platform_type' => config('app.platform_type'),
                'created_by' => $userId,
                'organization_id' => $organizationId
            ],
            [
                "name" => "Net 30",
                "value" => "30",
                "deletable" => 1,
                'platform_type' => config('app.platform_type'),
                'created_by' => $userId,
                'organization_id' => $organizationId
            ],
            [
                "name" => "Net 60",
                "value" => "60",
                "deletable" => 1,
                'platform_type' => config('app.platform_type'),
                'created_by' => $userId,
                'organization_id' => $organizationId
            ],
            [
                "name" => "Due On Receipt",
                "value" => "receipt",
                "deletable" => 0,
                'platform_type' => config('app.platform_type'),
                'created_by' => $userId,
                'organization_id' => $organizationId
            ],
            [
                "name" => "Due End of Next Month",
                "value" => "next month",
                "deletable" => 0,
                'platform_type' => config('app.platform_type'),
                'created_by' => $userId,
                'organization_id' => $organizationId
            ],
            [
                "name" => "Due End of This Month",
                "value" => "this month",
                "deletable" => 0,
                'platform_type' => config('app.platform_type'),
                'created_by' => $userId,
                'organization_id' => $organizationId
            ]
        ]);

    }

    /**
     * insert data to organization user pivot table
     *
     * @param integer $userId
     * @param integer $organizationId
     * @return object
     */
    private function createOrganizationUser($userId, $organizationId)
    {
        return OrganizationUser::create([
            "user_id" => $userId,
            "organization_id" => $organizationId,
            "role_id" => 1,
            'platform_type' => config('app.platform_type'),
            'created_by_platform' => config('app.platform_type')
        ]);
    }

    /**
     * insert data to organization user pivot table
     *
     * @param integer $userId
     * @param integer $organizationId
     * @return object
     */
    private function createOrganizationPlatform($userId, $organizationId)
    {
        return OrganizationPlatform::create([
            "user_id" => $userId,
            "organization_id" => $organizationId,
            "platform_type" => config('app.platform_type')
        ]);
    }

    /**
     * insert data to user pivot table
     *
     * @param integer $userId
     * @param integer $phone
     * @return object
     */
    private function updateUser($userId, $phone)
    {
        $this->user = User::where('id', $userId)->first();
        if (!isset($this->user->phone)) {
            return User::where('id', $userId)->update([
                "phone" => isset($phone) ? $phone : null
            ]);
        }

    }

    /**
     * remove organization logo
     *
     * @param integer $organizationId
     * @return mixed
     */
    public function removeOrganizationLogo($organizationId)
    {
        $this->organization = Organization::where('id', $organizationId)->first();
        if (!$this->organization) {
            abort(404, 'Organization not exist.');
        }
        DB::beginTransaction();
        if ($this->organization) {
            $diskName = GetDiskNameByPlatformTypeById($organizationId);
            Storage::disk($diskName)->delete($this->organization->logo);
        }
        $this->organization->update([
            'logo' => null
        ]);
        DB::commit();
        return 'Organization logo removed successfully';
    }

    /**
     * update organization logo
     *
     * @param array $data
     * @param integer $organizationId
     * @return mixed
     */
    public function updateOrganizationLogo($data, $organizationId)
    {
        $this->organization = Organization::where('id', $organizationId)->first();
        if (!$this->organization) {
            abort(404, 'Organization not exist.');
        }
        // DB::beginTransaction();
        // if ($this->organization) {
        //     Storage::disk('s3')->delete($this->organization->logo);
        // }
        // $this->organization->update([
        //     'logo' => $this->handleOrganizationLogo(isset($data['logo']) ? $data['logo'] : null, request()->_current_user->id, $this->organization->name)
        // ]);
        // DB::commit();
        return Organization::where('id', $organizationId)->first()->logo;
    }


    /**
     * create default organization currency
     *
     * @param object $seedCurrency
     * @param integer $userId
     * @param integer $organizationId
     * @return object
     */
    private function createDefaultCurrency($seedCurrency, $userId, $organizationId)
    {
        return Currency::create([
            "name" => $seedCurrency->name,
            "currency_code" => $seedCurrency->currency_code,
            "exchange_rate" => 1,
            "symbol" => $seedCurrency->symbol,
            "created_by" => $userId,
            "organization_id" => $organizationId
        ]);
    }

    /**
     * Returns the base currency details of an organization
     *
     * @param integer $organizationId
     * @return mixed
     */
    public function getBaseCurrency($organizationId)
    {
        $organizationBaseCurrency = Organization::find($organizationId)->base_currency_id;
        $currency = Currency::find($organizationBaseCurrency);
        return $currency;
    }

    /**
     *
     * @param integer $organizationId
     * @return mixed
     */
    public function setOrganizationDefault($organizationId)
    {
        $createdPlatformType= GetPlatformTypeById($organizationId);

        $default_org = DefaultUserOrganization::where(['user_id' => request()->get('_current_user')->id])
            ->whereJsonContains('platform_type',config('app.platformtype_name')) //books
            ->first();
        if ($default_org) {
            $default_org->default_organization_id = $organizationId;
            $default_org->created_by_platform = '["'.$createdPlatformType.'"]';
            $default_org->save();
            return $default_org;
        } else {
            $default = DefaultUserOrganization::create([
                'default_organization_id' => $organizationId,
                'user_id' => request()->get('_current_user')->id,
                'platform_type' => config('app.platform_type'),
                'created_by_platform' => '["'.$createdPlatformType.'"]',
            ]);
            return $default;
        }
    }

    /**
     * Returns organizations list to set basic package
     *
     */
    public function setOrganizationBasicPackage()
    {
        $organizations = Organization::all();
        $pkg = PackagePlan::where('slug', '=', 'free-package')->first();
        foreach ($organizations as $key => $org) {
            //dd($org->id, $org->owner_id);
            DB::beginTransaction();
            // $this->organizationPackagePlanService->store($org->id,$org->owner_id,$pkg, 'regular');
            //$this->organizationPackagePlanHistoryService->store($org->id,$org->owner_id,$pkg, 'regular');
            DB::commit();
        }
        return (['message' => 'Free Package assign to all organizations.']);
    }

    /**
     * Return is_llc response in string( 1 = "yes" ,2 = "no" , 3 = "not_sure" otherwise null)
     * return string
     */
    public function setIsLlcValue($is_llc)
    {
        if($is_llc == 1){
            $is_llc = "yes";
        }elseif($is_llc == 2){
            $is_llc = "no";
        }elseif($is_llc == null){
            $is_llc = "not_sure";
        }
        return $is_llc;
    }

     /**
     * check value of is_llc
     * return integer
     */
    public function checkIsLlcValue($is_llc)
    {
         if(isset($is_llc) && $is_llc == "yes"){
            $is_llc = 1;
        }elseif(isset($is_llc) && $is_llc == "no"){
            $is_llc = 2;
        }elseif(isset($is_llc) && $is_llc == "not_sure"){
            $is_llc = null;
        }
        return $is_llc;
    }

    /**
     * Returns organizations list to set basic package
     *
     * @param array $req
     * @return mixed
     */
    public function deploymentTime($req)
    {
        $force_logout = false;
        $token = $req->header('authorization');
        if($token){
            $authentication = Authentication::where(['token' => $token])->WhereJsonContains('platform_type', config('constants.BOOKS'))->first();
            //$user = User::where('confirm_token', $token)->first();
            $user = $authentication->user;
            if($user){
                $force_logout = (isset($user->force_logout) && $user->force_logout) ? true : false;
            }
        }
        $deploymentTime = DeploymentTime::latest('created_at')
            ->whereJsonContains('platform_type', config('app.platformtype_name'))
            ->first();
        return (['deploymentTime' => $deploymentTime, 'force_logout' => $force_logout]);
    }

        /**
     * Email to check deploymentTimeSeeder works or not
     */
    public function deploymentTimeLog()
    {
        $userId = request()->_current_user->id;
        $user = User::findorfail($userId);
        if($user){
            $emails = explode(',',config('constants.DEPLOYMENT_TIME_LOG_EMAILS'));
            if(in_array($user->email,$emails)){
                $cronEmails = explode(',', config('constants.CRON_EMAILS'));
                $email = $cronEmails[0];
                array_splice($cronEmails, 0, 1);
                $org = Organization::findorFail(request()->_current_user->current_organization_id);
                if($org){
                    Mail::to($email)
                        ->cc($cronEmails)
                        ->send(new DeploymentTimeLogMail(
                            'Deployment Time Log',
                            $user->id,
                            $user->name,
                            $org->id,
                            $org->name
                        ));
                }
            }
        }
    }

    public function assignAccountsToOrganization($authUserId, $organization, $currencyId){
        // get all business structure and organization type base accounts
        $accountIds = IndustryBusinessStructurePivot::where('organization_type_id', $organization->organization_type_id);
        if($organization->llc_type){
            $accountIds = $accountIds->where('business_type_id', $organization->llc_type);
        }
        $accountIds = $accountIds->pluck('account_id')->toArray();
        // get all common accounts
        $adminAccounts = AdminAccount::with('admin_account_mapping')->whereIn('id', $accountIds)->get()->toArray();
        $commonAccounts = AdminAccount::with('admin_account_mapping')->where('common_account', 1)->get()->toArray();
        $allAcoounts = array_merge($adminAccounts,$commonAccounts);
        // carbon copy from admin_accounts to accounts table with organization_id
        $parendAccountIdForAccounts = null;
        foreach ($allAcoounts as $adminAccount){
            $deletable = (isset($adminAccount['is_default']) && $adminAccount['is_default'] == 1) ? 0 : 1;
            if(isset($adminAccount['parent_account_id']) && $adminAccount['parent_account_id'] != null){
                $adminAccountParent = AdminAccount::where('id',$adminAccount['parent_account_id'])->first();
                $parendAccountForAccounts = Account::where('title',$adminAccountParent->account_title)->where('organization_id',$organization->id)->first();
                if($parendAccountForAccounts){
                    $parendAccountIdForAccounts = $parendAccountForAccounts->id;
                }
            }
            $account = Account::create([
                'title' => $adminAccount['account_title'],
                'opening_balance' => isset($adminAccount['opening_balance']) ? $adminAccount['opening_balance'] : 0,
                'current_balance' => isset($adminAccount['current_balance']) ? $adminAccount['current_balance'] : 0,
                'currency' => $currencyId,
                'is_active' => $adminAccount['is_active'],
                'admin_account_id' => $adminAccount['id'],
                'account_category_id' => isset($adminAccount['account_category_id']) ? $adminAccount['account_category_id'] : null,
                'account_type_id' => isset($adminAccount['account_type_id']) ? $adminAccount['account_type_id'] : null,
                'account_subtype_id' => isset($adminAccount['account_subtype_id']) ? $adminAccount['account_subtype_id'] : null,
                'account_no' => isset($adminAccount['account_no']) ? $adminAccount['account_no'] : null,
                'description' => isset($adminAccount['description']) ? $adminAccount['description'] : null,
                'bank_account_no' => isset($adminAccount['bank_account_no']) ? $adminAccount['bank_account_no'] : null,
                'is_sub_account' => $adminAccount['is_sub_account'],
                'parent_account_id' => $parendAccountIdForAccounts,
                'tax_id' => null, // add organization_taxes if there any or it will be nullable
                'original_cost' => isset($adminAccount['original_cost']) ? $adminAccount['original_cost'] : 0,
                'original_cost_date' => date('Y-m-d H:i:s'),
                'account_opening_date' => date('Y-m-d H:i:s'),
                'is_default' => isset($adminAccount['is_default']) ? $adminAccount['is_default'] : 0,
                'can_rename' => isset($adminAccount['can_rename']) ? $adminAccount['can_rename'] : 0,
                'can_change_type_subtype' => isset($adminAccount['can_change_type_subtype']) ? $adminAccount['can_change_type_subtype'] : 0,
                'can_create_another_account' => isset($adminAccount['can_create_another_account']) ? $adminAccount['can_create_another_account'] : 0,
                'can_be_deactivated' =>  isset($adminAccount['can_be_deactivated']) ? $adminAccount['can_be_deactivated'] : 0,
                'is_depreciation_asset' => isset($adminAccount['is_depreciation_asset']) ? $adminAccount['is_depreciation_asset'] : 0,
                'depreciation_amount' => isset($adminAccount['depreciation_amount']) ? $adminAccount['depreciation_amount'] : 0,
                'depreciation_date' => date('Y-m-d H:i:s'),
                'balance' =>  isset($adminAccount['balance']) ? $adminAccount['balance'] : 0,
                'balance_date' =>  date('Y-m-d H:i:s'),
                'account_date' => date('Y-m-d H:i:s'),
                'account_level' => $adminAccount['account_level'],
                'organization_id' => $organization->id,
                'created_by' => $authUserId,
                'added_by' => 'system',
                'deletable' => $deletable,
                'platform_type' => config('app.platform_type'),
            ]);
            if(count($adminAccount['admin_account_mapping']) > 0){
                foreach ($adminAccount['admin_account_mapping'] as $mapping) {
                    $data = [
                        'category_id' => $mapping['category_id'],
                        'type_id' => $mapping['type_id'],
                        'subtype_id' => $mapping['subtype_id'],
                        'admin_account_id' => $mapping['admin_account_id'],
                        'mapping_account_id' => $mapping['mapping_account_id'],
                        'account_id' => $account->id,
                        'organization_id' => $organization->id,
                        'created_by' => $authUserId
                    ];
                    OrganizationAccountsMappingPivot::create($data);
                }
            }
        }
    }
}


