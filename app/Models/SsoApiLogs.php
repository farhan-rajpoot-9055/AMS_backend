<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SsoApiLogs extends Model
{
    use SoftDeletes;

    protected $table = 'sso_api_logs';

    protected $fillable = [
        'user_id',
        'user_email',
        'title',
        'api',
        'status',
        'payload',
        'response',
        'start_time',
        'end_time',
        'platform_type'
    ];

    public static function storeSsoApiLogs($userId, $userEmail, $title, $api, $status, $payload, $response){
        $ssoLogs = SsoApiLogs::create( [
            'user_id' => $userId,
            'user_email' => $userEmail,
            'title' => $title,
            'api' => $api,
            'status' => $status,
            'payload' => $payload,
            'response' => $response,
            'start_time' => date('Y-m-d H:i:s'),
            'end_time' => null,
            'platform_type' =>  'books',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ]);
        return $ssoLogs;
    }
}
