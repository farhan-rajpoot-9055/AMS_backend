<?php

namespace App\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;


class ImportExportLog extends BaseModel
{
    use SoftDeletes;

    protected $table = 'import_export_logs';
    
    protected $fillable = [ 'type', 'module', 'start_time', 'end_time', 'total_records', 'description', 'created_by', 'organization_id', 'platform_type' ];


    public static function createLog($type, $module, $start_time, $end_time, $total_records, $created_by, $organization_id){
        $log = ImportExportLog::create([
            'type' => $type,
            'module' => $module,
            'start_time' => $start_time,
            'end_time' => $end_time,
            'total_records' => $total_records,
            'description' => null,
            'created_by' => $created_by,
            'organization_id' => $organization_id,
            'platform_type' => config('app.platform_type')
        ]);
        return $log;
    }

}
