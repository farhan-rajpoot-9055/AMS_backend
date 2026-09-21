<?php
/**
 * Created by PhpStorm.
 * User: SB
 * Date: 14/12/2021
 * Time: 12:29 PM
 */
// Stripe Helper methods
// get slug for scheduled payment
 function getScheduledSlug($slug= null){
     $scheduledSlug = null;
     if (in_array($slug,config('constants.oneTimePaymentSlugs'))){
         $scheduledSlug = config('constants.scheduledSlugs.'.$slug);
     }
     return $scheduledSlug;
 }

/*   get payment mode
     Payment  => for one time payment
     subscription => for recurring payment */
 function getPaymentModeStripe($slug= null){
     $mode= null;
     if (in_array($slug,config('constants.oneTimePaymentSlugs'))){
         $mode = 'payment';
     }else{
         $mode = config('stripe.mode');
     }
     return $mode;
 }

 // get expiry time of three months package plan
 function getExpireTimeAfterThreeMonths($duration=null){
     $expireTime = null;
     $startTime = date("Y-m-d H:i:s");
     $plan_duration = $duration;
     $v = explode(' ', $plan_duration);
     $v = array_map('trim', $v);
     $duration = $v[0];
     $expireTime = date('Y-m-d',strtotime('+'.$duration.' month',strtotime($startTime)))." 23:59:59";
    return $expireTime;
 }

 // function to cancel schedule subscription on Stripe
 function cancelScheduleSubscriptionStripe($scheduleSubscriptionId){
     try{
         $response = null;
         $response = \Stripe\SubscriptionSchedule::retrieve($scheduleSubscriptionId);
         $response -> cancel();
         return $response;
     }catch(\Exception $ex){
         return $ex;
     }
  }