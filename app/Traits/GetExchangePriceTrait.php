<?php
namespace App\Traits;

use App\Model\V1\Currency\Currency;
use Illuminate\Support\Facades\DB;

trait GetExchangePriceTrait
{
    private function gePaymentBasePrice($price, $invoice){
        $exchange_rate = $invoice->exchange_rate;
        $amount = formatNumber($price/$exchange_rate, 'price');
        return $amount;
    }


}