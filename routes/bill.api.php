<?php

/**
 * Routes For bills
 **/
Route::middleware(['module.check:bills'])->group(function () {
// get bills contact
    Route::get('bills/contact', 'Bill\BillController@getContacts')->middleware('role.check:Bill@View');
    Route::get('bills/previouspurchaseprice', 'PurchaseOrder\PurchaseOrderController@previousPurchasePrice')->middleware('role.check:Bill@View');
    Route::post('bills/previouspurchaseprice', 'PurchaseOrder\PurchaseOrderController@previousPurchasePricePost')->middleware('role.check:Bill@View');
// get bills items
    Route::get('bills/items', 'Bill\BillController@getItems')->middleware('role.check:Bill@View');
// get vendor unpaid bills
    Route::get('bills/unpaid/{id}', 'Bill\BillController@getVendorUnpaidBills')->middleware('role.check:Bill@View');

    Route::middleware(['role.check:Bill@Create'])->group(function () {
        Route::get('bills/create', 'Bill\BillController@create');
        Route::get('bills/create/billable-issued-purchaseorders/from-contacts/{vendor_id}', 'Bill\BillController@billableIssuedPurchaseOrders');
        Route::post('bills', 'Bill\BillController@billStoreUnreceived')->middleware('request.validation');
        Route::get('receives/{id}/converttobill', 'Bill\BillController@convertReceiveToBillCreateData');
        Route::post('receives/{id}/converttobill', 'Bill\BillController@purchaseOrderBillStoreReceived')->middleware('request.validation');
        // save invoice attachments
        Route::post('bills/attachments', 'Bill\BillController@storeAttachments');
        // get clone Bills data
        Route::get('bills/{id}/clone', 'Bill\BillController@clone');
    });

    Route::middleware(['role.check:Bill@Edit'])->group(function () {
        Route::get('bills/{id}/edit', 'Bill\BillController@edit');
        Route::put('bills/{id}', 'Bill\BillController@update')->middleware('request.validation');
        Route::put('bills/{id}/markasopen', 'Bill\BillController@markAsOpen');
        Route::put('bills/{id}/markasvoid', 'Bill\BillController@markAsVoid');
        Route::put('bills/{id}/converttodraft', 'Bill\BillController@converttodraft');
        // update Bill Note
        Route::put('bills/{id}/note', 'Bill\BillController@updateBillNote')->middleware('request.validation');
    });

    Route::middleware(['role.check:Bill@View'])->group(function () {
        Route::get('bills', 'Bill\BillController@index');
        Route::get('purchaseorders/{id}/bills', 'Bill\BillController@getPurchaseOrderBills');
        Route::get('bills/{id}', 'Bill\BillController@show');
        Route::get('bills/{id}/pdf', 'Bill\BillController@pdf');
        // PDF convert to JPG in Mobile
        Route::get('bills/{id}/pdfmobile','Bill\BillController@pdfMobile');
        Route::get('bills/{id}/print', 'Bill\BillController@print');
        Route::get('bills/{id}/activity-log', 'Bill\BillController@billActivityLogById');
        Route::get('bills/{id}/download-attachment', 'Bill\BillController@downloadAttachment');
        Route::get('bills/{id}/download-all', 'Bill\BillController@downloadAllAttachments');
        Route::post('bills/export', 'Bill\BillController@export');
        Route::post('bills/exportSelected', 'Bill\BillController@exportSelected');
        // Ready mail
        Route::get('bills/{id}/mail', 'Bill\BillController@readyMail');
        // Send mail
        Route::post('bills/{id}/mail', 'Bill\BillController@sendMail');
    });

    Route::middleware(['role.check:Bill@Delete'])->group(function () {
        Route::delete('bills/{id}', 'Bill\BillController@destroy');
        Route::delete('bills', 'Bill\BillController@bulkDestroy');
        // delete invoice attachment
        Route::delete('bills/attachment/{id}', 'Bill\BillController@destroyAttachment');
        Route::delete('bills/attachment/delete_all/{id}', 'Bill\BillController@destroyAllAttachments');
        // delete Jpeg from folder mobile print
        Route::delete('bills/{id}/pdfmobiledelete/{folderdate}','Bill\BillController@pdfMobileDelete');
    });
});
