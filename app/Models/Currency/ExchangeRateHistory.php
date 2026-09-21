<?php

namespace App\Models\Currency;

use App\Models\BaseModel;

class ExchangeRateHistory extends BaseModel
{

    protected $table = 'currency_exchange_rate_histories';

    protected $fillable = [
        'base_currency_code', 'status', 'date', 'url', 'response', 'added_by',
    ];

    public static function saveExchangeRateHistory($base_currency, $url)
    {
        return ExchangeRateHistory::create([
            'base_currency_code' => $base_currency,
            'status' => 0,
            'date' => date('Y-m-d H:i:s'),
            'url' => $url,
            'response' => null,
            'added_by' => 'system'
        ]);
    }
}
