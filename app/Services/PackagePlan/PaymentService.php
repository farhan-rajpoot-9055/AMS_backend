<?php

namespace App\Services\PackagePlan;

// PayPal
use App\Jobs\SendFirstPurchasedPackageEmailJob;
use App\Jobs\SendOperatorReminderEmailJob;
use App\Jobs\SendPackagePurchaseEmailJob;
use App\Mail\packagePlans\InvoicePackagePayment;
use App\Mail\packagePlans\MailWithPdfAndFiles;
use App\Mail\packagePlans\PackageDowngrade;
use App\Mail\packagePlans\PackageUpgradation;
use App\Models\Admin\AdminAssignOperator;
use App\Models\Admin\AdminUser;
use App\Models\Email\EmailAssignOperatorLog;
use App\Models\Email\PackagePlanPurchaseEmailLog;
use App\Models\Organization\Organization;
use App\Models\PackagePlan\OrganizationPackagePlan;
use App\Models\PackagePlan\OrganizationPackagePlanHistory;
use App\Models\PackagePlan\OrganizationPaymentHistory;
use App\Models\PackagePlan\PackagePlan;
use App\Models\User;
use App\Services\EmailCheckService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Input;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Session;
use PayPal\Api\AgreementTransaction;
use PayPal\Rest\ApiContext;
use PayPal\Auth\OAuthTokenCredential;
use PayPal\Api\Agreement;
use PayPal\Api\AgreementStateDescriptor;
use PayPal\Api\Currency;
use PayPal\Api\MerchantPreferences;
use PayPal\Api\Patch;
use PayPal\Api\PatchRequest;
use PayPal\Api\Payer;
use PayPal\Api\PaymentDefinition;
use PayPal\Api\Plan;
use PayPal\Common\PayPalModel;
use PayPal\Exception\PayPalConnectionException;
use PayPal\Api\Payment;
use PayPal\Api\PaymentExecution;
use App\Mail\packagePlans\AssignedOperatorReminder;

class PaymentService
{

    private $_api_context;
    private $organizationPackagePlanService;
    private $organizationPaymentHistoryService;
    private $checkEmailService;
    /**
     * packageController constractor
     */
    public function __construct()
    {
        /** PayPal api context **/
        /*$paypal_conf = config('paypal');
        $this->_api_context = new ApiContext(new OAuthTokenCredential(
                $paypal_conf['client_id'],
                $paypal_conf['secret'])
        );
        $this->_api_context->setConfig($paypal_conf['settings']);*/
        $this->organizationPackagePlanService = new OrganizationPackagePlanService();
        $this->organizationPaymentHistoryService = new OrganizationPaymentHistoryService();
        $this->checkEmailService = new EmailCheckService();
    }

    /* ---------------------- Stripe Payment -------------------------- */
    public function payWithStripe($data){
      \Stripe\Stripe::setApiKey(config('stripe.stripe_key'));
      $packagePlan = PackagePlan::where(['slug'=> $data['slug'], 'id'=> $data['packageId']])->first();
      if ($packagePlan){
        try{
            $session = $this->createStripeSession($packagePlan->slug);
            $timestamp = strtotime(date("Y-m-d h:i:s"));
            $randomKey = str_random(5);
            $randomKey1 = str_random(5);
            $key = base64_encode($timestamp.'-'. $randomKey.'-'. $packagePlan->id.'-'.$randomKey1);
            $this->organizationPaymentHistoryService->store(
                request()->get('_current_user')->current_organization_id,
                request()->get('_current_user')->id,
                $packagePlan, null,'failed',$session->id,
                $key, 'initial-status','Stripe');
            return [
                "url"=>$session->url,
                "system_token"=>$key
            ];
        }catch (\Exception $ex){
            abort(400,$ex->getMessage());
        }
      }else{
          abort(404, 'Select Vaild Package Plan');
      }
    }

