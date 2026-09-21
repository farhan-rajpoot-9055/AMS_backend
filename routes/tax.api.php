<?php

/**
 * Routes for Tax
 **/

Route::middleware(['role.check:Tax@View'])->group(function () {
    // Get list of tax
    Route::get('taxes', 'Tax\TaxController@index');

    // Get list of tax for books
    Route::get('taxes/books', 'Tax\TaxController@books');

    // Get a specific tax
    Route::get('taxes/{id}', 'Tax\TaxController@show');
});

Route::middleware(['role.check:Tax@Create'])->group(function () {
    // Create a tax
    Route::post('taxes', 'Tax\TaxController@store')->middleware('request.validation');
});

Route::middleware(['role.check:Tax@Edit'])->group(function () {
    // Get edit data of a specific tax
    Route::get('taxes/{id}/edit', 'Tax\TaxController@edit');
    // Update a specific tax
    Route::put('taxes/{id}', 'Tax\TaxController@update')->middleware('request.validation');
});

Route::middleware(['role.check:Tax@Delete'])->group(function () {
    // Delete a specific tax
    Route::delete('taxes/{id}', 'Tax\TaxController@destroy');
});
