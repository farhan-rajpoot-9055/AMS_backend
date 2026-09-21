<?php

/**
 * Routes for Expense Category
 **/

Route::middleware(['role.check:expenseCategory@Create'])->group(function () {
    // Store a Expense Category
    Route::post('expensecategory', 'Expense\ExpenseCategoryController@store');
});

Route::middleware(['role.check:expenseCategory@View'])->group(function () {
    // Get list of Expense Category
    Route::get('expensecategory', 'Expense\ExpenseCategoryController@index');
    // Get a Expense Category
    Route::get('expensecategory/{id}', 'Expense\ExpenseCategoryController@show');
});

Route::middleware(['role.check:expenseCategory@Edit'])->group(function () {
    // Get edit data of a specific Expense Category
    Route::get('expensecategory/{id}/edit', 'Expense\ExpenseCategoryController@edit');
    // Bulk mark as active
    Route::put('expensecategory/active', 'Expense\ExpenseCategoryController@bulkMarkAsActive');
    // Bulk mark as inactive
    Route::put('expensecategory/inactive', 'Expense\ExpenseCategoryController@bulkMarkAsInactive');
    // Mark as active
    Route::put('category/{id}/active', 'Expense\ExpenseCategoryController@markAsActive');
    // Mark as inactive
    Route::put('expensecategory/{id}/inactive', 'Expense\ExpenseCategoryController@markAsInactive');
    // Update a specific Expense Category
    Route::put('expensecategory/{id}', 'Expense\ExpenseCategoryController@update');
});

Route::middleware(['role.check:expenseCategory@Delete'])->group(function () {
    // Delete a specific Expense Category
    Route::delete('expensecategory/{id}', 'Expense\ExpenseCategoryController@destroy');
});