    public function createStripeSession($slug){
        $request_data=[
            'success_url' => config('app.url').'/stripeStatus?sessionId={CHECKOUT_SESSION_ID}',
            'cancel_url' => config('app.url').'/packagesplan',
            'payment_intent_data' => [
                // save customer payment method for one time payment using stripe hosted or prebuilt page
                'setup_future_usage' => in_array($slug, config('constants.oneTimePaymentSlugs')) ? 'off_session': null,
            ],
            'payment_method_types' => config('stripe.payment_method_types'),
            'mode' => getPaymentModeStripe($slug),
            'line_items' => [[
                'price' => config('stripe.'.$slug),
                // For metered billing, do not pass quantity
                'quantity' => config('stripe.quantity'),
            ]],
        ];
        $response= \Stripe\Checkout\Session::create($request_data);
        return $response;
    }

    public function retrieveStripeSeesion($request)
    {
        if (!empty($request->get('sessionId')) && !empty($request->get('se_token'))) {
            $system_token = $request->get('se_token');
            $paymentHistory = OrganizationPaymentHistory::where(['system_token'=> $system_token, 'status'=> 0 ])->first();
            if($paymentHistory){
                $package = PackagePlan::where('id', '=', $paymentHistory->package_plan_id)->first();
                \Stripe\Stripe::setApiKey(config('stripe.stripe_key'));
                $response= \Stripe\Checkout\Session::retrieve($request->get('sessionId'));
                if ($response->payment_status=='paid'){
                    DB::beginTransaction();
                    $packagePlan = $this->organizationPackagePlanService->store(
                        $paymentHistory->organization_id,
                        $paymentHistory->user_id,
                        $package, 'regular');

                    $updatePaymentHistory = $this->organizationPaymentHistoryService->update(
                        $paymentHistory->organization_id,
                        $paymentHistory->user_id,
                        $package, $packagePlan['PackagePlanHistory'],'success',
                        $paymentHistory->agreement_token, $paymentHistory->system_token,'stripe-accept-payment',
                       json_encode($response), 'Stripe'
                    );
                    DB::commit();
                    $organization = Organization::where('id' , '=', $paymentHistory->organization_id)->first();
                    $user = User::where('id', $paymentHistory->user_id)->first();
                    //dd($agreement_response);
                    if($organization && $user){
                        // send upgradation and down gradation mail from here
                        $orgPlansHistory = OrganizationPackagePlanHistory::where('organization_id', $organization->id)->latest('created_at')->get();
                        $orgPaymentHistory = OrganizationPaymentHistory::where(['organization_id'=> $organization->id, 'payment_status'=>'success'])->get();
                        //$orgPaymentHistories = OrganizationPaymentHistory::where(['organization_id'=> $organization->id])->whereIn('payment_status', ['success', 'suspend'])->orderBy('created_at', 'desc')->get();
                        $orgPaymentHistories = OrganizationPaymentHistory::where(['organization_id'=> $organization->id])->whereIn('payment_status', ['success'])->orderBy('created_at', 'desc')->get();
                        // if user not purchased package for first time
                        if(count($orgPaymentHistory) > 1){
                            //var_dump(count($orgPaymentHistories));
                            $newPlan = $orgPlansHistory[0];
                            $oldPlan = $orgPlansHistory[1];
                            $count = 0;
                            foreach ($orgPaymentHistories as $oldHistory){
                                $count++;
                                if($count == 1){
                                    continue;
                                }
                                if($oldHistory->payment_status == 'success') {
                                    if ($oldHistory->response_status == "PayPal") {
                                        $agreementStateDescriptor = new AgreementStateDescriptor();
                                        //$agreementStateDescriptor->setNote("Suspending the agreement");
                                        $agreementStateDescriptor->setNote("Cancelling the agreement");
                                        $createdAgreement = null;
                                        $oldagreement = null;
                                        $storeResponse = null;
                                        $api_context = null;
                                        $storeResponse = json_decode($oldHistory->response);
                                        $createdAgreement = $storeResponse->id;
                                        $paypal_conf = config('paypal');
                                        $api_context = new ApiContext(new OAuthTokenCredential(
                                                $paypal_conf['client_id'],
                                                $paypal_conf['secret'])
                                        );
                                        $api_context->setConfig($paypal_conf['settings']);
                                        try {
                                            $oldagreement = Agreement::get($createdAgreement, $api_context);
                                            //var_dump($oldagreement->id);
                                            //$oldagreement->suspend($agreementStateDescriptor, $api_context);
                                            $oldagreement->cancel($agreementStateDescriptor, $api_context);
                                            $agreement = Agreement::get($oldagreement->getId(), $api_context);
                                            //$oldHistory->payment_status = 'suspend';
                                            $oldHistory->payment_status = 'cancell';
                                            $oldHistory->save();
                                        } catch (\Exception $ex) {
                                            //var_dump($oldHistory->id);
                                            //var_dump($ex);
                                            $oldHistory->payment_status = 'cancell';
                                            $oldHistory->save();
                                            continue;
                                        }
                                    }           // cancel stripe subscriptions here
                                    else if ($oldHistory->response_status == "Stripe" ) {
                                        if ($oldHistory->stripe_subscription_id){
                                            try {
                                                $subscription = \Stripe\Subscription::retrieve($oldHistory->stripe_subscription_id);
                                                $subscription->cancel();
                                            }catch (\Exception $ex) {
                                                $oldHistory->payment_status = 'cancell';
                                                $oldHistory->save();
                                                //continue;
                                            }
                                        }
                                        if ($oldHistory->schedule_subscription_id){
                                            cancelScheduleSubscriptionStripe($oldHistory->schedule_subscription_id);
                                        }
                                        $oldHistory->payment_status = 'cancell';
                                        $oldHistory->save();
                                    }
                                }
                            }
                            $assignedOperatorId = AdminAssignOperator::where('user_id',$user->id)->first();
                            $emailStatus = $this->checkEmailService->checkEmail($user->email);
                            if($emailStatus['status']) {
                                if ($assignedOperatorId) {
                                    $assignedOperatorDetails = AdminUser::where('id', $assignedOperatorId->operator_id)->first();
                                    if ($orgPlansHistory[0]->is_down_grade_plan == 1) {
                                        // send downgrade email from here
                                        $this->sendPackagePlanMail('Package Downgraded Successfully!', $packagePlan, $newPlan, $oldPlan,
                                            $organization, $user, $assignedOperatorDetails, 'downgrade', $paymentHistory);
                                        //$this->createPackagePlanMailLogs($user, $organization, $newPlan, 'downgrade');
                                        //$paymentHistory->update(['email_status' => 1]);
                                    }
                                    else if ($orgPlansHistory[0]->is_up_grade_plan == 1) {
                                        // send upgrade email from here
                                        $this->sendPackagePlanMail('Package Upgraded Successfully!', $packagePlan, $newPlan, $oldPlan,
                                            $organization, $user, $assignedOperatorDetails, 'upgrade', $paymentHistory);
                                        //$this->createPackagePlanMailLogs($user, $organization, $newPlan, 'upgrade');
                                        //$paymentHistory->update(['email_status' => 1]);
                                    }
                                    else {
                                        // same package purchase
                                        $this->sendMail('Package successfully activated', $packagePlan, $organization, $user, true, $newPlan, $paymentHistory);
                                    }
                                }
                            }
                        }
                        // if user purchased package for first time
                        else if(count($orgPaymentHistory) == 1) {
                            $this->sendMail('Congratulations! You made it', $packagePlan, $organization, $user, false, $orgPaymentHistory[0], $paymentHistory);
                            //$paymentHistory->update(['email_status' => 1]);
                            //$this->createPackagePlanMailLogs($user, $organization, $orgPlansHistory[0], 'subscription');
                            $alreadyAssigned = AdminAssignOperator::where('user_id', $user->id)->first();
                            if($alreadyAssigned){
                                $checkMail = EmailAssignOperatorLog::where(['organization_id'=>$organization->id, 'email_type'=>'operator_reminder'])->count();
                                $checkMail = 0;
                                // send operator reminder mail from here
                                if($checkMail == 0){
                                    $assignOperatorDetails = AdminUser::where(['id'=>$alreadyAssigned->operator_id])->first();
                                    $emailStatus = $this->checkEmailService->checkEmail($user->email);
                                    if($emailStatus['status']) {
                                        dispatch(new SendOperatorReminderEmailJob(
                                            $organization,
                                            $package,
                                            $user,
                                            $assignOperatorDetails,
                                            "SeeBiz Books: We are here for your help!"
                                        ));
                                        //$this->emailLogs($user->id, $alreadyAssigned->operator_id, $organization->id,'operator_reminder');
                                    }
                                }
                            }
                        }
                    }
                    return [
                        'packagePlan'=>$packagePlan,
                        'paymentHistory'=>$paymentHistory,
                        'status'=>200
                    ];
                }else{
                    $paymentHistory = $this->organizationPaymentHistoryService->update(
                        $paymentHistory->organization_id,
                        $paymentHistory->user_id,
                        $package, null,'failed',null,
                        $paymentHistory->system_token,'stripe-reject-payment', null);
                    return [
                        'status'=>400,
                        'message'=>'Invalid Url',
                        'url'=>'payment/failed'
                    ];
                }
            }else{
                return [
                    'message'=>'Invalid Url',
                    'status'=>400
                ];
            }
        }
    }

