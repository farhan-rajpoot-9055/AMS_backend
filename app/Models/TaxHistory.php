<?php

namespace App\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;
//use App\Models\Bill\BillItemDetail;
//use App\Models\Invoice\InvoiceItemDetail;

use Illuminate\Database\Eloquent\Factories\HasFactory;

class TaxHistory extends BaseModel
{
    use SoftDeletes, HasFactory;
    protected $table = 'tax_history';

    protected $fillable = [
        'tax_id', 'name', 'rate', 'authority', 'sortorder', 'start_date', 'end_date', 'created_by', 'organization_id', 'platform_type', 'is_active'
    ];

}