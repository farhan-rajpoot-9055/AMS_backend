<?php

/**routes for account**/

Route::middleware(['role.check:Ledger@View'])->group(function () {
    Route::get('ledger', 'Ledger\LedgerController@index');
    // PDF
    Route::get('ledger/pdf', 'Ledger\LedgerController@pdf');
});