    /* ---------------------- PayPal Payment -------------------------- */
    /**
     * Create a Organization Package Plan
     *
     * @param array $data
     * @return mixed
     */
    public function payWithPaypal($data)
    {
        $amount = 0;
        $selectedPeriod = null;
        $packagePlan = PackagePlan::where(['slug'=> $data['slug'], 'id'=> $data['packageId']])->first();
//        return $packagePlan;
        if($packagePlan){
            $plan_duration = $packagePlan->duration;
            $v = explode(' ', $plan_duration);
            $v = array_map('trim', $v);
            $setFrequency = $v[0];
            $duration = $v[1];
//            dd($setFrequency);
//            $period = '1';
            $amount = $packagePlan->price;
//          $amount = ($period == '1') ? ($amount) : ($amount*12);
            $selectedPeriod = ($duration == 'Months') ? 'MONTH' : 'YEAR';
            //$amount = ($amount*$period);
//        $vat = 1.2;
//        $amount = $amount * $vat;
//        $amount = 39;

            $plan = $this->setPlan($packagePlan);

//        $trialPaymentDefinition = $this->setTrialPaymentDefinition();
            $timestamp = strtotime(date("Y-m-d h:i:s"));
            $randomKey = str_random(5);
            $randomKey1 = str_random(5);
            $key = base64_encode($timestamp.'-'. $randomKey.'-'. $packagePlan->id.'-'.$randomKey1);

            $paymentDefinition = $this->setPaymentDefinition($amount, $selectedPeriod, $setFrequency);
            $merchantPreferences = $this->setMerchantPreference($amount, $selectedPeriod, $key);

//          $plan->setPaymentDefinitions(array($trialPaymentDefinition, $paymentDefinition));
            $plan->setPaymentDefinitions(array($paymentDefinition));
            $plan->setMerchantPreferences($merchantPreferences);
            try {
                $createdPlan = $plan->create($this->_api_context);
//            dd($createdPlan);

                try {
                    $patch = new Patch();
                    $value = new PayPalModel('{"state":"ACTIVE"}');
                    $patch->setOp('replace')
                        ->setPath('/')
                        ->setValue($value);
                    $patchRequest = new PatchRequest();
                    $patchRequest->addPatch($patch);

                    $createdPlan->update($patchRequest, $this->_api_context);

                    $patchedPlan = Plan::get($createdPlan->getId(), $this->_api_context);
                    $agreement = $this->setAgreement($patchedPlan);

                    $agreement_token = explode("token=", $agreement->getApprovalLink());

                    $this->organizationPaymentHistoryService->store(
                        request()->get('_current_user')->current_organization_id,
                        request()->get('_current_user')->id,
                        $packagePlan, null,'failed',$agreement_token[1],
                        $key, 'initial-status');

                    return [
                        'request'=>$data,
                        'amount'=>$amount,
                        'url'=>$agreement->getApprovalLink()
                    ];
                } catch (PayPalConnectionException $ex) {
                    return [
                        'error'=>$ex,
                        'getData'=>json_decode($ex->getData()),
                        'code'=>$ex->getCode()
                    ];
                } catch (\Exception $ex) {return [
                    'error'=>$ex,
                    'code'=>400
                ];
                }
                //dd($patchedPlan);
            } catch (PayPalConnectionException $ex) {
                return [
                    'error'=>$ex,
                    'getData'=>json_decode($ex->getData()),
                    'code'=>$ex->getCode()
                ];

            }catch (\Exception $ex) {
                return [
                    'error'=>$ex,
                    'code'=>400
                ];
            }
            //dd($createdPlan);
        }else{
            abort(404, 'Select Vaild Package Plan');
        }
    }

