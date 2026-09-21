<?php

/**routes for account**/



    Route::put('accounts_mapping/update', 'Account\AccountsMappingController@update');
Route::middleware(['role.check:Journal@View'])->group(function () {
    Route::get('journal', 'Journal\JournalController@index');
    // PDF
    Route::get('journal/pdf', 'Journal\JournalController@pdf');
    // print
    Route::get('journal/print', 'Journal\JournalController@print');
});





