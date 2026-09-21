<?php
namespace App\Traits;

use App\Models\SsoApiLogs;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Exception\RequestException;

trait SsoTrait
{
//    private function getSSODetailsForIMS(){
//        $url = env('SSO_URL').'/getAdOnStatus?adOnKey=ims';
    private function getSSODetailsForBOOKS(){
        $url = env('SSO_URL').'/getAdOnStatus?adOnKey=books';
        $ssoApiLog = SsoApiLogs::storeSsoApiLogs(
            null, null, 'get_sso_details_for_ims(books)', 'GET '.$url,
            null, null, null
        );
        try {
            $client = new Client();
            $result = $client->get($url, [
                'headers' => [
                    'Content-Type' => 'application/json',
                    'accept' => 'application/json'
                ],
            ]);
            if (200 != $result->getStatusCode()) {
                $ssoApiLog->update([ 'status' => false, 'response' => json_encode($result), 'end_time' => date('Y-m-d H:i:s')]);
                return ['code' => $result->getStatusCode(), 'message' => 'Something went wrong'];
            }
            $data = $result->getBody();
            $ssoApiLog->update([ 'status' => true, 'response' => (string) $data, 'end_time' => date('Y-m-d H:i:s') ]);
            return ['code' => $result->getStatusCode(), 'message' => 'sso details found', 'data' => (string) $data];
        } catch (RequestException $e) {
            $message = $e->getMessage();
            /* $exp = explode("response:",$message);
             $mes = json_decode($exp[1], true);*/
            $ssoApiLog->update([ 'status' => false, 'response' => json_encode(['message' => $message, 'error' => $e->getCode()]), 'end_time' => date('Y-m-d H:i:s')]);
            return ['code' => $e->getCode(), 'message' => $message, 'error' => $e];
        }
    }

    // verify jwt_sso token from sso
    private function verifyJwtSSO($token){
        $data= ["intermediateToken"=> $token];
        $url = env('SSO_URL').'/verifytoken';
        $ssoApiLog = SsoApiLogs::storeSsoApiLogs(
            null, null, 'verify_jwt_sso(books)', 'POST '.$url,
            null, null, null
        );
        try {
            $client = new Client();
            $result = $client->post($url, [
                'headers' => [
                    'Content-Type' => 'application/json'
                ],
                'body' => json_encode($data)
            ]);
            if (200 != $result->getStatusCode()) {
                if(201 == $result->getStatusCode()){
                    $ssoApiLog->update([ 'status' => false, 'response' => json_encode($result), 'end_time' => date('Y-m-d H:i:s') ]);
                    return ['code' => $result->getStatusCode(), 'message' => 'Unprocessable Id'];
                }
                return ['code' => $result->getStatusCode(), 'message' => 'Something went wrong'];
            }
            $data = $result->getBody();
            $ssoApiLog->update([ 'status' => true, 'response' => (string) $data, 'end_time' => date('Y-m-d H:i:s') ]);
            return ['code' => $result->getStatusCode(), 'data' => (string) $data];
        } catch (RequestException $e) {
            $message = $e->getMessage();
            /*$exp = explode("response:",$message);
            $mes = json_decode($exp[1], true);*/
            $ssoApiLog->update([ 'status' => false, 'response' => json_encode(['message' => $message, 'error' => $e->getCode()]), 'end_time' => date('Y-m-d H:i:s')]);
            return ['code' => $e->getCode(), 'message' => $message, 'error' => $e];
        }
    }

