<?php

/**
 * Routes for Category
 **/

Route::middleware(['role.check:Category@Create'])->group(function () {
    // Store a Category
    Route::post('category', 'Category\CategoryController@store')->middleware('request.validation');
});

Route::middleware(['role.check:Category@View'])->group(function () {
    // Get list of Category
    Route::get('category', 'Category\CategoryController@index');
    // Get a Category
    Route::get('category/{id}', 'Category\CategoryController@show');
});

Route::middleware(['role.check:Category@Edit'])->group(function () {
    // Get edit data of a specific Category
    Route::get('category/{id}/edit', 'Category\CategoryController@edit');
    // Bulk mark as active
    Route::put('category/active', 'Category\CategoryController@bulkMarkAsActive');
    // Bulk mark as inactive
    Route::put('category/inactive', 'Category\CategoryController@bulkMarkAsInactive');
    // Mark as active
    Route::put('category/{id}/active', 'Category\CategoryController@markAsActive');
    // Mark as inactive
    Route::put('category/{id}/inactive', 'Category\CategoryController@markAsInactive');
    // Update a specific Category
    Route::put('category/{id}', 'Category\CategoryController@update')->middleware('request.validation');
});

Route::middleware(['role.check:Category@Delete'])->group(function () {
    // Delete a specific Category
    Route::delete('category/{id}', 'Category\CategoryController@destroy');
});
