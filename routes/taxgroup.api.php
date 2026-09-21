<?php

/**
 * Routes for Group Tax
 **/

Route::middleware(['role.check:Tax@View'])->group(function () {
    // Get list of group tax
    Route::get('taxgroup', 'Tax\GroupTaxController@index');
    // Get a specific group tax
    Route::get('taxgroup/{id}', 'Tax\GroupTaxController@show');
});

Route::middleware(['role.check:Tax@Create'])->group(function () {
    // Create a group tax
    Route::post('taxgroup', 'Tax\GroupTaxController@store')->middleware('request.validation');
});

Route::middleware(['role.check:Tax@Edit'])->group(function () {
    // Get edit data of a specific group tax
    Route::get('taxgroup/{id}/edit', 'Tax\GroupTaxController@edit');
    // Update a specific group tax
    Route::put('taxgroup/{id}', 'Tax\GroupTaxController@update')->middleware('request.validation');
});

Route::middleware(['role.check:Tax@Delete'])->group(function () {
    // Delete a specific group tax
    Route::delete('taxgroup/{id}', 'Tax\GroupTaxController@destroy');
});
