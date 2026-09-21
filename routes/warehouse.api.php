<?php

/**
 * Routes for warehouse
 **/

Route::middleware(['role.check:Warehouse@Create'])->group(function () {
    // Get create data for warehouse creation
    Route::get('warehouses/create', 'WarehouseController@create');
    // Create a warehouse
    Route::post('warehouses', 'WarehouseController@store')->middleware('request.validation');
});

Route::middleware(['role.check:Warehouse@View'])->group(function () {
    // Get list of warehouse
    Route::get('warehouses', 'WarehouseController@index');
    // Get a specific warehouse
    Route::get('warehouses/{id}', 'WarehouseController@show');
});

Route::middleware(['role.check:Warehouse@Edit'])->group(function () {
    // Get edit data of a specific warehouse
    Route::get('warehouses/{id}/edit', 'WarehouseController@edit');
    // Mark a warehouse as primary
    Route::put('warehouses/{id}/markasprimary', 'WarehouseController@markAsPrimary');
    // Update a specific warehouse
    Route::put('warehouses/{id}', 'WarehouseController@update')->middleware('request.validation');
});


Route::middleware(['role.check:Warehouse@Delete'])->group(function () {
    // Delete a specific warehouse
    Route::delete('warehouses/{id}', 'WarehouseController@destroy');
    // Delete warehouses
    Route::delete('warehouses', 'WarehouseController@bulkDestroy');
});
