<?php

/**
 * Routes for sales return.
 **/

// sales return item previous sold price
Route::get('salesreturns/previoussoldprice', 'SalesReturn\SalesReturnController@previousSoldPrice')->middleware('role.check:SalesReturn@View');

Route::middleware(['role.check:SalesReturn@Create'])->group(function () {
    // get sales return create contact address list
    Route::get( 'salesreturns/create/contact/{id}/contactAddress', 'SalesReturn\SalesReturnController@contactAddressList');
    // get sales return create data
    Route::get('salesreturns/create', 'SalesReturn\SalesReturnController@create');
    // get sales return create item list
    Route::get('salesreturns/create/warehouseitemlist/{warehouseId}','SalesReturn\SalesReturnController@getSalesReturnItemList');
    // create sales return
    Route::post('salesreturns', 'SalesReturn\SalesReturnController@store')->middleware('request.validation');
    // get clone sales return data
    Route::get('salesreturns/{id}/clone', 'SalesReturn\SalesReturnController@clone');
});

Route::middleware(['role.check:SalesReturn@Edit'])->group(function () {
    // get sales return edit contact address list
    Route::get('salesreturns/edit/contact/{id}/contactAddress', 'SalesReturn\SalesReturnController@contactAddressList');
    // sales return bulk mark as confirmed
    Route::put('salesreturns/confirmed', 'SalesReturn\SalesReturnController@bulkMarkAsConfirmed');
    // sales return mark as confirmed
    Route::put('salesreturns/{id}/confirmed', 'SalesReturn\SalesReturnController@markAsConfirmed');
    // sales return mark as void
    Route::put('salesreturns/{id}/void', 'SalesReturn\SalesReturnController@markAsVoid');
    // sales return draft
    Route::put('salesreturns/{id}/draft', 'SalesReturn\SalesReturnController@convertToDraft');
    // sales return dropship
    //Route::get('salesreturns/dropship', 'SalesReturn\SalesReturnController@dropshipItems');
    // sales return backorder
    //Route::get('salesreturns/backorder', 'SalesReturn\SalesReturnController@backorderItems');
    // sales return edit data
    Route::get('salesreturns/{id}/edit', 'SalesReturn\SalesReturnController@edit');
    // update sales return
    Route::put('salesreturns/{id}', 'SalesReturn\SalesReturnController@update')->middleware('request.validation');
});
// sales return invoice list
Route::get('salesreturns/{id}/invoices','SalesReturn\SalesReturnController@SalesReturnInvoiceList')->middleware('role.check:Invoice@View');
// sales return invoice list
Route::get('salesreturns/{id}/packages','SalesReturn\SalesReturnController@SalesReturnPackageList')->middleware('role.check:Package@View');


Route::middleware(['role.check:SalesReturn@View'])->group(function () {
    // export
    Route::post('salesreturns/export', 'SalesReturn\SalesReturnController@export');
    Route::post('salesreturns/exportSelected', 'SalesReturn\SalesReturnController@exportSelected');
    /*//sales return export
    Route::post('salesreturns/export', 'SalesReturn\SalesReturn@export');
    //import header
    Route::post('salesreturns/importheader', 'SalesReturn\SalesReturnController@importHeader');*/
    // PDF
    Route::get('salesreturns/{id}/pdf','SalesReturn\SalesReturnController@pdf');
    // PDF convert to JPG in Mobile
    Route::get('salesreturns/{id}/pdfmobile','SalesReturn\SalesReturnController@pdfMobile');
    //Print
    Route::get('salesreturns/{id}/print','SalesReturn\SalesReturnController@print');
    // Ready mail
    Route::get('salesreturns/{id}/mail','SalesReturn\SalesReturnController@readyMail');
    // Send mail
    Route::post('salesreturns/{id}/mail','SalesReturn\SalesReturnController@sendMail');
    //sales return list
    Route::get('salesreturns','SalesReturn\SalesReturnController@index');
    // sales return details
    Route::get('salesreturns/{id}','SalesReturn\SalesReturnController@show');
    // get sales return edit item list
    Route::get('salesreturns/edit/warehouseitemlist/{warehouseId}', 'SalesReturn\SalesReturnController@getSalesReturnItemList');
    // activity log for invoice
    Route::get('salesreturns/{id}/activity-log', 'SalesReturn\SalesReturnController@activityLogById');
});


Route::middleware(['role.check:SalesReturn@Delete'])->group(function () {
    // delete sales return
    Route::delete('salesreturns/{id}', 'SalesReturn\SalesReturnController@destroy');
    // delete sales return
    Route::delete('salesreturns', 'SalesReturn\SalesReturnController@bulkDestroy');
    // delete Jpeg from folder mobile print
    Route::delete('salesreturns/{id}/pdfmobiledelete/{folderdate}','SalesReturn\SalesReturnController@pdfMobileDelete');
});

