<?php

namespace App\Services\PackagePlan;


// PayPal
use App\Models\Organization\Organization;
use App\Models\PackagePlan\OrganizationPackagePlan;
use App\Models\PackagePlan\OrganizationPackagePlanHistory;
use App\Models\PackagePlan\PackagePlan;
use DB;

class PackagePlanService
{
    protected $organizationPackagePlanService;

    public function __construct()
    {
        $this->organizationPackagePlanService= new OrganizationPackagePlanService();
    }
    /**
     * Create a Organization Package Plan
     *
     * @return array
     */
    public function getPackagePlans($org_id){
        // check status of coupon
        $data['is_Three_Months_coupon'] = true;
        // check for coupon applied status
        $data['active_three_months'] = false;
        // show trial buutton
        $data['show_trial_button'] = false;

        $data['packagePlan'] = PackagePlan::where(['enabled'=>1])->orderBy('sort_order', 'asc')->get();
        $organizationPlan = OrganizationPackagePlan::where(['organization_id'=>$org_id])->select('package_plan_id','is_trial_availed','package_duration','expire_time','slug')->first();
        $organization = Organization::where(['owner_id'=>request()->get('_current_user')->id])->count();
        if($organization == 1 && $organizationPlan->is_trial_availed == 0){
            $data['show_trial_button'] = true;
        }
        $organizationPlanHistory = OrganizationPackagePlanHistory::Where(['organization_id'=>$org_id, 'is_trial' => 0])->whereIn('slug',config('constants.paidPaymentSlugs'))->first();
        if ($organizationPlanHistory ){
            $data['is_Three_Months_coupon'] = false;
        }
        if (in_array($organizationPlan->slug, config('constants.oneTimePaymentSlugs'))){
            $data['active_three_months'] = true;
        }
        //$this->setPackagePageVisibility($org_id);
        $data['current_package_plan_id'] = $organizationPlan->package_plan_id;
        $data['current_package_plan_expiry'] = $organizationPlan->expire_time;
        $data['package_duration'] = $organizationPlan->package_duration;
        $data['packagePlanMonthly'] = PackagePlan::where(['enabled'=>1,'duration'=>'1 Months'])->orderBy('sort_order', 'asc')->get();
        $data['packagePlanYearly'] = PackagePlan::where(['enabled'=>1,'duration'=>'1 Years'])->orderBy('sort_order', 'asc')->get();
        $data['packagePlanThreeMonths'] = PackagePlan::where(['enabled'=>1,'duration'=>'3 Months' ])->orderBy('sort_order', 'asc')->get();
        return $data;
    }

    public function setOrganizationPackage($data,$org_id,$pkg_id){
        $trial = $data['trial'];
        //dd($data['trial'],$org_id,$pkg_id);
        $organization = Organization::where(['id' => $org_id])->first();
        //$organizationPackagePlan = OrganizationPackagePlan::where(['id' => $$org_id])->first();
        $message = '';
        if($trial == 'trial_package') {
            $package = PackagePlan::where(['trial_package' => 1])->first();
            $message = $package->name . ' trial plan activated successfully.';
        } else {
            $package = PackagePlan::where(['id' => $pkg_id])->first();
            $message = $package->name . ' plan activated successfully.';
        }

        DB::beginTransaction();
        $this->organizationPackagePlanService->store($organization->id, $organization->owner_id, $package, $trial);
        DB::commit();
        $data['message'] = $message;
        $data['org'] = $organization;
        return $data;
    }

    public function setPackagePageVisibility($org_id) {
        $organizationPackagePlan = OrganizationPackagePlan::where(['organization_id' => $org_id])->first();
        if($organizationPackagePlan->package_plan_page_visibility == 0){
            $organizationPackagePlan->package_plan_page_visibility = 1;
            $organizationPackagePlan->is_trial_availed = 1;
            $organizationPackagePlan->save();
        }
        return $organizationPackagePlan;
    }
}
