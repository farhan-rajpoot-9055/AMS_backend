<?php

namespace App\Models\Currency;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

use Illuminate\Database\Eloquent\Factories\HasFactory;

class GlobalCurrency extends BaseModel
{
    use SoftDeletes;
    use HasFactory;

    protected $table = 'global_currencies';
    protected $fillable = [
        "name",
        "currency_code",
        "symbol",
        "exchange_rate",
        "sortorder"
    ];

}
