<?php

/**
 * Routes for estimates.
 **/

// estimate item previous sold price
Route::middleware(['module.check:estimates'])->group(function () {
    Route::get('estimates/previoussoldprice', 'Estimates\EstimatesController@previousSoldPrice')->middleware('role.check:Estimates@View');
    Route::post('estimates/previoussoldprice', 'Estimates\EstimatesController@previousSoldPricePost')->middleware('role.check:Estimates@View');

// get estimate contacts
    Route::get('estimates/contact', 'Estimates\EstimatesController@getContacts')->middleware('role.check:Estimates@View');
// get estimate items
    Route::get('estimates/items', 'Estimates\EstimatesController@getItems')->middleware('role.check:Estimates@View');

    Route::middleware(['role.check:Estimates@Create'])->group(function () {
        // get estimate create contact address list
        Route::get( 'estimates/create/contact/{id}/contactAddress', 'Estimates\EstimatesController@contactAddressList');
        // get estimate create data
        Route::get('estimates/create', 'Estimates\EstimatesController@create');
        // get estimate create item list
        Route::get('estimates/create/warehouseitemlist/{warehouseId}','Estimates\EstimatesController@getEstimatesItemList');
        // create estimate
        Route::post('estimates', 'Estimates\EstimatesController@store')->middleware('request.validation');
        // get clone estimate data
        Route::get('estimates/{id}/clone', 'Estimates\EstimatesController@clone');
        // create estimate contact
//    Route::get('estimates/contact', 'Estimates\EstimatesController@getContacts');
        // save estimates attachments
        Route::post('estimates/attachments', 'Estimates\EstimatesController@storeAttachments');
    });

    Route::middleware(['role.check:Estimates@Edit'])->group(function () {
        // get estimate edit contact address list
        Route::get('estimates/edit/contact/{id}/contactAddress', 'Estimates\EstimatesController@contactAddressList');
        // estimate bulk mark as confirmed
        Route::put('estimates/confirmed', 'Estimates\EstimatesController@bulkMarkAsConfirmed');
//    // estimate mark as confirmed
        Route::put('estimates/{id}/expired', 'Estimates\EstimatesController@markAsExpired');
        // estimate mark as sent
        Route::put('estimates/{id}/sent', 'Estimates\EstimatesController@markAsSent');
//     change estimate status
//    Route::put('estimates/{id}/{status}', 'Estimates\EstimatesController@changeStatus');
        // estimate mark as accept
        Route::put('estimates/{id}/accepted', 'Estimates\EstimatesController@markAsAccepted');
        // estimate mark as reject
        Route::put('estimates/{id}/rejected', 'Estimates\EstimatesController@markAsRejected');
        // update estimates terms and conditions
        Route::put('estimates/{id}/note', 'Estimates\EstimatesController@updateEstimateNote')->middleware('request.validation');
        // update estimates note
        Route::put('estimates/{id}/terms_conditions', 'Estimates\EstimatesController@updateEstimateTermsAndConditions')->middleware('request.validation');
        // sales orer dropship
        Route::get('estimates/dropship', 'Estimates\EstimatesController@dropshipItems');
        // estimate backorder
        Route::get('estimates/backorder', 'Estimates\EstimatesController@backorderItems');
        // estimate edit data
        Route::get('estimates/{id}/edit', 'Estimates\EstimatesController@edit');
        // update estimate
        Route::put('estimates/{id}', 'Estimates\EstimatesController@update')->middleware('request.validation');
    });
// estimate invoice list
    Route::get('estimates/{id}/invoices','Estimates\EstimatesController@EstimatesInvoiceList')->middleware('role.check:Invoice@View');
// estimate Packages list
    Route::get('estimates/{id}/packages','Estimates\EstimatesController@EstimatesPackageList')->middleware('role.check:Package@View');
// estimate Rales Returns list
    Route::get('estimates/{id}/salesreturn','Estimates\EstimatesController@EstimatesSalesReturnList')->middleware('role.check:SalesReturn@View');

    Route::middleware(['role.check:Estimates@View'])->group(function () {
        Route::get('estimates/pendingInvoices', 'PaymentReceivedController@createAdvancePayment');
        //estimate export
        Route::post('estimates/export', 'Estimates\EstimatesController@export');
        Route::post('estimates/exportCurrentView', 'Estimates\EstimatesController@exportCurrentView');
        //import header
        Route::post('estimates/importheader', 'Estimates\EstimatesController@importHeader');
        // PDF
        Route::get('estimates/{id}/pdf','Estimates\EstimatesController@pdf');
        // PDF convert to JPG in Mobile
        Route::get('estimates/{id}/invoices','Estimates\EstimatesController@EstimateInvoicesList');
        // PDF convert to JPG in Mobile
        Route::get('estimates/{id}/pdfmobile','Estimates\EstimatesController@pdfMobile');
        // print
        Route::get('estimates/{id}/print','Estimates\EstimatesController@print');
        // Ready mail
        Route::get('estimates/{id}/mail','Estimates\EstimatesController@readyMail');
        // Send mail
        Route::post('estimates/{id}/mail','Estimates\EstimatesController@sendMail');
        //sales order list
        Route::get('estimates','Estimates\EstimatesController@index');
        // sales order details
        Route::get('estimates/{id}','Estimates\EstimatesController@show');
        // get sales order edit item list
        Route::get('estimates/edit/warehouseitemlist/{warehouseId}', 'Estimates\EstimatesController@getEstimatesItemList');
        // gte sales order activity
        Route::get('estimates/{id}/activity', 'ActivityLogController@estimateActivity');
        //download Attachments
        Route::get('estimates/{id}/download-attachment', 'Estimates\EstimatesController@downloadAttachment');
        Route::get('estimates/{id}/download-all', 'Estimates\EstimatesController@downloadAllAttachments');
    });

    Route::middleware(['role.check:Estimates@Delete'])->group(function () {
        // delete sales order
        Route::delete('estimates/{id}', 'Estimates\EstimatesController@destroy');
        // delete sales order
        Route::delete('estimates', 'Estimates\EstimatesController@bulkDestroy');
        // delete Jpeg from folder mobile print
        Route::delete('estimates/{orderid}/pdfmobiledelete/{folderdate}','Estimates\EstimatesController@pdfMobileDelete');
        // delete Item attachment
        Route::delete('estimates/attachment/{id}', 'Estimates\EstimatesController@destroyAttachment');
        Route::delete('estimates/attachment/delete_all/{id}', 'Estimates\EstimatesController@destroyAllAttachments');
    });
});
