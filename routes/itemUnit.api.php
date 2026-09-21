<?php

// Get all item units
Route::get('itemunits', 'Item\ItemUnitController@index');
// Create an item unit
Route::post('itemunits', 'Item\ItemUnitController@store')->middleware('request.validation');
// Delete an item unit
Route::delete('itemunits/{name}', 'Item\ItemUnitController@destroy');