    // get user details from SSO
    private function getSSOUserDetails($email){
        $data= ["email"=> $email];
        $url = env('SSO_URL').'/getUser';
        $ssoApiLog = SsoApiLogs::storeSsoApiLogs(
            null, $email, 'get_sso_user_details(books)', 'POST '.$url,
            null, null, null
        );
        try {
            $client = new Client();
            $result = $client->post($url, [
                'headers' => [
                    'Content-Type' => 'application/json',
                    'accept' => 'application/json'
                ],
                'body' => json_encode($data)
            ]);
            if (200 != $result->getStatusCode()) {
                $ssoApiLog->update([ 'status' => false, 'response' => json_encode($result), 'end_time' => date('Y-m-d H:i:s') ]);
                return ['code' => $result->getStatusCode(), 'message' => 'Something went wrong'];
            }
            $data = $result->getBody();
            $ssoApiLog->update([ 'status' => true, 'response' => (string) $data, 'end_time' => date('Y-m-d H:i:s') ]);
            return ['code' => $result->getStatusCode(), 'message' => 'user details found', 'data' => (string) $data];
        } catch (RequestException $e) {
            //dd('--------------------', $e->getMessage());
            $message = $e->getMessage();
            //$exp = explode("response:",$message);
            //$mes = json_decode($exp[1], true);
            $ssoApiLog->update([ 'status' => false, 'response' => json_encode(['message' => $message, 'error' => $e->getCode()]), 'end_time' => date('Y-m-d H:i:s')]);
            return ['code' => $e->getCode(), 'message' => $message, 'error' => $e];
        }
    }

    // update invitee user details on SSO
    private function getUpdateInviteeUser($email,$name,$userId){
        $data= ["email"=> $email, 'name'=>$name];
        $url = env('SSO_URL').'/updateInviteUserName';
        $ssoApiLog = SsoApiLogs::storeSsoApiLogs(
            $userId, $email, 'get_update_invitee_user(books)', 'POST '.$url,
            null, null, null
        );
        try {
            $client = new Client();
            $result = $client->post($url, [
                'headers' => [
                    'Content-Type' => 'application/json',
                    'accept' => 'application/json'
                ],
                'body' => json_encode($data)
            ]);
            if (200 != $result->getStatusCode()) {
                $ssoApiLog->update([ 'status' => false, 'response' => json_encode($data), 'end_time' => date('Y-m-d H:i:s') ]);
                return ['code' => $result->getStatusCode(), 'message' => 'Something went wrong'];
            }
            $data = $result->getBody();
            $ssoApiLog->update([ 'status' => true, 'response' => (string) $data, 'end_time' => date('Y-m-d H:i:s') ]);
            return ['code' => $result->getStatusCode(), 'message' => 'user details found', 'data' => (string) $data];
        } catch (RequestException $e) {
            //dd('--------------------', $e->getMessage());
            $message = $e->getMessage();
            //$exp = explode("response:",$message);
            //$mes = json_decode($exp[1], true);
            $ssoApiLog->update([ 'status' => false, 'response' => json_encode(['message' => $message, 'error' => $e->getCode()]), 'end_time' => date('Y-m-d H:i:s')]);
            return ['code' => $e->getCode(), 'message' => $message, 'error' => $e];
        }
    }

    // update invitee user details on SSO
    private function updateUserOrigin($email,$userId,$type){
        $data= [
            "email"=> $email,
            "origin" => $type
        ];
        $url = env('SSO_URL').'/seebizOriginSave';
        $ssoApiLog = SsoApiLogs::storeSsoApiLogs(
            $userId, $email, 'update_user_origin(books)', 'POST '.$url,
            null, null, null
        );
        try {
            $client = new Client();
            $result = $client->post($url, [
                'headers' => [
                    'Content-Type' => 'application/json',
                    'accept' => 'application/json'
                ],
                'body' => json_encode($data)
            ]);
            if (200 != $result->getStatusCode()) {
                $ssoApiLog->update([ 'status' => false, 'response' => json_encode($result), 'end_time' => date('Y-m-d H:i:s') ]);
                return ['code' => $result->getStatusCode(), 'message' => 'Something went wrong'];
            }
            $data = $result->getBody();
            $ssoApiLog->update([ 'status' => true, 'response' => (string) $data, 'end_time' => date('Y-m-d H:i:s') ]);
            return ['code' => $result->getStatusCode(), 'message' => 'user origin update', 'data' => (string) $data];
        } catch (RequestException $e) {
            //dd('--------------------', $e->getMessage());
            $message = $e->getMessage();
            //$exp = explode("response:",$message);
            //$mes = json_decode($exp[1], true);
            $ssoApiLog->update([ 'status' => false, 'response' => json_encode(['message' => $message, 'error' => $e->getCode()]), 'end_time' => date('Y-m-d H:i:s')]);
            return ['code' => $e->getCode(), 'message' => $message, 'error' => $e];
        }
    }
}