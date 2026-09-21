<?php

namespace App\Models;

use App\Models\Estimates\Estimates;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmailHistory extends Model
{
    use HasFactory;

    protected $table = 'email_histories';

    protected $fillable = [
        'module', 'subject_id', 'description', 'modified_version', 'send_to', 'mail_body', 'user_id', 'organization_id'
    ];

    public static function getEmailModifiedVersion($organizationId, $userId, $module, $subject_id) {
        $modifiedVersion = EmailHistory::where(["subject_id" => $subject_id, "module" => $module, "user_id" => $userId, "organization_id" => $organizationId])
            ->orderBy('modified_version', 'desc')->value('modified_version');
        $finalModifiedValue = $modifiedVersion + 1;
        Estimates::where(['id' => $subject_id, 'created_by' => $userId, "organization_id" => $organizationId])->update([
            'modified' => 'modified',
            'modified_version' => $finalModifiedValue
        ]);
        return $finalModifiedValue;
    }
}
