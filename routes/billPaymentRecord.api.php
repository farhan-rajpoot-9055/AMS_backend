<?php

/**
 * Routes for BillPaymentRecord.
 **/

Route::middleware(['module.check:bill-payments'])->group(function () {
    Route::middleware(['role.check:BillPaymentRecord@Create'])->group(function () {
        Route::get( 'bills/{id}/paymentrecords/create', 'Bill\BillPaymentRecordController@billPaymentRecordCreate');
        Route::post('bills/{id}/paymentrecords', 'Bill\BillPaymentRecordController@billPaymentRecordStore')->middleware('request.validation');
    });
});

Route::middleware(['module.check:bill-payments'])->group(function () {
    Route::middleware(['role.check:BillPaymentRecord@View'])->group(function () {
        Route::get('bills/{id}/paymentrecords', 'Bill\BillPaymentRecordController@billPaymentRecordList');
        Route::get('billpaymentrecords/{id}', 'Bill\BillPaymentRecordController@show');
        // PDF
        Route::get('billpaymentrecords/{id}/pdf', 'Bill\BillPaymentRecordController@pdf');
        // Ready Payment mail
        Route::get('billpaymentrecords/{id}/mail', 'Bill\BillPaymentRecordController@readyMail');
        // Send Payment mail
        Route::post('billpaymentrecords/{id}/mail', 'Bill\BillPaymentRecordController@sendMail');
    });
    Route::delete('paymentrecords/{id}', 'Bill\BillPaymentRecordController@destroy')->middleware('role.check:BillPaymentRecord@Delete');
});

