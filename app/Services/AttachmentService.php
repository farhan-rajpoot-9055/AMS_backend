<?php

namespace App\Services;

use App\Models\AdvancePayment\AdvancePayment;
use App\Models\Attachment;
use App\Models\Bill\Bill;
use App\Models\Bill\BillPaymentRecord;
use App\Models\Contact\Contact;
use App\Models\Estimates\Estimates;
use App\Models\Invoice\Invoice;
use App\Models\Invoice\InvoicePaymentRecord;
use App\Models\Item\Item;
use App\Models\Organization\Organization;
use App\Models\Package\Package;
use App\Models\SalesReturn\CreditNotes;
use FontLib\EOT\File;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Hash;
use ZipArchive;

class AttachmentService
{

    /**
     * Attachment upload s3 bucket
     *
     * @param array $files
     * @param string $module
     * @param string $name
     * @param integer $id
     * @return array
     */
    public function store($files, $id, $module, $name = null)
    {
        $organizationId = request()->_current_user->current_organization_id;
        $diskName = GetDiskNameByPlatformTypeById($organizationId);
        $uploadImages = [];
        if($name == null || $name == 'undefined'){
            $name = $this->getName($id, $module);
        }
        foreach($files as $f){
            $file = $f['file'];
            if ($file) {
                $restrictedExtensions = ['mp4','mov','ogg','webm','ogv','avi','mov','wmv','flv','3gp','mkv',
                    'mpeg','mpg','divx','m4v','m2ts','ts','mts','vob','swf','rm','rmvb','mpg','wma','mkv'];
                $extension = $file->getClientOriginalExtension();
                if(in_array($extension,$restrictedExtensions)){
                    abort(422,"video can't be attached");
                }
                $inc = Attachment::where(['model'=>$module, 'subject_id' => $id])->withTrashed()->count();
                if($module == 'invoice_payment' || $module == 'advance_payment'){
                    $fileName = $name.'-'.($inc+1);
//                    $fileName = str_replace(" ","",$fileName);
                    $fileNameUrl = preg_replace("/[^a-zA-Z0-9-]/", "", $name.'-'.($inc+1));
                    $filePath = 'attachments/' . request()->get('_current_user')->id .'/'.
                        request()->get('_current_user')->current_organization_id . '/' . $module .'/'. $fileNameUrl. '.' . $file->getClientOriginalExtension();
                }else{
                    $fileName = preg_replace("/[^a-zA-Z0-9-]/", "", $name.'-'.($inc+1));
                    $filePath = 'attachments/' . request()->get('_current_user')->id .'/'.
                        request()->get('_current_user')->current_organization_id . '/' . $module .'/'. $fileName. '.' . $file->getClientOriginalExtension();
                }
                Storage::disk($diskName)->put($filePath, file_get_contents($file));
                $uploadImages[] = $this->save($module, $filePath, $file->getClientOriginalExtension(), $fileName,
                    $id, request()->get('_current_user')->id,
                    request()->get('_current_user')->current_organization_id, $f['size'], $f['name']);
            }else{
                continue;
            }
        }

        return $uploadImages;
    }

    public function getName($id,$module){
        if($module == 'invoice'){
            $inv = Invoice::where('id',$id)->first();
            return $inv->invoice_no;
        }elseif($module == 'package'){
            $pkg = Package::where('id',$id)->first();
            return $pkg->package_no;
        }elseif($module == 'bill'){
            $bill = Bill::where('id',$id)->first();
            return $bill->bill_no;
        }elseif($module == 'invoice_payment'){
            $inv_pay = InvoicePaymentRecord::where('id',$id)->first();
            return "Payment # ".$inv_pay->payment_no;
        }elseif($module == 'advance_payment'){
            $adv_pay = AdvancePayment::where('id',$id)->first();
            return "Payment # ".$adv_pay->payment_no;
        }elseif($module == 'item'){
            $item = Item::where('id',$id)->first();
            return $item->sku;
        }elseif($module == 'contact'){
            $contact = Contact::where('id',$id)->first();
            return $contact->display_name;
        }elseif($module == 'estimates'){
            $estimate = Estimates::where('id',$id)->first();
            return $estimate->estimate_no;
        }elseif($module == 'credit-notes'){
            $estimate = CreditNotes::where('id',$id)->first();
            return $estimate->credit_note_no;
        }elseif($module == 'invoice_payment'){
            $bill_pay = BillPaymentRecord::where('payment_no',$id)->first();
            return "Payment # ".$bill_pay->payment_no;
        }
        else{
            return Hash::make(str_random(10));
        }
    }