    public function setAgreement($patchedPlan){
        $startDate = date('c', time() + 3600);
        $agreement = new Agreement();
        $agreement->setName('Recursive Payment Plan')
            ->setDescription('Recursive Payment Plan Information to add payment agreement')
            ->setStartDate($startDate);

        // Set plan id
        $plan = new Plan();
        $plan->setId($patchedPlan->getId());
        $agreement->setPlan($plan);

        // Add payer type
        $payer = new Payer();
        $payer->setPaymentMethod('paypal');
        $agreement->setPayer($payer);

        try{
            $agreement = $agreement->create($this->_api_context);
//            dd($agreement);
//            dd($agreement->getApprovalLink());
            // Extract approval URL to redirect user
            $approvalUrl = $agreement->getApprovalLink();
            return $agreement;
            /*header("Location: " . $approvalUrl);
            exit();*/
        } catch (PayPalConnectionException $ex) {
            return [
                'error'=>$ex,
                'getData'=>json_decode($ex->getData()),
                'code'=>$ex->getCode()
            ];
        } catch (Exception $ex) {
            return [
                'error'=>$ex,
                'code'=>400
            ];
        }
    }

    public function setPlan($packagePlan){
        $plan = new Plan();
        $plan->setName($packagePlan->name)
            ->setDescription('Transaction deducted by Seebiz IMS on '.$packagePlan->name)
            ->setType('INFINITE');
        return $plan;
    }

