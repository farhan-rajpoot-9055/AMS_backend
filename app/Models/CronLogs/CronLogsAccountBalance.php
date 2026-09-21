<?php

namespace App\Models\CronLogs;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

class CronLogsAccountBalance extends BaseModel
{
    use SoftDeletes;

    protected $table = 'cron_logs_account_balance';

    protected $fillable = [
        'organization_id',
        'account_id',
        'status',
        'balance_date'
    ];
}