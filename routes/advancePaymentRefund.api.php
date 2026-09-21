<?php

Route::middleware(['role.check:InvoicePaymentRecord@Create'])->group(function () {
    // Get create advance payment refund data from advance payment
    Route::get('advancerefund/{id}/create', 'PaymentRefundController@create');
    // store advance payment refund
    Route::post('advancerefund/store', 'PaymentRefundController@store')->middleware('request.validation');
});

Route::middleware(['role.check:InvoicePaymentRecord@View'])->group(function () {
    // advance payment refund list
    Route::get('advancerefund/{id}/list', 'PaymentRefundController@list');
    // advance payment refund details
    Route::get('advancerefund/{id}/show', 'PaymentRefundController@show');
});

Route::middleware(['role.check:InvoicePaymentRecord@Delete'])->group(function () {
    // delete advance payment refund
    Route::delete('advancerefund/{id}', 'PaymentRefundController@destroy');
});
