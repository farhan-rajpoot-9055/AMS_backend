<?php

/**
 * Routes for Expense
 **/

// get estimate contacts
Route::get('expense/supplier', 'Expense\ExpenseController@getVendors')->middleware('role.check:Expense@View');
Route::get('expense/customer', 'Expense\ExpenseController@getCustomer')->middleware('role.check:Expense@View');

Route::middleware(['role.check:Expense@Create'])->group(function () {
    // Get a create expenses view
    Route::get('expenses/create', 'Expense\ExpenseController@create');
    // Store a expenses
    Route::post('expenses', 'Expense\ExpenseController@store');
    // Create a bulk expenses
    Route::post('bulkexpenses', 'Expense\ExpenseController@storeBulkExpense');
});

Route::middleware(['role.check:Expense@View'])->group(function () {
    // Get list of expenses
    Route::get('expenses', 'Expense\ExpenseController@index');
    // Get a specific expenses
    Route::get('expenses/{id}', 'Expense\ExpenseController@show');
});

Route::middleware(['role.check:Expense@Edit'])->group(function () {
    // Get edit data of a specific expenses
    Route::get('expenses/{id}/edit', 'Expense\ExpenseController@edit');
    // Update a specific expenses
    Route::put('expenses/{id}', 'Expense\ExpenseController@update');
});

Route::middleware(['role.check:Expense@Delete'])->group(function () {
    // Delete a specific expenses
    Route::delete('expenses/{id}', 'Expense\ExpenseController@destroy');
    Route::delete('expenses', 'Expense\ExpenseController@bulkDestroy');
});
