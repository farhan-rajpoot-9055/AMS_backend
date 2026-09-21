<?php

namespace App\Models;

use App\Models\BaseModel;
use App\Models\Organization\Organization;
use Illuminate\Database\Eloquent\SoftDeletes;


class Attachment extends BaseModel
{
    use SoftDeletes;

    protected $table = 'attachments';
    
    protected $fillable = [ 'model', 'attachment', 'attachment_type', 'file_name', 'subject_id',
        'creator_id', 'organization_id','platform_type', 'file_original_name', 'file_size' ];


    public static function getAttachments($organizationId,$subjectId,$model){
        $attachments = Attachment::where(['model'=>$model,'subject_id' => $subjectId, 'organization_id'=>$organizationId])->get();
        return $attachments;
    }
    /**
     * @param $value
     * @return array|mixed
     */
    public function getPlatformTypeAttribute($value)
    {
        if(is_array(json_decode($value, true))){
            if(!empty($value)) {
                $decode_arr = json_decode($value);
                $value = implode(",", $decode_arr);
            }
        }
        return $value;
    }

    public function getFileSizeAttribute($value){
        if($value){
            return $this->getUnit((int)$value,2);
        }else{
            $organization = Organization::where('id',$this->organization_id)->first();
            if($organization->created_by_platform ==  "books"){
                $bucketUrl = env('AWS_S3_BUCKET_URL', 'https://s3.us-west-2.amazonaws.com/bms.development/');
            }else if($organization->created_by_platform == "ims"){
                $bucketUrl = env('AWS_S3_URL_IMS', 'http://s3-us-west-2.amazonaws.com/ims-development/');
            }
            if($bucketUrl){
                $url =  $bucketUrl.$this->attachment;
                $headers = get_headers($url, true);
                if ($headers && isset($headers['Content-Length'])) {
                    $fileSize = (int) $headers['Content-Length'];
                    Attachment::where('id',$this->id)->update(['file_size' => $fileSize]);
                    return $this->getUnit($fileSize,2);
                } else {
                    return null;
                }
            }else{
                return null;
            }
        }
    }

    public function getUnit($size, $precision = 0){
        $unit = ['Byte','KB','MB','GB','TB','PB','EB','ZB','YB'];
        for($i = 0; $size >= 1024 && $i < count($unit)-1; $i++){
            $size /= 1024;
        }
        return round($size, $precision).' '.$unit[$i];
    }

    public  function  getFileOriginalNameAttribute($value){
        if($value){
            return $value;
        }else{
            return $this->file_name;
        }
    }


}