    public function setTrialPaymentDefinition(){
        $trialPaymentDefinition = new PaymentDefinition();
        $trialPaymentDefinition->setName('One-off Trial Payment')
            ->setType('TRIAL')
            ->setFrequency('Week')
            ->setFrequencyInterval('2')
            ->setCycles('1')
            ->setAmount(new Currency(array(
                'value' => 0,
                'currency' => 'USD'
            )));

        return $trialPaymentDefinition;
    }

    public function setPaymentDefinition($amount,$selectedPeriod,$setFrequency){
//        $setFrequency = ($selectedPeriod == 'Month') ? '1' : '12';
        $paymentDefinition = new PaymentDefinition();
        $paymentDefinition->setName('REGULAR')
            ->setType('REGULAR')
            ->setFrequency($selectedPeriod)
            ->setFrequencyInterval($setFrequency)
            ->setCycles('0')
            ->setAmount(new Currency(array(
                'value' => $amount,
                'currency' => 'USD'
            )));

        return $paymentDefinition;
    }

    public function setMerchantPreference($amount,$selectedPeriod, $key){
        $merchantPreferences = new MerchantPreferences();
        $merchantPreferences->setReturnUrl(config('app.url').'/paymentStatus?status=success'.'&se_tok='.$key)
            ->setCancelUrl(config('app.url').'/dashboard')
            ->setAutoBillAmount('yes')
            ->setInitialFailAmountAction('CONTINUE')
            ->setMaxFailAttempts('0')
            ->setSetupFee(new Currency(array(
                'value' => $amount,
                'currency' => 'USD'
            )));

        return $merchantPreferences;
    }

