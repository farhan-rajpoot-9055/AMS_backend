<?php
/**
 * Created by PhpStorm.
 * User: SB
 * Date: 29/03/2022
 * Time: 12:41 PM
 */

use Illuminate\Support\Facades\Storage;

function imagickConversion($pdf = null,$queryResult = null){
    //User Id From Request
    $user_id = request()->_current_user->id;
    //Current Date and Time
    $date = strtotime(date("Y/m/d H:i:s"));
    //Store PDF Temporary in Stroage Folder
    Storage::put('public/'.$queryResult.'_'.$user_id."_".$date.'.pdf', $pdf->output());
    $download = $pdf->download($queryResult);

    //File PDF Temporary in Stroage Folder Path
    $file = storage_path('app/public/'.$queryResult.'_'.$user_id."_".$date.'.pdf');
    //File PDF to Jpg Temporary in Stroage Folder Path
    $dir_path = storage_path('app/public/'.$queryResult.'_'.$user_id."_".$date);

    //Search Directory in Stroage Public
    if(!File::isDirectory($dir_path)){
        File::makeDirectory($dir_path, 0777, true, true);
    }
    $imagick = new \Imagick();
    $imagick->setOption('density','175');
    $imagick->setOption('resize','50%');
    $imagick->setResolution(576,576);
    $imagick->setCompressionQuality(95);
//$imagick->setimageformat("jpg");
    $imagick->readImage($file);
    $imagick->setImageAlphaChannel(Imagick::ALPHACHANNEL_REMOVE );
    $imagick->writeImages( $dir_path.'/'.$queryResult.'_'.$user_id."_".$date.'.jpg',true);
    $imagick->clear();
    $imagick->destroy();

    //iF Jpg File Create properly --- Delete pdf in folder
    $files = File::files($dir_path);
    $filecount = 0;

    if ($files !== false) {
        $filecount = count($files);
    }
    if($filecount > 0){
        File::delete($file);
    }

    //Send Path to Frontend API
    if($files) {
        foreach ($files as $file_img) {
            $file = pathinfo($file_img);
            $filename1 = $file['basename'];
            $dirname = $file['dirname'];
            $filename1 = $file['filename'];
            //$img_name['folderName'] = $queryResult.'_'.$user_id."_".$date;
            //$img_name['path'][] = url('storage/'.$queryResult.'_'.$user_id."_".$date.'/'.$filename1.'.jpg');
            $filePath = 'pdf-print/'.$user_id.'_'.$queryResult.'_'.$filename1.'.jpg';
            $img_name['path'][] = $filePath;
            $diskName = GetDiskNameByPlatformTypeById(request()->_current_user->current_organization_id);
            Storage::disk($diskName)->put($filePath,file_get_contents($file_img));
        }
    }
    else{
        $img_name[] = "Error: No Image Found";
    }
    return $img_name;
}
