<?php

namespace App\Services\PackagePlan;

use App\Mail\packagePlans\TrialBeginning;
use App\Models\Email\TrialBeginningEmailLog;
use App\Models\Organization\Organization;
use App\Models\PackagePlan\OrganizationPackagePlan;
use App\Models\PackagePlan\PackagePlan;
use App\Models\User;
use App\Services\EmailCheckService;
use App\Services\FIFOServices\OrganizationUserFifoService;
use App\Services\FIFOServices\ContactsFifoService;
use App\Services\FIFOServices\ItemsFifoService;
use App\Services\FIFOServices\WarehouseFifoService;
use App\Services\FIFOEnableServices\WarehouseFifoEnableService;
use App\Services\FIFOEnableServices\ItemsFifoEnableService;
use App\Services\FIFOEnableServices\OrganizationUserFifoEnableService;
use App\Services\FIFOEnableServices\ContactsFifoEnableService;
use Illuminate\Support\Facades\Mail;

class OrganizationPackagePlanService
{

    private $organizationPackagePlanHistoryService;
    private $warehousesFifoService;
    private $organizationUsersFifoService;
    private $contactsFifoService;
    private $itemsFifoService;
    private $warehousesFifoEnableService;
    private $organizationUsersEnableFifoService;
    private $contactsFifoEnableService;
    private $itemsFifoEnableService;
    private $checkEmailService;

    public function __construct()
    {
        $this->organizationPackagePlanHistoryService = new OrganizationPackagePlanHistoryService();
        $this->warehousesFifoService = new WarehouseFifoService();
        $this->organizationUsersFifoService = new OrganizationUserFifoService();
        $this->contactsFifoService = new ContactsFifoService();
        $this->itemsFifoService = new ItemsFifoService();
        $this->warehousesFifoEnableService = new WarehouseFifoEnableService();
        $this->organizationUsersEnableFifoService = new OrganizationUserFifoEnableService();
        $this->contactsFifoEnableService = new ContactsFifoEnableService();
        $this->itemsFifoEnableService = new ItemsFifoEnableService();
        $this->checkEmailService = new EmailCheckService();
    }

