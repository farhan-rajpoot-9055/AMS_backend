<?php

namespace App\Models\Account;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ImsBmsAccountsPivot extends Model
{
    use HasFactory;
    protected $table = 'ims_bms_accounts_pivot';
    protected  $fillable = [
        'ims_account_id',
        'ims_account_title',
        'bms_account_id',
        'bms_account_title',
        'organization_id'
    ];


    public static function store($data){
        ImsBmsAccountsPivot::create([
            'ims_account_id' => isset($data['ims_account_id']) ?$data['ims_account_id'] : null,
            'ims_account_title' => isset($data['ims_account_title']) ?$data['ims_account_title'] : null,
            'bms_account_id' => isset($data['bms_account_id']) ?$data['bms_account_id'] : null,
            'bms_account_title' => isset($data['bms_account_title']) ?$data['bms_account_title'] : null,
            'organization_id' => $data['organization_id'],
        ]);
    }
}
