<?php

namespace App\Services\PackagePlan;

use App\Mail\packagePlans\AssignedOperatorReminder;
use App\Mail\packagePlans\OperatorAssignment;
use App\Models\Admin\AdminAssignOperator;
use App\Models\Admin\AdminRole;
use App\Models\Admin\AdminUser;
use App\Models\Email\EmailAssignOperatorLog;
use App\Services\EmailCheckService;
use Illuminate\Support\Facades\Mail;

class AssignOperatorService
{

    private $checkEmailService;

    /**
     * PurchaseOrderService constructor.
     */
    public function __construct()
    {
        $this->checkEmailService = new EmailCheckService();
    }

    /**
     * organization assign operator
     *
     * @param object $user
     * @param object $org
     * @param object $package
     * @return mixed
     */

    public function assignOperator($user, $org, $package){
        // if user had already assigned operator
       $alreadyAssigned = AdminAssignOperator::where('user_id', $user->id)->get();
        if(count($alreadyAssigned) > 0){
            return ['status'=> false, 'message' => 'already assigned operator'];
        }
        $operatorsData = $this->getOperators();
        if(count($operatorsData) > 0){
            $assign = AdminAssignOperator::create([
                'user_id' => $user->id,
                'operator_id' => $operatorsData[0]['id']
            ]);

            $assignOperatorDetails = AdminUser::where(["id"=>$operatorsData[0]['id']])->first();
            $emailStatus = $this->checkEmailService->checkEmail($user->email);
            if($emailStatus['status']) {
                Mail::to($user)->send(new OperatorAssignment(
                    $org,
                    $package,
                    $user,
                    $assignOperatorDetails,
                    "SeeBiz Books: We are always here to help you!"
                ));
                $this->emailLogs($user->id, $operatorsData[0]['id'], $org->id, 'operator_assign');
            }
            return ['status'=> true, 'message' => $operatorsData[0]['name'].' is assigned.', 'data'=>$assign];
        } else{
            return ['status'=> false, 'message' => 'no operator is found'];
        }
    }

    public function getOperators($user_id=null){
        $usersData = [];
        $operatorRole = AdminRole::where('name','operator')->first();
        if(!$operatorRole){
            return $usersData;
        }
        $users = AdminUser::with('assign_user')->where(['status'=>'enabled',"admin_role_id"=>$operatorRole->id]);
        if($user_id != null){
            $users = $users->whereNotIn('id',[$user_id]);
        }
        $users = $users->get();
        if(count($users) > 0){
            foreach ($users as $key => $item) {
                $users[$key]['assign_total_user'] = count($item->assign_user);
            }
            $usersData = $users->toArray();
            $keys = array_column($usersData, 'assign_total_user');
            array_multisort($keys, SORT_ASC, $usersData);
            return $usersData;
        }
        return $usersData;
    }

    public function emailLogs($user_id, $operator_id, $org_id, $type){
        EmailAssignOperatorLog::create([
            'user_id' => $user_id,
            'operator_id'  => $operator_id,
            'organization_id' => $org_id,
            'email_type' => $type,
            'email_time' => date("Y-m-d H:i:s")
        ]);
    }

}
