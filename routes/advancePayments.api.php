<?php


/**
 * Routes For advance payments
 **/


Route::middleware(['module.check:payment-received'])->group(function () {

    Route::middleware(['role.check:PaymentReceipts@Create'])->group(function () {
        // get create data for invoice advance payment
        Route::get('advancepayment/invoice/create', 'PaymentReceivedController@createAdvancePayment');
        // search invoices for specific customer
        Route::get('advancepayment/search', 'PaymentReceivedController@searchCustomerInvoices');
        // store invoice advance payment record
        Route::post('advancepayment/invoice', 'PaymentReceivedController@storeAdvancePayment')->middleware('request.validation');
        // save invoice advance payment attachments
        Route::post('advancepayment/attachments', 'PaymentReceivedController@storeAttachments');
        // get advance payment refund data
        Route::get('advancepayment/{payment_no}/create/refund', 'PaymentReceivedController@createRefund');
    });

    Route::middleware(['role.check:PaymentReceipts@View'])->group(function () {

        Route::get('advancepayments', 'PaymentReceivedController@index');
        // get Advance Payment contact
        Route::get('advancepayment/contact', 'PaymentReceivedController@getContacts');
        // invoice payment received record details
        Route::get('advancepayment/{payment_no}', 'PaymentReceivedController@showPaymentReceived');
        // activity log for payment received
        Route::get('advancepayment/{id}/activity-log/{type}', 'PaymentReceivedController@paymentActivityLog');
        // PDF Payment Received
        Route::get('advancepayment/{payment_no}/pdf', 'PaymentReceivedController@paymentReceivedPdf');
        // PDF convert to JPG in Mobile
        Route::get('advancepayment/{payment_no}/pdfmobile', 'PaymentReceivedController@pdfMobile');
        // Ready Payment Received mail
        Route::get('advancepayment/{payment_no}/mail', 'PaymentReceivedController@readyPaymentReceivedMail');
        // Send Payment Received mail
        Route::post('advancepayment/{payment_no}/mail', 'PaymentReceivedController@sendPaymentReceivedMail');
        // Attachment Payment Received
        Route::get('advancepayment/{id}/download-attachment', 'PaymentReceivedController@downloadAttachment');
        Route::get('advancepayment/{id}/download-all', 'PaymentReceivedController@downloadAllAttachments');
    });

    Route::middleware(['role.check:PaymentReceipts@Edit'])->group(function () {
        // get advance payment edit data
        Route::get('advancepayment/{payment_no}/edit', 'PaymentReceivedController@editAdvancePayment');
        // update advance payment
        Route::put('advancepayment/{id}/update', 'PaymentReceivedController@updateAdvancePayment')->middleware('request.validation');
        // update advance payment notes
        Route::put('advancepayment/{id}/note', 'PaymentReceivedController@updatePaymentNote')->middleware('request.validation');
    });

    Route::middleware(['role.check:PaymentReceipts@Delete'])->group(function () {
        // delete invoice advance payment record
        Route::delete('advancepayment/{id}', 'PaymentReceivedController@destroyAdvancePayment');
        // invoice bulk delete
        Route::delete('advancepayment', 'PaymentReceivedController@bulkDestroy');
        // delete Jpeg from folder mobile print
        Route::delete('advancepayment/{id}/pdfmobiledelete/{folderdate}', 'PaymentReceivedController@pdfMobileDelete');
        // delete Advance Payment attachment
        Route::delete('advancepayment/attachment/{id}', 'PaymentReceivedController@destroyAttachment');
        Route::delete('advancepayment/attachment/delete_all/{id}', 'PaymentReceivedController@destroyAllAttachments');
    });
});
