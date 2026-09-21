<?php

/**
 * Routes for Recurring Bills 
 **/

 // get recurring_bill contact
Route::get('recurring_bill/contact', 'Bill\RecurringBillController@getContacts')->middleware('role.check:Bill@View');
// get recurring_bill items
Route::get('recurring_bill/items', 'Bill\RecurringBillController@getItems')->middleware('role.check:Bill@View');


Route::middleware(['role.check:Bill@Create'])->group(function () {
    // Recurring Bill Create
    Route::get('recurring_bill/create', 'Bill\RecurringBillController@create');

    // Recurring Bill Store
    Route::post('recurring_bill', 'Bill\RecurringBillController@recurringBillStoreUnreceived');

    // Recurring Bill Status Active/Stopped
    Route::post('recurring_bill/{id}/{status}', 'Bill\RecurringBillController@recurringBillsStatus');

});

Route::middleware(['role.check:Bill@View'])->group(function () {
    // Recurring Bill list
    Route::get('recurring_bill', 'Bill\RecurringBillController@index');

    // Recurring Bill Detail
    Route::get('recurring_bill/{id}', 'Bill\RecurringBillController@show');
});

Route::middleware(['role.check:Bill@Edit'])->group(function () {
    // Recurring Bill Edit
    Route::get('recurring_bill/{id}/edit', 'Bill\RecurringBillController@edit');

    // Recurring Incoice Update
    Route::put('recurring_bill/{id}/update', 'Bill\RecurringBillController@update');

});

Route::middleware(['role.check:Bill@Delete'])->group(function () {
    // delete invoice
    Route::delete('recurring_bill/{id}', 'Bill\RecurringBillController@destroy');
   
});