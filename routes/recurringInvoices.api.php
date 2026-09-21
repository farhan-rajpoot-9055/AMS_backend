<?php

/**
 * Routes for Recurring Invoices 
 **/

 // get Recurring Invoice contact
 Route::get('recurring_invoice/contact', 'Invoice\RecurringInvoiceController@getContacts')->middleware('role.check:Invoice@View');
 // get  Recurring Invoice items
 Route::get('recurring_invoice/items', 'Invoice\RecurringInvoiceController@getItems')->middleware('role.check:Invoice@View');
 

Route::middleware(['role.check:Invoice@Create'])->group(function () {
    // Recurring Invoice Create
    Route::get('recurring_invoice/create', 'Invoice\RecurringInvoiceController@create');

    // Recurring Invoice Store
    Route::post('recurring_invoice', 'Invoice\RecurringInvoiceController@store');

    // Recurring Invoice Status Active/Stopped
    Route::post('recurring_invoice/{id}/{status}', 'Invoice\RecurringInvoiceController@recurringInvoiceStatus');

});

Route::middleware(['role.check:Invoice@View'])->group(function () {
    // Recurring Invoice list
    Route::get('recurring_invoice', 'Invoice\RecurringInvoiceController@index');

    // Recurring Invoice Detail
    Route::get('recurring_invoice/{id}', 'Invoice\RecurringInvoiceController@show');
});

Route::middleware(['role.check:Invoice@Edit'])->group(function () {
    // Recurring Invoice Edit
    Route::get('recurring_invoice/{id}/edit', 'Invoice\RecurringInvoiceController@edit');

    // Recurring Incoice Update
    Route::put('recurring_invoice/{id}/update', 'Invoice\RecurringInvoiceController@update');

});

Route::middleware(['role.check:Invoice@Delete'])->group(function () {
    // delete invoice
    Route::delete('recurring_invoice/{id}', 'Invoice\RecurringInvoiceController@destroy');
   
});