    /**
     * Attachment upload s3 bucket
     *
     * @param array $files
     * @param string $module
     * @param integer $id
     * @param integer $organizationId
     * @param integer $userId
     * @param string $name
     * @param string $fileSize
     * @param string $fileOriginalName
     * @return mixed
     */
    public function cloneAttachments($files, $id, $module, $userId, $organizationId,$name = null)
    {
        $downloaded_files = [];
        $fileName =null;
        $fileExtension = null;
        $diskName = GetDiskNameByPlatformTypeById($organizationId);
        $dir = public_path('zip_downloads');
        if($name == null){
            $name = $this->getName($id, $module);
        }
            $inc = Attachment::where(['model'=>$module, 'subject_id' => $id])->withTrashed()->count();
        foreach($files as $attachments){
            $attachment = json_decode($attachments);
            $fileContents = file_get_contents($attachment->url);
//            $fileName = $name.'-'.($inc+1);
            $fileName = preg_replace("/[^a-zA-Z0-9-]/", "", $name.'-'.($inc+1));
            $fileExtension = pathinfo(basename($attachment->url), PATHINFO_EXTENSION);
            $temp_file = $dir . '/' . basename($attachment->url); // add directory path to filename
            file_put_contents($temp_file, $fileContents); // save file to temporary directory
            array_push($downloaded_files, ['name' => $fileName,'extension' => $fileExtension,
                'temp_file' => $temp_file, 'size' => $attachment->file_size, 'original_name' => $attachment->file_original_name]);
            $inc++;
        }
        foreach ($downloaded_files as $file) {
            $filePath = 'attachments/' . $userId . '/' . $organizationId . '/' . $module . '/' . $file['name'].'.' .$file['extension'];
            $fileContents = file_get_contents($file['temp_file']); // read file contents from temporary directory
            Storage::disk($diskName)->put($filePath, $fileContents);
            $uploadImages[] = $this->save($module, $filePath, $file['extension'], $file['name'],
                $id, $userId, $organizationId, $file['size'], $file['original_name']);
            unlink($file['temp_file']); // delete downloaded file from temporary directory
        }
    }

    /**
     * Attachment store
     *
     * @param string $model
     * @param string $attachment
     * @param string $attachmentType
     * @param string $fileName
     * @param integer $id
     * @param integer $current_user_id
     * @param integer $organization_id
     * @param string $fileSize
     * @param string $fileOriginalName
     * @return array
     */
    public function save($model, $attachment, $attachmentType, $fileName, $id, $current_user_id, $organization_id,
                         $fileSize, $fileOriginalName)
    {
        $savedAttachment = Attachment::create([
            'model' => $model, // it's sale order attachment or its purchase order attachment or any other module
            'attachment' => $attachment,
            'attachment_type' => $attachmentType, // its pdf or image type
            'file_name' => $fileName, // its pdf or image type
            'subject_id' => $id, // related table increment id
            'creator_id' => $current_user_id,
            'organization_id' => $organization_id,
            'file_size' => $fileSize,
            'file_original_name' => $fileOriginalName,
            'platform_type' => config('app.platform_type')
        ]);
        return $savedAttachment;
    }

    /**
     * Attachment download single file
     *
     * @param integer $id
     * @return array
     */
    public function downloadFile($id){
        $bucketUrl = null;
        $attachment = Attachment::where('id',$id)->first();
        if(!$attachment){
            abort(422, "Attachment does not exist.");
        }
        $organizationId = request()->_current_user->current_organization_id;
        $organization = Organization::where('id',$organizationId)->first();
        if($organization->created_by_platform ==  "books"){
            $bucketUrl = env('AWS_S3_BUCKET_URL', 'https://s3.us-west-2.amazonaws.com/bms.development/');
        }
        if($organization->created_by_platform == "ims"){
            $bucketUrl = env('AWS_S3_URL_IMS', 'http://s3-us-west-2.amazonaws.com/ims-development/');
        }
        $url =  $bucketUrl.$attachment->attachment;
        $url_file = file_get_contents($url);
        $fileName = $attachment->file_original_name ? $attachment->file_original_name :$attachment->file_name;
        $file = ($attachment->attachment_type != 'pdf') ?
            'data:image/jpg;base64,'.base64_encode($url_file) :
            'data:application/pdf;base64,'.base64_encode($url_file);
        return [ 'name' => $fileName, 'type' => $attachment->attachment_type, 'file' => $file ];
    }

