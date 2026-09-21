<?php

namespace App\Services\PackagePlan;

use App\Models\PackagePlan\OrganizationPaymentHistory;
use App\Models\PackagePlan\PackagePlan;

class OrganizationPaymentHistoryService
{
    /**
     * Create a Organization Package Plan
     *
     * @param array $data
     * @return mixed
     */
    public function store($organizationId,$ownerId,$package, $packageHistory,$paymentStatus,$payPal_token,$system_token,$reason,$reponse_status='PayPal')
    {
        $paymentHistory = OrganizationPaymentHistory::create([
            'organization_id' => $organizationId,
            'package_plan_id' => $package->id,
            'organization_package_plan_history_id' => isset($packageHistory->id) ? $packageHistory->id : null,
            'user_id' => $ownerId,
            'price' => $package->price,
            'agreement_token' => $payPal_token,
            'system_token' => $system_token,
            'reason' => $reason,
            'payment_status' => $paymentStatus,
            'response_status' => $reponse_status,
            'enabled' => 1,
            'status' => 0,
            'platform_type' => config('app.platform_type'),
        ]);

        return $paymentHistory;
    }
     /**
         * Update a Organization Package Plan
         *
         * @param array $data
         * @return mixed
         */
        public function update($organizationId,$ownerId,$package, $packageHistory,$paymentStatus,
                               $payPal_token,$system_token,$reason, $response,$reponse_status='PayPal')
        {
            $paymentHistory = OrganizationPaymentHistory::where('system_token', $system_token)->first();
            if($paymentHistory->payment_status !== 'success'){
                $stripe_subscription_id = null;
                if($reponse_status == "Stripe"){
                    $item = json_decode($response, true);
                    $stripe_subscription_id = $item['subscription'];
                }
                $paymentHistory = OrganizationPaymentHistory::where('system_token', $system_token)->update([
                    'package_plan_id' => $package->id,
                    'organization_package_plan_history_id' => isset($packageHistory->id) ? $packageHistory->id : null,
                    'price' => $package->price,
                    'reason' => $reason,
                    'payment_status' => $paymentStatus,
                    'response_status' => $reponse_status,
                    'stripe_subscription_id' => $stripe_subscription_id,
                    'response' => $response,
                    'enabled' => 1,
                    'status' => 1
                ]);
            }

            return $paymentHistory;
        }

}
