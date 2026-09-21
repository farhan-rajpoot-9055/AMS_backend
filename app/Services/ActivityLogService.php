<?php

namespace App\Services;

use App\Models\ActivityLog;

class ActivityLogService
{
    /**
     * Log activity
     * @param $title
     * @param $type
     * @param $subject_id
     * @param $subject
     * @param $description
     * @param $model
     * @param $modelKey
     */
    public function store($title, $type, $subject_id, $subject, $description, $model, $modelKey = null)
    {
        ActivityLog::create([
            'title' => $title,
            'description' => $description,
            'type' => $type,
            'subject_id' => $subject_id,
            'subject' => $subject,
            'model_key' => ($modelKey !== null) ? $modelKey : $subject_id,
            'model_name' => $model,
            'creator_id' => isset(request()->_current_user->id) ? request()->_current_user->id : null,
            'creator' => isset(request()->_current_user->name) ? request()->_current_user->name : null,
            'organization_id' => isset(request()->_current_user->current_organization_id) ? request()->_current_user->current_organization_id : null,
            'platform_type' => config('app.platform_type'),
        ]);
    }
}
