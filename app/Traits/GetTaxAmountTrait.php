<?php

namespace App\Traits;

use App\Model\V1\Store\StockUpdateApiLogs;
use App\Model\V1\Store\Store;
use App\Model\V1\Store\StoreApiLog;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Exception\RequestException;

trait GetTaxAmountTrait{
    private function getTaxAmount($itemRate,$exchangedItemRate,$taxType,$taxRate,$item,$itemQuantity,$taxId, $currencyExchangedRate = 1)
    {
        if(!$taxId){
            return ['tax_amount' => null, 'exchanged_tax_amount' => null];
        }
        $taxAmount = 0;
        $exchangedTaxAmount = 0;
        $itemVolumeQty = 0;
        if($item['tax_per_measurement'] == true){
            $itemVolumeQty = $item['pack_quantity'] * $item['volume_per_piece'];
        }
        // tax is percentage and item volumized tax is disabled
        if($taxType === 'percentage' && $itemVolumeQty === 0){
            $taxAmount = ($itemRate * $itemQuantity * $taxRate) / 100;
            $exchangedTaxAmount = ($exchangedItemRate * $itemQuantity * $taxRate) / 100;
        }
        // tax is fixed and item volumized tax is enabled
        else if($taxType === 'fixed' && $itemVolumeQty > 0){
            $taxAmount = $itemVolumeQty * $itemQuantity * $taxRate;
            $exchangedTaxAmount = $taxAmount * $currencyExchangedRate;
        }
        // if tax type is percentage and item volumized tax is enabled then it will calculate simple percentage tax
        else if($taxType === 'percentage' && $itemVolumeQty > 0){
            //$qty = $item['pack_quantity'] * $itemQuantity;
            //$taxAmount = ($itemRate * $qty * $taxRate) / 100;
            //$exchangedTaxAmount = ($exchangedItemRate * $qty * $taxRate) / 100;
            $tax_rate = $itemVolumeQty * $itemQuantity * $taxRate;
            $taxAmount = $tax_rate / 100;
            $exchangedTaxAmount = $taxAmount * $currencyExchangedRate;
            if($itemRate <= 0){
                $taxAmount = 0;
                $exchangedTaxAmount = 0;
            }
        }
        // just calculate simple percentage tax
        else{
            $taxAmount = $itemQuantity * $taxRate;
            $exchangedTaxAmount = $taxAmount * $currencyExchangedRate;
//            $taxAmount = ($itemRate * $itemQuantity * $taxRate) / 100;
//            $exchangedTaxAmount = ($exchangedItemRate * $itemQuantity * $taxRate) / 100;
        }
        return ['tax_amount' => $taxAmount, 'exchanged_tax_amount' => $exchangedTaxAmount];
    }
}
