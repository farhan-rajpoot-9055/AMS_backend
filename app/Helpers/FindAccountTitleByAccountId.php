<?php
use App\Models\Account\Account;


function FindAccountTitleByAccountId($accountId)
{
    $accountTitle = Account::where(['id' => $accountId])->pluck('title')->first();
    return $accountTitle;
}