    /**
     * @param $request
     * @return array
     */
    public function getPaymentStatus($request)
    {
        if (!empty($request->get('status')) && !empty($request->get('se_tok'))) {
            $system_token = $request->get('se_tok');
            $paymentHistory = OrganizationPaymentHistory::where(['system_token'=> $system_token, 'status'=> 0 ])->first();
            if($paymentHistory){
                \Stripe\Stripe::setApiKey(config('stripe.stripe_key'));
                $package = PackagePlan::where('id', '=', $paymentHistory->package_plan_id)->first();
                if($request->get('status') == "success") {

                    $token = $request->get('token');
                    $selectedPeriod = $request->get('selectedPeriod');
                    $agreement = new Agreement();
                    try {
                        // Execute agreement
                        $agreement_response = $agreement->execute($paymentHistory->agreement_token, $this->_api_context);
                        DB::beginTransaction();
                        $packagePlan = $this->organizationPackagePlanService->store(
                            $paymentHistory->organization_id,
                            $paymentHistory->user_id,
                            $package, 'regular');

                        $updatePaymentHistory = $this->organizationPaymentHistoryService->update(
                            $paymentHistory->organization_id,
                            $paymentHistory->user_id,
                            $package, $packagePlan['PackagePlanHistory'],'success',
                            $paymentHistory->agreement_token, $paymentHistory->system_token,'payPal-accept-payment',
                            $agreement_response
                        );
                        DB::commit();
                        $organization = Organization::where('id' , '=', $paymentHistory->organization_id)->first();
                        $user = User::where('id', $paymentHistory->user_id)->first();
                        //dd($agreement_response);
                        if($organization && $user && $agreement_response->state == 'Active'){
                            // send upgradation and down gradation mail from here
                            $orgPlansHistory = OrganizationPackagePlanHistory::where('organization_id', $organization->id)->latest('created_at')->get();
                            $orgPaymentHistory = OrganizationPaymentHistory::where(['organization_id'=> $organization->id, 'payment_status'=>'success'])->get();
                            //$orgPaymentHistories = OrganizationPaymentHistory::where(['organization_id'=> $organization->id])->whereIn('payment_status', ['success', 'suspend'])->orderBy('created_at', 'desc')->get();
                            $orgPaymentHistories = OrganizationPaymentHistory::where(['organization_id'=> $organization->id])->whereIn('payment_status', ['success'])->orderBy('created_at', 'desc')->get();
                            // if user not purchased package for first time

                            if(count($orgPaymentHistory) > 1){
                                //var_dump(count($orgPaymentHistories));
                                $newPlan = $orgPlansHistory[0];
                                $oldPlan = $orgPlansHistory[1];
                                $count = 0;

                                foreach ($orgPaymentHistories as $oldHistory){
                                    $count++;
                                    if($count == 1){
                                        continue;
                                    }
                                    if($oldHistory->payment_status == 'success'){
                                        if($oldHistory->response_status == "PayPal") {
                                            $agreementStateDescriptor = new AgreementStateDescriptor();
                                            //$agreementStateDescriptor->setNote("Suspending the agreement");
                                            $agreementStateDescriptor->setNote("Cancelling the agreement");
                                            $createdAgreement = null;
                                            $oldagreement = null;
                                            $storeResponse = null;
                                            $api_context = null;
                                            $storeResponse = json_decode($oldHistory->response);
                                            $createdAgreement = $storeResponse->id;
                                            $paypal_conf = config('paypal');
                                            $api_context = new ApiContext(new OAuthTokenCredential(
                                                    $paypal_conf['client_id'],
                                                    $paypal_conf['secret'])
                                            );
                                            $api_context->setConfig($paypal_conf['settings']);

                                            try {
                                                $oldagreement = Agreement::get($createdAgreement, $api_context);
                                                //var_dump($oldagreement->id);
                                                //$oldagreement->suspend($agreementStateDescriptor, $api_context);
                                                $oldagreement->cancel($agreementStateDescriptor, $api_context);
                                                $agreement = Agreement::get($oldagreement->getId(), $api_context);
                                                //$oldHistory->payment_status = 'suspend';
                                                $oldHistory->payment_status = 'cancell';
                                                $oldHistory->save();
                                            } catch (Exception $ex) {
                                                //var_dump($oldHistory->id);
                                                //var_dump($ex);
                                                $oldHistory->payment_status = 'cancell';
                                                $oldHistory->save();
                                                continue;
                                            }
                                        }
                                        // cancel stripe subscriptions here
                                        else if ($oldHistory->response_status == "Stripe"){
                                            if ($oldHistory->stripe_subscription_id){
                                                try {
                                                    $subscription = \Stripe\Subscription::retrieve($oldHistory->stripe_subscription_id);
                                                    $subscription->cancel();
                                                }catch (\Exception $ex) {
                                                    $oldHistory->payment_status = 'cancell';
                                                    $oldHistory->save();
                                                    //continue;
                                                }
                                            }
                                            if ($oldHistory->schedule_subscription_id){
                                                cancelScheduleSubscriptionStripe($oldHistory->schedule_subscription_id);
                                            }
                                            $oldHistory->payment_status = 'cancell';
                                            $oldHistory->save();
                                        }
                                    }
                                }
                                $assignedOperatorId = AdminAssignOperator::where('user_id',$user->id)->first();

                                $emailStatus = $this->checkEmailService->checkEmail($user->email);
                                if($emailStatus['status']) {
                                    if ($assignedOperatorId) {
                                        $assignedOperatorDetails = AdminUser::where('id', $assignedOperatorId->operator_id)->first();
                                        if ($orgPlansHistory[0]->is_down_grade_plan == 1) {
                                            // send downgrade email from here
                                            $this->sendPackagePlanMail('Package Downgraded Successfully!', $packagePlan, $newPlan, $oldPlan,
                                                $organization, $user, $assignedOperatorDetails, 'downgrade', $paymentHistory);
                                            //$this->createPackagePlanMailLogs($user, $organization, $newPlan, 'downgrade');
                                            //$paymentHistory->update(['email_status' => 1]);
                                        } else if ($orgPlansHistory[0]->is_up_grade_plan == 1) {
                                            // send upgrade email from here
                                            $this->sendPackagePlanMail('Package Upgraded Successfully!', $packagePlan, $newPlan, $oldPlan,
                                                $organization, $user, $assignedOperatorDetails, 'upgrade', $paymentHistory);
                                            //$this->createPackagePlanMailLogs($user, $organization, $newPlan, 'upgrade');
                                            //$paymentHistory->update(['email_status' => 1]);
                                        }
                                    }
                                }
                            }
                            // if user purchased package for first time
                            else if(count($orgPaymentHistory) == 1) {
                                $this->sendMail('Congratulations! You made it', $packagePlan, $organization, $user, false, $orgPaymentHistory[0],$paymentHistory);
                                //$paymentHistory->update(['email_status' => 1]);
                                //$this->createPackagePlanMailLogs($user, $organization, $orgPlansHistory[0], 'subscription');
                                $alreadyAssigned = AdminAssignOperator::where('user_id', $user->id)->first();
                                if($alreadyAssigned){
                                    $checkMail = EmailAssignOperatorLog::where(['organization_id'=>$organization->id, 'email_type'=>'operator_reminder'])->count();
                                    // send operator reminder mail from here
                                    if($checkMail == 0){
                                        $assignOperatorDetails = AdminUser::where(['id'=>$alreadyAssigned->operator_id])->first();
                                        $emailStatus = $this->checkEmailService->checkEmail($user->email);
                                        if($emailStatus['status']) {
                                            dispatch(new SendOperatorReminderEmailJob(
                                                $organization,
                                                $package,
                                                $user,
                                                $assignOperatorDetails,
                                                "SeeBiz Books: We are here for your help!"
                                            ));
                                            //$this->emailLogs($user->id, $alreadyAssigned->operator_id, $organization->id,'operator_reminder');
                                        }
                                    }
                                }
                            }
                        }
                        return [
                            'packagePlan'=>$packagePlan,
                            'paymentHistory'=>$paymentHistory,
                            'status'=>200
                        ];
                    } catch (PayPalConnectionException $ex) {
                        $paymentHistory = $this->organizationPaymentHistoryService->update(
                            $paymentHistory->organization_id,
                            $paymentHistory->user_id,
                            $package, null,'failed',null,
                            $paymentHistory->system_token,'payPal-reject-payment',null);
                        return [
                            'error'=>$ex,
                            'getData'=>json_decode($ex->getData()),
                            'code'=>$ex->getCode()
                        ];
                    } catch (\Exception $ex) {
                        $paymentHistory = $this->organizationPaymentHistoryService->update(
                            $paymentHistory->organization_id,
                            $paymentHistory->user_id,
                            $package, null,'failed',null,
                            $paymentHistory->system_token,'payPal-reject-payment', null);
                        return [
                            'error'=>$ex,
                            'code'=>400
                        ];
                    }
                }
                else {
                    $paymentHistory = $this->organizationPaymentHistoryService->update(
                        $paymentHistory->organization_id,
                        $paymentHistory->user_id,
                        $package, null,'failed',null,
                        $paymentHistory->system_token,'payPal-reject-payment', null);
                    return [
                        'status'=>400,
                        'message'=>'Invalid Url',
                        'url'=>'payment/failed'
                    ];
                    //                return redirect('/business/membership_plans_failed');
                    //return response()->json(['getData'=>"user canceled agreement"]);
                }
            }else{
                return [
                    'message'=>'Invalid Url',
                    'status'=>400
                ];
            }
        }
    }

