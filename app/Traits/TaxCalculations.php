<?php

namespace App\Traits;
use App\Models\Tax;
use App\Models\TaxGroup;
use App\Models\TaxGroupDetails;

trait TaxCalculations
{
    // for calculation of Group Tax and Compound tax
    public function compountTax($taxGroupId,$quantity = null,$price = null)
    {
       $taxIds = TaxGroupDetails::where('tax_group_id', $taxGroupId)->pluck('tax_id')->toArray();
       $taxes =  Tax::whereIn('id',$taxIds)->get();
        $simpleTax = [];
        $compoundTax = [];
       foreach ($taxes as $tax) {

            if($tax->is_compound == 0){
                $simpleTax[] = $tax->rate;
            }
            if($tax->is_compound == 1){
                $compoundTax[] = $tax->rate;
            }
       }
        if(count($compoundTax)  != 0){
            $total = 0;
            foreach ($simpleTax as $key => $value){
                $total += $value;
            }
            $compTax = $compoundTax[0];
            $taxRate = $total * $compTax / 100;
            $totalCompound = $taxRate + $compTax;
            $totalTaxRate = $totalCompound + $total;
            return $totalAmountAndTaxRate = [
                'rate'=> $totalTaxRate
             ];
        }else{
            $total = 0;
            foreach ($simpleTax as $key => $value){
            $total += $value;
            }
            $totalTaxRate = $total;
            return $totalAmountAndTaxRate = [
                'rate'=> $totalTaxRate
             ];
        }
       
    }

    public function taxGroup($taxGroupId,$quantity,$price)
    {
        $taxIds = TaxGroupDetails::where('tax_group_id', $taxGroupId)->pluck('tax_id')->toArray();
        $taxes =  Tax::whereIn('id',$taxIds)->get();
        $totalPriceByQuantity = $quantity * $price;
        $simpleTax = [];
        $compoundTax = [];
       foreach ($taxes as $tax) {

            if($tax->is_compound == 0){
                $simpleTax[] = $tax->rate;
            }
            if($tax->is_compound == 1){
                $compoundTax[] = $tax->rate;
            }
        }
        if(count($compoundTax)  != 0){
            $totalCompoundTax =  ($totalPriceByQuantity * $compoundTax[0] /100);
            $amountAfterCompoundTax =$totalCompoundTax + $totalPriceByQuantity;
            $amountAftersimpleTax=[];
            foreach ($simpleTax as $GroupTax) {
                $totalSimpleTax[] =  $amountAfterCompoundTax * $GroupTax /100 ;
                
            }
            $toatlOfsimpleTax = array_sum($totalSimpleTax);
            $tax_rate =  $toatlOfsimpleTax + $totalCompoundTax;
            $totalAmount = ($totalPriceByQuantity * $toatlOfsimpleTax /100) + $totalCompoundTax ;
             return $totalAmountAndTaxRate = [
                'rate'=> $tax_rate,
                'total' => $totalAmount,
             ];
        }else{
            $amountAftersimpleTax=[];
            foreach ($simpleTax as $GroupTax) {
                $totalSimpleTax[] =  $totalPriceByQuantity * $GroupTax /100 ;
                
            }
            $toatlOfsimpleTax = array_sum($totalSimpleTax);
            $tax_rate =  $toatlOfsimpleTax;
            $totalAmount = ($totalPriceByQuantity * $toatlOfsimpleTax /100);
             return $totalAmountAndTaxRate = [
                'rate'=> $tax_rate,
                'total' => $totalAmount,
             ];
        }

    }
}