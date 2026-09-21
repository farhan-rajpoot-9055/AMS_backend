<?php

namespace App\Services;

use App\Models\EmailHistory;

class EmailHistoryService
{
    /**
     * email history
     * @param $module
     * @param $subject_id
     * @param $description
     * @param $version
     * @param $send_to
     * @param $mail_body
     * @param $userId
     * @param $organizationId
     */
    public function store($module, $subject_id, $description, $version, $send_to, $mail_body, $userId, $organizationId)
    {
        EmailHistory::insert([
            'module' => $module,
            'subject_id' => $subject_id,
            'description' => $description,
            'modified_version' => $version,
            'send_to' => $send_to,
            'mail_body' => $mail_body,
            'user_id' => isset($userId) ? $userId : null,
            'organization_id' => isset($organizationId) ? $organizationId : null,
            'created_at' => now()
        ]);
    }
}
