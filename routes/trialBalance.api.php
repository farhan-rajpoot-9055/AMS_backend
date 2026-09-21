<?php

/**routes for account**/

Route::middleware(['role.check:TrialBalance@View'])->group(function () {
    Route::get('trial_balance', 'TrialBalance\TrialBalanceController@index');

    // PDF
    Route::get('trial_balance/pdf', 'TrialBalance\TrialBalanceController@pdf');
});



