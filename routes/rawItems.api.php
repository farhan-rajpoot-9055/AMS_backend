<?php

/**
 * Routes for Role
 **/
Route::get('rawitems', 'Item\RawItemController@index');

Route::post('rawitems', 'Item\RawItemController@store');

Route::get('rawitems/create', 'Item\RawItemController@create');

Route::get('rawitems/{id}', 'Item\RawItemController@show');

Route::get('rawitems/{id}/edit', 'Item\RawItemController@edit');

Route::post('rawitems/{id}', 'Item\RawItemController@update');

Route::delete('rawitems/{id}', 'Item\RawItemController@destroy');

Route::delete('rawitems', 'Item\RawItemController@bulkDestroy');

Route::put('rawitems/inactive', 'Item\RawItemController@bulkMarkAsInactive');

Route::put('rawitems/active', 'Item\RawItemController@bulkMarkAsActive');

Route::put('rawitems/{id}/active', 'Item\RawItemController@markAsActive');

Route::put('rawitems/{id}/inactive', 'Item\RawItemController@markAsInactive');

Route::put('rawitems/stock/update', 'Item\RawItemController@updateOpeningStock');

Route::get('rawitems/{id}/activity', 'ActivityLogController@rawItemActivity');
