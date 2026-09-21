<?php

namespace App\Models\Item;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class RawItemsAssociation extends Model
{
    use SoftDeletes;
    protected $table = 'raw_item_associations';
    protected $fillable = [
        'item_id',
        'raw_item_id',
        'quantity',
        'created_by',
        'organization_id',
        'warehouse_id'
    ];
}