    /**
     * Attachment download all files
     *
     * @param integer $subject_id
     * @param string $module
     * @return array
     */
    public function downloadAllFiles($subject_id,$module){
        $downloadedFileName =  null ;
        $dir = public_path('zip_downloads');
            $directoryExist = is_dir($dir);
            if ($directoryExist == false) {
                mkdir($dir, 0777, true);
            }
        $bucketUrl = null;
        foreach (glob($dir."/*.*") as $filename) {
            if (is_file($filename)) {
                unlink($filename);
            }
        }
        $organizationId = request()->_current_user->current_organization_id;
        $attachments = Attachment::where(['model' => $module, 'subject_id' => $subject_id, 'organization_id' => $organizationId])->get();
        if(count($attachments) == 0){
            abort(404, 'Attachment(s) does not exist.');
        }
        $organization = Organization::where('id',$organizationId)->first();
        if($organization->created_by_platform ==  "books"){
            $bucketUrl = env('AWS_S3_BUCKET_URL', 'https://s3.us-west-2.amazonaws.com/bms.development/');
        }
        if($organization->created_by_platform == "ims"){
            $bucketUrl = env('AWS_S3_URL_IMS', 'http://s3-us-west-2.amazonaws.com/ims-development/');
        }
        // create new zip object
        $zip = new \ZipArchive();
        $fileName = 'zip_downloads/'.strtotime("now").'.zip';
        // create a temp file & open it
        $zip->open(public_path($fileName), ZipArchive::CREATE | ZipArchive::OVERWRITE);
        // loop through each file
        foreach($attachments as $file){
            $url = $bucketUrl.$file->attachment;
            // download file
            $download_file = file_get_contents($url);
            //add it to the zip
            $zip->addFromString(basename($url),$download_file);
        }
        // close zip
        $zip->close();
        $s = file_get_contents($fileName);
        $file = 'data:application/zip;base64,'.base64_encode($s);
        //$downloadedFileName = $this->downloadedFileName($subject_id,$module, $attachments[0]);
        $downloadedFileName = implode('-', explode('-', $attachments[0]->file_name, -1));
        // unlink $fileName here
        unlink(public_path($fileName));
        return [ 'name' => $downloadedFileName, 'type' => 'zip', 'file' => $file ];
    }

   /* public function downloadedFileName($subject_id,$module,$attachments){
        $file_name = implode('-', explode('-', $attachments->file_name, -1));
        switch($module){
            case 'invoice':
                $inv = Invoice::where('id',$subject_id)->first();
                $file_name = ($inv && $inv->invoice_no) ? $inv->invoice_no : 'all_attachments';
                break;
            case 'package':
                $pkg = Package::where('id',$subject_id)->first();
                $file_name = ($pkg && $pkg->package_no) ? $pkg->package_no : 'all_attachments';
                break;
            case 'bill':
                $bill = Bill::where('id',$subject_id)->first();
                $file_name = ($bill && $bill->bill_no) ? $bill->bill_no : 'all_attachments';
                break;
            default:
                $file_name = 'all_attachments';
                break;
        }
        return $file_name;
    }*/

    /**
     * Attachment delete single file
     *
     * @param integer $id
     */
    public function destroy($id){
        $attachment = Attachment::where('id', $id)->first();
        $organizationId = request()->_current_user->current_organization_id;
        $diskName = GetDiskNameByPlatformTypeById($organizationId);
        if (!$attachment) {
            abort(422, "Attachment does not exist.");
        }
        Storage::disk($diskName)->delete($attachment->attachment);
        $attachment->delete();
    }

    /**
     * Attachment delete all files
     *
     * @param integer $subjectId
     * @param string $module
     */
    public function destroyAll($subjectId, $module){
        $attachments = Attachment::where(['model'=>$module, 'subject_id' => $subjectId])->get();
        $organizationId = request()->_current_user->current_organization_id;
        $diskName = GetDiskNameByPlatformTypeById($organizationId);
        if (count($attachments) == 0) {
            abort(422, "Attachments does not exist.");
        }
        foreach($attachments as $at){
            Storage::disk($diskName)->delete($at->attachment);
            $at->delete();
        }
    }

    /**
     * Attachment Bulk delete files
     *
     * @param integer $ids
     *
     * [63,64]
     */
    public function bulkDestroy($ids){
        $attachmentIds = collect($ids)->map(function ($value) {
            return intval($value);
        })->toArray();
        $attachments = Attachment::whereIn('id' , $attachmentIds)->get();
        $organizationId = request()->_current_user->current_organization_id;
        $diskName = GetDiskNameByPlatformTypeById($organizationId);
        if (count($attachments) == 0) {
            abort(422, "Attachments does not exist.");
        }
        foreach($attachments as $at){
            Storage::disk($diskName)->delete($at->attachment);
            Attachment::where('id', $at->id)->forceDelete();
        }
    }

}
