<?php

/**
 * Routes for Invoice.
 **/

Route::get('invoices/unpaid/{contact_id}', 'Invoice\InvoiceController@getCustomerUnpaidInvoices');

Route::middleware(['module.check:invoices'])->group(function () {
    // get Invoice contact
    Route::get('invoices/contact', 'Invoice\InvoiceController@getContacts')->middleware('role.check:Invoice@View');
// get Invoice items
    Route::get('invoices/items', 'Invoice\InvoiceController@getItems')->middleware('role.check:Invoice@View');

// invoice item previous sold price
    Route::get('invoice/previoussoldprice', 'SalesOrder\SalesOrderController@previousSoldPrice')->middleware('role.check:Invoice@View');
    Route::post('invoice/previoussoldprice', 'SalesOrder\SalesOrderController@previousSoldPricePost')->middleware('role.check:Invoice@View');

    Route::middleware(['role.check:Invoice@Create'])->group(function () {
        // get invoice create data
        Route::get('invoices/create', 'Invoice\InvoiceController@create');
        // store invoice
        Route::post('invoices', 'Invoice\InvoiceController@store')->middleware('request.validation');
        //store Invoice against Estimate
        Route::post('estimate/{id}/invoices', 'Invoice\InvoiceController@convertEstimateToInvoice')->middleware('request.validation');
        //get invoiceable confirmed sales orders
        Route::get('invoices/create/invoiceable-confirmed-salesorders/from-contacts/{customer_id}', 'Invoice\InvoiceController@getInvoiceableConfirmedSalesOrders');
        // save invoice attachments
        Route::post('invoices/attachments', 'Invoice\InvoiceController@storeAttachments');
        // get clone invoices data
        Route::get('invoices/{id}/clone', 'Invoice\InvoiceController@clone');
    });

    Route::middleware(['role.check:Invoice@View'])->group(function () {
        // export
        Route::post('invoices/export', 'Invoice\InvoiceController@export');
        Route::post('invoices/exportCurrentView', 'Invoice\InvoiceController@exportCurrentView');
        // get invoice list
        Route::get('invoices', 'Invoice\InvoiceController@index');
        // invoice details
        Route::get('invoices/{id}', 'Invoice\InvoiceController@show');
        // Ready mail
        Route::get('invoices/{id}/mail', 'Invoice\InvoiceController@readyMail');
        // Send mail
        Route::post('invoices/{id}/mail', 'Invoice\InvoiceController@sendMail');
        //get invoice payment records
        Route::get('invoices/{id}/payments', 'Invoice\InvoiceController@paymentRecords');
        // PDF
        Route::get('invoices/{id}/pdf', 'Invoice\InvoiceController@pdf');
        // PDF convert to JPG in Mobile
        Route::get('invoices/{id}/pdfmobile', 'Invoice\InvoiceController@pdfMobile');
        // print
        Route::get('invoices/{id}/print', 'Invoice\InvoiceController@print');
        // download attachment
        Route::get('invoices/{id}/download-attachment', 'Invoice\InvoiceController@downloadAttachment');
        // download attachment
        Route::get('invoices/{id}/download-all', 'Invoice\InvoiceController@downloadAllAttachments');
        // activity log for invoice
        Route::get('invoices/{id}/activity-log', 'Invoice\InvoiceController@invoiceActivityLogById');

    });

    Route::middleware(['role.check:Invoice@Edit'])->group(function () {
        // bulk mark as void
        Route::put('invoices/void', 'Invoice\InvoiceController@bulkMarkAsVoid');
        // bulk mark as sent
        Route::put('invoices/sent', 'Invoice\InvoiceController@bulkMarkAsSent');
        // mark as sent
        Route::put('invoices/{id}/sent', 'Invoice\InvoiceController@markAsSent');
        // mark as void
        Route::put('invoices/{id}/void', 'Invoice\InvoiceController@markAsVoid');
        // get invoice edit data
        Route::get('invoices/{id}/edit', 'Invoice\InvoiceController@edit');
        // update invoice
        Route::put('invoices/{id}/update', 'Invoice\InvoiceController@update')->middleware('request.validation');
        // update invoice terms and conditions
        Route::put('invoices/{id}/note', 'Invoice\InvoiceController@updateInvoiceNote')->middleware('request.validation');

    });

    Route::middleware(['role.check:Invoice@Delete'])->group(function () {
        // delete invoice
        Route::delete('invoices/{id}', 'Invoice\InvoiceController@destroy');
        // invoice bulk delete
        Route::delete('invoices', 'Invoice\InvoiceController@bulkDestroy');
        // delete invoice attachment
        Route::delete('invoices/attachment/{id}', 'Invoice\InvoiceController@destroyAttachment');
        Route::delete('invoices/attachment/delete_all/{id}', 'Invoice\InvoiceController@destroyAllAttachments');
        // delete Jpeg from folder mobile print
        Route::delete('invoices/{id}/pdfmobiledelete/{folderdate}', 'Invoice\InvoiceController@pdfMobileDelete');
    });


Route::middleware(['role.check:InvoicePaymentRecord@Create'])->group(function () {
    // get create data invoice payment record
    Route::get('invoicepaymentrecords/{invoice_id}/create', 'Invoice\InvoicePaymentRecordController@create');
    // store invoice payment record
    Route::post('invoicepaymentrecords', 'Invoice\InvoicePaymentRecordController@store')->middleware('request.validation');
});

Route::middleware(['role.check:InvoicePaymentRecord@View'])->group(function () {
    // get invoice list
//    Route::get('invoicepaymentrecords', 'PaymentReceivedController@index');
    // invoice payment record details
    Route::get('invoicepaymentrecords/{id}', 'Invoice\InvoicePaymentRecordController@show');
    // PDF
    Route::get('invoicepaymentrecords/{id}/pdf', 'Invoice\InvoicePaymentRecordController@pdf');
    // Ready Payment mail
    Route::get('invoice_payments/{id}/mail', 'Invoice\InvoicePaymentRecordController@readyMail');
    // Send Payment mail
    Route::post('invoice_payments/{id}/mail', 'Invoice\InvoicePaymentRecordController@sendMail');
});

Route::middleware(['role.check:InvoicePaymentRecord@Delete'])->group(function () {
    // delete invoice payment record
    Route::delete('invoicepaymentrecords/{id}', 'Invoice\InvoicePaymentRecordController@destroy');
});

Route::get('invoices/{id}/creditnotes','Invoice\InvoiceController@InvoiceCreditNotesList')->middleware('role.check:CreditNote@View');

});

