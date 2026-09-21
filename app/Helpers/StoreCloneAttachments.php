<?php

/**
 * Store attachments of clones records
 * @param $subjectId
 * @param $module
 * @param $organization
 * @param $orgId
 * @param $userId
 */

use App\Services\AttachmentService;
function storeClonedAttachments($clonedId,  $subjectId, $module, $orgId, $userId)
{
    $organization = DB::table('organizations')->where('id',$orgId)->first();
//    dd($organization->created_by_platform);
    $attachments = DB::table('attachments')->where('subject_id',(int)$clonedId)->where('model',$module)
        ->where('organization_id',$orgId)->get();
    if($attachments){
        $files = [];
        $bucketUrl = null;
        if($organization->created_by_platform ==  '["books"]'){
            $bucketUrl = env('AWS_S3_BUCKET_URL', 'https://s3.us-west-2.amazonaws.com/bms.development/');
        }
        if($organization->created_by_platform == '["ims"]'){
            $bucketUrl = env('AWS_S3_URL_IMS', 'http://s3-us-west-2.amazonaws.com/ims-development/');
        }

        foreach ($attachments as $attachment){
            $attachment->url =  $bucketUrl.$attachment->attachment;
            $files[] = json_encode($attachment);
        }

        // Inject AttachmentService into the helper function
        $attachmentService = app(AttachmentService::class);

        // Call the cloneAttachments function from the injected service
        $attachmentService->cloneAttachments($files, $subjectId, $module, $userId, $orgId);
    }
}