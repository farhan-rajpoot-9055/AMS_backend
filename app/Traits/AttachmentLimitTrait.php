<?php
namespace App\Traits;

use App\Models\Attachment;

trait AttachmentLimitTrait
{
    private function checkAttachmentLimit($subjectId, $module, $orgId){
        $status = true;
        $countAttachments = Attachment::where(['model' => $module, 'subject_id' => $subjectId, 'organization_id' => $orgId])->count();
        $message = null;
        if($countAttachments == config('constants.TOTAL_ATTACHMENTS_LIMIT')){
            $message = "Only allowed quantity (i.e 10 attachments) are allowed to be uploaded";
            $status = false;
        }
        return ['status' => $status, 'message' => $message];
    }
}