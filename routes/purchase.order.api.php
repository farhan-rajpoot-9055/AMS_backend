<?php

/**
 * Routes for purchase orders
 **/

Route::get('purchaseorders/previouspurchaseprice', 'PurchaseOrder\PurchaseOrderController@previousPurchasePrice')->middleware('role.check:PurchaseOrder@View');
// get purchase order contact
Route::get('purchaseorders/contact', 'PurchaseOrder\PurchaseOrderController@getContacts')->middleware('role.check:PurchaseOrder@View');
// get purchase order items
Route::get('purchaseorders/items', 'PurchaseOrder\PurchaseOrderController@getItems')->middleware('role.check:PurchaseOrder@View');

Route::middleware(['role.check:PurchaseOrder@Create'])->group(function () {
    Route::get('purchaseorders/create', 'PurchaseOrder\PurchaseOrderController@create');
    Route::post('purchaseorders', 'PurchaseOrder\PurchaseOrderController@store')->middleware('request.validation');
    Route::get('purchaseorders/{id}/clone', 'PurchaseOrder\PurchaseOrderController@clone');
});

Route::middleware(['role.check:PurchaseOrder@Edit'])->group(function () {
    Route::put('purchaseorders/{id}', 'PurchaseOrder\PurchaseOrderController@update')->middleware('request.validation');
    Route::get('purchaseorders/{id}/edit', 'PurchaseOrder\PurchaseOrderController@edit');
    Route::put('purchaseorders/status/issued', 'PurchaseOrder\PurchaseOrderController@bulkMarkAsIssued');
    Route::put('purchaseorders/status/cancelled', 'PurchaseOrder\PurchaseOrderController@bulkMarkAsCancelled');
    Route::put('purchaseorders/{id}/status/cancelled', 'PurchaseOrder\PurchaseOrderController@markAsCancelled');
    Route::get('purchaseorders/{id}/cancellable-items', 'PurchaseOrder\PurchaseOrderController@getCancellableItems');
    Route::put('purchaseorders/{id}/cancel-items', 'PurchaseOrder\PurchaseOrderController@cancelItems');
    Route::put('purchaseorders/{id}/reopen-cancelled-items', 'PurchaseOrder\PurchaseOrderController@reopenCancelledItems');
    Route::put('purchaseorders/{id}/status/issued', 'PurchaseOrder\PurchaseOrderController@markAsIssued');
});

Route::middleware(['role.check:PurchaseOrder@View'])->group(function () {
    Route::get('purchaseorders', 'PurchaseOrder\PurchaseOrderController@index');
    Route::get('purchaseorders/search', 'PurchaseOrder\PurchaseOrderController@search');
    Route::get('purchaseorders/{id}', 'PurchaseOrder\PurchaseOrderController@show');
    Route::get('purchaseorders/{id}/pdf', 'PurchaseOrder\PurchaseOrderController@pdf');
    // PDF convert to JPG in Mobile
    Route::get('purchaseorders/{id}/pdfmobile','PurchaseOrder\PurchaseOrderController@pdfMobile');
    Route::get('purchaseorders/{id}/print', 'PurchaseOrder\PurchaseOrderController@print');
    Route::get('purchaseorders/{id}/activity', 'ActivityLogController@purchaseOrderActivity');
    Route::get('purchaseorders/{id}/mail', 'PurchaseOrder\PurchaseOrderController@readyMail');
    Route::post('purchaseorders/{id}/mail', 'PurchaseOrder\PurchaseOrderController@sendMail');
    Route::post('purchaseorders/export', 'PurchaseOrder\PurchaseOrderController@export');
    Route::post('purchaseorders/exportSelected', 'PurchaseOrder\PurchaseOrderController@exportSelected');
});

Route::middleware(['role.check:PurchaseOrder@Delete'])->group(function () {
    Route::delete('purchaseorders', 'PurchaseOrder\PurchaseOrderController@bulkDestroy');
    Route::delete('purchaseorders/{id}', 'PurchaseOrder\PurchaseOrderController@destroy');
    // delete Jpeg from folder mobile print
    Route::delete('purchaseorders/{id}/pdfmobiledelete/{folderdate}','PurchaseOrder\PurchaseOrderController@pdfMobileDelete');
});
