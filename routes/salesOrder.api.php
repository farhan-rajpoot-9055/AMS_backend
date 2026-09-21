<?php

/**
 * Routes for sales order.
 **/
//Route::middleware(['module.check:sales-order'])->group(function () {
// sales order item previous sold price
Route::get('salesorders/previoussoldprice', 'SalesOrder\SalesOrderController@previousSoldPrice')->middleware('role.check:SalesOrder@View');

// get sales order contacts
Route::get('salesorders/contact', 'SalesOrder\SalesOrderController@getContacts')->middleware('role.check:SalesOrder@View');
// get sales order items
Route::get('salesorders/items', 'SalesOrder\SalesOrderController@getItems')->middleware('role.check:SalesOrder@View');

Route::middleware(['role.check:SalesOrder@Create'])->group(function () {
    // get sales order create contact address list
    Route::get( 'salesorders/create/contact/{id}/contactAddress', 'SalesOrder\SalesOrderController@contactAddressList');
    // get sales order create data
    Route::get('salesorders/create', 'SalesOrder\SalesOrderController@create');
    // get sales order create item list
    Route::get('salesorders/create/warehouseitemlist/{warehouseId}','SalesOrder\SalesOrderController@getSalesOrderItemList');
    // create sales order
    Route::post('salesorders', 'SalesOrder\SalesOrderController@store')->middleware('request.validation');
    //store sale order against Estimate 
    Route::post('estimate/{id}/salesorders', 'SalesOrder\SalesOrderController@convertEstimateToSaleOrder')->middleware('request.validation');
    // get clone sales order data
    Route::get('salesorders/{id}/clone', 'SalesOrder\SalesOrderController@clone');
    // create sales order contact
//    Route::get('salesorders/contact', 'SalesOrder\SalesOrderController@getContacts');
});

Route::middleware(['role.check:SalesOrder@Edit'])->group(function () {
    // get sales order edit contact address list
    Route::get('salesorders/edit/contact/{id}/contactAddress', 'SalesOrder\SalesOrderController@contactAddressList');
    // sales order bulk mark as confirmed
    Route::put('salesorders/confirmed', 'SalesOrder\SalesOrderController@bulkMarkAsConfirmed');
    // sales order mark as confirmed
    Route::put('salesorders/{id}/confirmed', 'SalesOrder\SalesOrderController@markAsConfirmed');
    // sales order mark as void
    Route::put('salesorders/{id}/void', 'SalesOrder\SalesOrderController@markAsVoid');
    // sales orer dropship
    Route::get('salesorders/dropship', 'SalesOrder\SalesOrderController@dropshipItems');
    // sales orer backorder
    Route::get('salesorders/backorder', 'SalesOrder\SalesOrderController@backorderItems');
    // sales order edit data
    Route::get('salesorders/{id}/edit', 'SalesOrder\SalesOrderController@edit');
    // update sales order
    Route::put('salesorders/{id}', 'SalesOrder\SalesOrderController@update')->middleware('request.validation');
});
// sales order invoice list
Route::get('salesorders/{id}/invoices','SalesOrder\SalesOrderController@salesOrderInvoiceList')->middleware('role.check:Invoice@View');
// sales order Packages list
Route::get('salesorders/{id}/packages','SalesOrder\SalesOrderController@salesOrderPackageList')->middleware('role.check:Package@View');
// sales order Rales Returns list
Route::get('salesorders/{id}/salesreturn','SalesOrder\SalesOrderController@salesOrderSalesReturnList')->middleware('role.check:SalesReturn@View');

Route::middleware(['role.check:SalesOrder@View'])->group(function () {
    //sales order export
    Route::post('salesorders/export', 'SalesOrder\SalesOrderController@export');
    Route::post('salesorders/exportCurrentView', 'SalesOrder\SalesOrderController@exportCurrentView');
    //import header
    Route::post('salesorders/importheader', 'SalesOrder\SalesOrderController@importHeader');
    // PDF
    Route::get('salesorders/{id}/pdf','SalesOrder\SalesOrderController@pdf');
    // PDF convert to JPG in Mobile
    Route::get('salesorders/{id}/pdfmobile','SalesOrder\SalesOrderController@pdfMobile');
    // print
    Route::get('salesorders/{id}/print','SalesOrder\SalesOrderController@print');
    // Ready mail
    Route::get('salesorders/{id}/mail','SalesOrder\SalesOrderController@readyMail');
    // Send mail
    Route::post('salesorders/{id}/mail','SalesOrder\SalesOrderController@sendMail');
    //sales order list
    Route::get('salesorders','SalesOrder\SalesOrderController@index');
    // sales order details
    Route::get('salesorders/{id}','SalesOrder\SalesOrderController@show');
    // get sales order edit item list
    Route::get('salesorders/edit/warehouseitemlist/{warehouseId}', 'SalesOrder\SalesOrderController@getSalesOrderItemList');
    // gte sales order activity
    Route::get('salesorders/{id}/activity', 'ActivityLogController@saleOrderActivity');
});

Route::middleware(['role.check:SalesOrder@Delete'])->group(function () {
    // delete sales order
    Route::delete('salesorders/{id}', 'SalesOrder\SalesOrderController@destroy');
    // delete sales order
    Route::delete('salesorders', 'SalesOrder\SalesOrderController@bulkDestroy');
    // delete Jpeg from folder mobile print
    Route::delete('salesorders/{orderid}/pdfmobiledelete/{folderdate}','SalesOrder\SalesOrderController@pdfMobileDelete');
});

//});
