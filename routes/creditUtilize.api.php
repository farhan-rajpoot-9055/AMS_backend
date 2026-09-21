<?php
Route::middleware(['module.check:credit-notes'])->group(function () {
//Route::middleware(['role.check:CreditUtilize@Create'])->group(function () {
    Route::middleware(['role.check:InvoicePaymentRecord@Create'])->group(function () {
        // Get create credit utilize data from invoice
        Route::get('creditutilize/{id}/create/invoice', 'SalesReturn\CreditNotesUtilizationController@creditUtilizeCreateFromInvoice');
        // Get create credit utilize data from credit notes
        Route::get('creditutilize/{id}/create/credit', 'SalesReturn\CreditNotesUtilizationController@creditUtilizeCreateFromCredit');
        // store credit utilize
        Route::post('creditutilize/store', 'SalesReturn\CreditNotesUtilizationController@store')->middleware('request.validation');
    });

//Route::middleware(['role.check:CreditUtilize@View'])->group(function () {
    Route::middleware(['role.check:InvoicePaymentRecord@View'])->group(function () {
        // invoice payment record details
        Route::get('creditutilize/{id}', 'SalesReturn\CreditNotesUtilizationController@show');
    });

//Route::middleware(['role.check:CreditUtilize@Delete'])->group(function () {
    Route::middleware(['role.check:InvoicePaymentRecord@Delete'])->group(function () {
        // delete credit utilize
        Route::delete('creditutilize/{id}', 'SalesReturn\CreditNotesUtilizationController@destroy');
    });
});
