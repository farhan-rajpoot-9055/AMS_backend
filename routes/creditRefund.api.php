<?php
Route::middleware(['module.check:credit-notes'])->group(function () {
//Route::middleware(['role.check:CreditRefund@Create'])->group(function () {
    Route::middleware(['role.check:CreditNote@Create'])->group(function () {
        // Get create credit refund data from credit notes
        Route::get('creditrefund/{id}/create', 'SalesReturn\CreditRefundController@create');
        // store credit refund
        Route::post('creditrefund/store', 'SalesReturn\CreditRefundController@store')->middleware('request.validation');
    });

//Route::middleware(['role.check:CreditRefund@View'])->group(function () {
    Route::middleware(['role.check:CreditNote@View'])->group(function () {
        // credit refund list
        Route::get('creditrefund/{id}/list', 'SalesReturn\CreditRefundController@list');
        // credit refund details
        Route::get('creditrefund/{id}/show', 'SalesReturn\CreditRefundController@show');
    });

//Route::middleware(['role.check:CreditRefund@Delete'])->group(function () {
    Route::middleware(['role.check:CreditNote@Delete'])->group(function () {
        // delete credit refund
        Route::delete('creditrefund/{id}', 'SalesReturn\CreditRefundController@destroy');
    });
});
