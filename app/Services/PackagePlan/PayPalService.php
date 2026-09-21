<?php
/**
 * Created by PhpStorm.
 * User: Muhammad Ahsan
 * Date: 28/09/2020
 * Time: 3:28 PM
 */

namespace App\Services\PackagePlan;


use PayPal\Api\Agreement;
use PayPal\Auth\OAuthTokenCredential;
use PayPal\Rest\ApiContext;

class PayPalService
{
    private $_api_context;

    public function __construct()
    {
        /** PayPal api context **/
        $paypal_conf = config('paypal');
        $this->_api_context = new ApiContext(new OAuthTokenCredential(
                $paypal_conf['client_id'],
                $paypal_conf['secret'])
        );
        $this->_api_context->setConfig($paypal_conf['settings']);
    }

    public function  getAllTransactions($token, $start_data, $end_data) {
        $agreement = new Agreement();
        $dates = array(
            'start_date' => $start_data,
            'end_date' => $end_data
        );

        $agreement_transactions = $agreement->searchTransactions($token, $dates, $this->_api_context);
        if(isset($agreement_transactions)){
            return $agreement_transactions;
        }else{
            return false;
        }

        /*$client_credentials = $this->GetAccessToken();
        if(isset($client_credentials->access_token)){
            $curl = curl_init();
            $headers = [
                'Content-Type: application/json',
                'Authorization: Bearer '.$client_credentials->access_token
        ];

            curl_setopt($curl, CURLOPT_URL, $this->URL.'payments/billing-agreements/'.$token.'/transactions?start_date='.$start_data.'&end_date='.$end_data);
            curl_setopt($curl, CURLOPT_CUSTOMREQUEST, 'GET');
            curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($curl, CURLOPT_HEADER, false);
            curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 0);
            curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
            $response = curl_exec($curl);
            if ($errno = curl_errno($curl)) {
                $error_message = curl_strerror($errno);
                return "cURL error ({$errno}):\n {$error_message}";
            }
            curl_close($curl);
            return json_decode($response);
        }else{
            return 'Invaild Client Credentials';
        }*/

    }

}