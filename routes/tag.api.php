<?php

/**
 * Routes for Tag
 **/

Route::middleware(['role.check:Tag@Create'])->group(function () {
    // Store a Tag
    Route::post('tags', 'Tag\TagController@store')->middleware('request.validation');
});

Route::middleware(['role.check:Tag@View'])->group(function () {
    // Get list of Tag
    Route::get('tags', 'Tag\TagController@index');
    // Get a specific Tag
    Route::get('tags/{id}', 'Tag\TagController@show');
});

Route::middleware(['role.check:Tag@Edit'])->group(function () {
    // Get edit data of a specific Tag
    Route::get('tags/{id}/edit', 'Tag\TagController@edit');
    // Mark as active
    Route::put('tags/{id}/active', 'Tag\TagController@markAsActive');
    // Mark as inactive
    Route::put('tags/{id}/inactive', 'Tag\TagController@markAsInactive');
    // Update a specific Tag
    Route::put('tags/{id}', 'Tag\TagController@update')->middleware('request.validation');
});

Route::middleware(['role.check:Tag@Delete'])->group(function () {
    // Delete a specific Tag
    Route::delete('tags/{id}', 'Tag\TagController@destroy');
});
