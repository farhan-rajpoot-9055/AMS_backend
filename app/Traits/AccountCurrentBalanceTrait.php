<?php

namespace App\Traits;

use App\Models\Account\Account;
use App\Models\Currency\Currency;

trait AccountCurrentBalanceTrait
{
    /**
     * check journal entry
     * @param integer $accountId
     *
     * @return array
     */
    function FindAccountCurrentBalance($accountId, $onlyAmmount = false)
    {
        $organizationId = request()->get('_current_user')->current_organization_id;
        $base_currency = Currency::getOrganizationBaseCurrency();
        $trialBalance = [];
        $totalDebit = $totalCredit = 0;
            $accountForCurrentBalance = Account::with(['account_category', 'journal_entries' => function($query) use($organizationId){
                $query->with('journal')->where(['organization_id' => $organizationId]);
            }])->where('id',$accountId)->first();
            if($accountForCurrentBalance->account_category_id != null && $accountForCurrentBalance->account_type_id != null && $accountForCurrentBalance->account_subtype_id != null){
                $totalAccDebit = $totalAccCredit = $debit = $credit = 0;
                $accountType = ($accountForCurrentBalance->account_category->debit) ? 'debit' : 'credit';
                $totalAccDebit = $accountForCurrentBalance->journal_entries->where('type','=','debit')->sum('amount');
                $totalAccCredit = $accountForCurrentBalance->journal_entries->where('type','=','credit')->sum('amount');
                if($accountType == 'debit'){
                    $debit = $totalAccDebit - $totalAccCredit;
                    $credit = null;
                }else{
                    $credit = $totalAccCredit - $totalAccDebit;
                    $debit = null;
                }
                if($accountType == 'debit' && $debit < 0){
                    $credit = abs($debit);
                    $debit = null;
                }elseif($accountType == 'credit' && $credit < 0){
                    $debit = abs($credit);
                    $credit = null;
                }
                $trialBalance['account_id'] = $accountForCurrentBalance->id;
                $trialBalance['category'] = $accountForCurrentBalance->account_category_name;
                $trialBalance['type'] = $accountForCurrentBalance->account_type_name;
                $trialBalance['sub_type'] = $accountForCurrentBalance->account_subtype_name;
                $trialBalance['title'] = $accountForCurrentBalance->title;
                $trialBalance['account_no'] = $accountForCurrentBalance->account_no;
                $trialBalance['description'] = $accountForCurrentBalance->description;
                $trialBalance['account_type'] = $accountType;
                $trialBalance['debit'] = ($debit != null) ? formatNumber($debit,'price') : null;
                $trialBalance['credit'] = ($credit != null) ? formatNumber($credit,'price') : null;
                $trialBalance['currency_symbol'] = $base_currency->symbol;
                $totalDebit += $debit;
                $totalCredit += $credit;
                $amount = formatNumber($totalCredit,'price') ? formatNumber($totalCredit,'price') : formatNumber($totalDebit,'price');
                if($onlyAmmount == true){
                    return formatNumber($amount,'price');
                }else{
                    return [
                        'trial_balance' => $trialBalance,
                        'credit' => formatNumber($totalCredit,'price'),
                        'debit' => formatNumber($totalDebit,'price'),
                        'amount' => formatNumber($amount,'price')
                    ];
                }
            }else{
                return 0;
            }

        
    }
}