    /**
     * Send mail
     *
     * @param null|string $subject
     * @param array $package
     * @param array $organization
     * @param array $user
     * @param boolean $samePackage
     * @param boolean $paymentHistory
     * @param boolean $pkg
     * @return string
     *
     * * send mail when package will be purchased 1st time
     */
    public function sendMail($subject, $package, $organization, $user, $samePackage, $pkg, $paymentHistory)
    {
        $emailStatus = $this->checkEmailService->checkEmail($user->email);
        if($emailStatus['status']) {
            $invoicePdf = \PDF::loadView('pdf.package-purchase-invoice-pdf', [
                'package' => $package,
                'organization' => $organization
            ])->stream();
            dispatch(new SendFirstPurchasedPackageEmailJob(
                $subject,
                $user,
                $organization,
                $package,
                base64_encode($invoicePdf),
                $samePackage,
                $pkg,
                $paymentHistory
            ));
        }
        return 'Sent';
    }

    /**
     * Send mail
     *
     * @param null|string $subject
     * @param array $packagePlan
     * @param array $newPlan
     * @param array $oldPlan
     * @param array $organization
     * @param array $user
     * @param array $assignedOperatorDetails
     * @param string type
     * @param string $paymentResp;
     * @return string
     *
     * send mail when package will be upgrade or down grade
     */
    public function sendPackagePlanMail($subject, $packagePlan,$newPlan, $oldPlan, $organization, $user, $assignedOperatorDetails, $type, $paymentResp)
    {
        $emailStatus = $this->checkEmailService->checkEmail($user->email);
        if($emailStatus['status']) {
            $invoicePdf = \PDF::loadView('pdf.package-purchase-invoice-pdf', [
                'package' => $packagePlan,
                'organization' => $organization
            ])->stream();
            dispatch(new SendPackagePurchaseEmailJob(
                $newPlan,
                $oldPlan,
                $user,
                $assignedOperatorDetails,
                $subject,
                base64_encode($invoicePdf),
                $type,
                $paymentResp,
                $organization->id
            ));
        }
        return 'Sent';
    }

    /**
     * Create mail logs
     *
     * @param object $user
     * @param object $organization
     * @param object $package_plan_history
     * @param string $email_type
     *
     * @return boolean
     */
    public function createPackagePlanMailLogs($user, $organization, $package_plan_history, $email_type)
    {
        PackagePlanPurchaseEmailLog::create([
            'user_id' => $user->id,
            'organization_id' => $organization->id,
            'package_plan_id' => $package_plan_history->package_plan_id,
            'organization_package_plan_history_id' => $package_plan_history->id,
            'email_type' => $email_type,
            'email_time' => date("Y-m-d H:i:s")
        ]);

        return true;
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
