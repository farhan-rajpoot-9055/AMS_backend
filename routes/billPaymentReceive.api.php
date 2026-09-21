<?php

/**
 * Routes for BillPaymentRecord.
 **/

Route::middleware(['role.check:BillPaymentRecord@Create'])->group(function () {
// save  attachments
    Route::post('advancepayment/bill/attachments', 'BillPaymentReceivedController@storeAttachments');
});

Route::middleware(['role.check:BillPaymentRecord@View'])->group(function () {
    Route::get( 'advancepayments/bill', 'BillPaymentReceivedController@index');
//    Route::get('advancepayment/bill/{payment_no}', 'BillPaymentReceivedController@show');
//    // PDF
//    Route::get('advancepayment/bill/{id}/pdf','BillPaymentReceivedController@pdf');
//    // Ready Payment mail
//    Route::get('advancepayment/bill/{id}/mail', 'BillPaymentReceivedController@readyMail');
//    // Send Payment mail
//    Route::post('advancepayment/bill/{id}/mail', 'BillPaymentReceivedController@sendMail');
    // activity log for payment received
    Route::get('advancepayment/bill/{id}/activity-log/{type}', 'BillPaymentReceivedController@ActivityLog');
    //download Attachments
    Route::get('advancepayment/bill/{id}/download-attachment', 'BillPaymentReceivedController@downloadAttachment');
    Route::get('advancepayment/bill/{id}/download-all', 'BillPaymentReceivedController@downloadAllAttachments');
});

Route::middleware(['role.check:BillPaymentRecord@Edit'])->group(function () {

    Route::put('advancepayment/bill/{id}/note', 'BillPaymentReceivedController@updateBillPaymentNote')->middleware('request.validation');
});

Route::middleware(['role.check:BillPaymentRecord@Delete'])->group(function () {
    Route::delete('advancepayment/bill/bulk_delete', 'BillPaymentReceivedController@bulkDestroy');
    Route::delete('advancepayment/bill/{id}', 'BillPaymentReceivedController@destroy');
    // delete Item attachment
    Route::delete('advancepayment/bill/attachment/{id}', 'BillPaymentReceivedController@destroyAttachment');
    Route::delete('advancepayment/bill/attachment/delete_all/{id}', 'BillPaymentReceivedController@destroyAllAttachments');
});