    /**
     * Create a Organization Package Plan
     *
     * @param integer $organizationId
     * @param integer $ownerId
     * @param array $package
     * @param integer $trial
     * @param integer $visit_package_plan_page
     * @param string $expiry
     * @param integer $grace
     * @return mixed
     */
    public function store($organizationId,$ownerId,$package, $trial, $visit_package_plan_page = 0, $expiry = null, $grace=0)
    {
        $startTime = date("Y-m-d H:i:s");
        if($expiry != null){
            $startTime = date("Y-m-d H:i:s", strtotime($expiry));
        }
        $plan_duration = $package->duration;
        $v = explode(' ', $plan_duration);
        $v = array_map('trim', $v);
        $duration = $v[0];
        $type = $v[1];
        if($type == 'Days') {
            $convertedTime = $convertedTimeEndDate = date('Y-m-d',strtotime('+'.$duration.' day',strtotime($startTime)))." 23:59:59";
        } else if ($type == 'Months') {
//            $total_duration = $duration * 30;
//            $convertedTime = date('Y-m-d',strtotime('+'.$total_duration.' day',strtotime($startTime)))." 23:59:59";
            $convertedTime = date('Y-m-d',strtotime('+'.$duration.' month',strtotime($startTime)))." 23:59:59";
            $convertedTimeEndDate = date('Y-m-d',strtotime('+30 day',strtotime($startTime)))." 23:59:59";
        } else {
            $convertedTime = date('Y-m-d',strtotime('+'.$duration.' year',strtotime($startTime)))." 23:59:59";
            $convertedTimeEndDate = date('Y-m-d',strtotime('+30 day',strtotime($startTime)))." 23:59:59";
        }
        $isTrial = 0;
        $is_trial_availed = 0;
        if($trial == 'trial_package') {
            $isTrial = 1;
            $is_trial_availed = 1;
        }
        $organization = OrganizationPackagePlan::where(['organization_id' => $organizationId, 'user_id' => $ownerId])->first();
        if($organization) {
            $upgrade = 0;
            $downgrade = 0;
            $previous_pkg = PackagePlan::where('id','=',$organization->package_plan_id)->first();
            if($previous_pkg->priority > $package->priority) {
                $upgrade = 0;
                $downgrade = 1;
            } else if ($previous_pkg->priority < $package->priority) {
                $upgrade = 1;
                $downgrade = 0;
            }
            $organization->package_plan_id = $package->id;
            $organization->name = $package->name;
            $organization->slug = $package->slug;
            $organization->price = $package->price;
            $organization->package_duration = $package->duration;
            $organization->start_time = $startTime;
            $organization->expire_time = $convertedTime;
            $organization->month_start = $startTime;
            $organization->month_end = $convertedTimeEndDate;
            $organization->description = $package->description;
            $organization->warehouses_limit = $package->warehouses_limit;
            $organization->organization_users_limit = $package->organization_users_limit;
            $organization->orders_limit = $package->orders_limit;
            $organization->purchase_orders_limit = $package->purchase_orders_limit;
            $organization->invoices_limit = $package->invoices_limit;
            $organization->bills_limit = $package->bills_limit;
            $organization->sales_orders_limit = $package->sales_orders_limit;
            $organization->items_limit = $package->items_limit;
            $organization->contacts_limit = $package->contacts_limit;
            $organization->discount= $package->discount ? $package->discount : 0;
            $organization->discount_type= $package->discount_type? $package->discount_type : 'percentage';
            $organization->enabled = 1;
            $organization->status = 1;
            $organization->is_trial = $isTrial;
            $organization->is_trial_availed = 1;
            $organization->set_by_admin = 0;
            $organization->is_down_grade_plan = $downgrade;
            $organization->is_up_grade_plan = $upgrade;
            $organization->purchase_in_trial = 0;
            $organization->save();
            $packagePlanHistory = $this->organizationPackagePlanHistoryService->store($organizationId,$ownerId,$package, $isTrial, $upgrade, $downgrade, $startTime, $convertedTime);
            if($upgrade == 1){
                $this->warehousesFifoEnableService->update($organizationId, $package);
                $this->organizationUsersEnableFifoService->update($organizationId,$package);
                $this->contactsFifoEnableService->update($organizationId,$package);
                $this->itemsFifoEnableService->update($organizationId,$package);
            } else if($downgrade == 1){
                $org = Organization::where(['id' => $organizationId])->select('primary_warehouse_id')->first();
                $this->warehousesFifoService->update($organizationId, $package, $org->primary_warehouse_id);
                $this->organizationUsersFifoService->update($organizationId,$package);
                $this->contactsFifoService->update($organizationId,$package);
                $this->itemsFifoService->update($organizationId,$package);
            }
            if($trial == 'trial_package') {
                $this->sendTrialBeginningEmail($organizationId, $ownerId, $package, $convertedTime, $packagePlanHistory->id);
            }
            return ['OrganizationPackagePlan'=>$organization,'PackagePlanHistory'=>$packagePlanHistory];
        } else {
            $organization = OrganizationPackagePlan::create([
                'organization_id' => $organizationId,
                'package_plan_id' => $package->id,
                'user_id' => $ownerId,
                'name' => $package->name,
                'slug' => $package->slug,
                'price' => $package->price,
                'package_duration' => $package->duration,
                'start_time' => $startTime,
                'expire_time' => $convertedTime,
                'month_start' => $startTime,
                'month_end' => $convertedTimeEndDate,
                'description' => $package->description,
                'warehouses_limit' => $package->warehouses_limit,
                'organization_users_limit' => $package->organization_users_limit,
                'orders_limit' => $package->orders_limit,
                'purchase_orders_limit' => $package->purchase_orders_limit,
                'invoices_limit' => $package->invoices_limit,
                'bills_limit' => $package->bills_limit,
                'sales_orders_limit' => $package->sales_orders_limit,
                'items_limit' => $package->items_limit,
                'contacts_limit' => $package->contacts_limit,
                'enabled' => 1,
                'status' => 1,
                'is_trial' => $isTrial,
                'is_trial_availed' => $is_trial_availed,
                'package_plan_page_visibility' => $visit_package_plan_page,
                'discount_type'=> $package->discount_type? $package->discount_type : 'percentage',
                'discount' => $package->discount ? $package->discount : 0,
                'is_down_grade_plan' => 0,
                'set_by_admin' => 0,
                'is_up_grade_plan' => 0,
                'purchase_in_trial' => 0,
            ]);
            $packagePlanHistory = $this->organizationPackagePlanHistoryService->store($organizationId,$ownerId,$package, $isTrial , 0, 0, $startTime, $convertedTime);
            if($trial == 'trial_package') {
                $this->sendTrialBeginningEmail($organizationId, $ownerId, $package, $convertedTime, $packagePlanHistory->id);
            }
            return ['OrganizationPackagePlan'=>$organization,'PackagePlanHistory'=>$packagePlanHistory];
        }
    }
    public function sendTrialBeginningEmail($organizationId, $ownerId, $package, $convertedTime, $historyId){
        $organization = Organization::where('id',$organizationId)->first();
        $user = User::where('id',$ownerId)->first();
        $emailStatus = $this->checkEmailService->checkEmail($user->email);
        if($emailStatus['status']) {
            Mail::to($user)->send(new TrialBeginning(
                $organization,
                $package,
                $user,
                $convertedTime,
                "SeeBiz Books: ENJOY YOUR FREE TRIAL!"
            ));
            TrialBeginningEmailLog::create([
                'user_id' => $user->id,
                'organization_id' => $organization->id,
                'package_plan_id' => $package->id,
                'organization_package_plan_history_id' => $historyId,
                'email_time' => date("Y-m-d H:i:s")
            ]);
        }
    }

}
