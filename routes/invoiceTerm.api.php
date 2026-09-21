<?php

/**
 * Routes for Invoice Term
 **/

Route::get('terms', 'Invoice\InvoiceTermController@index');

Route::get('terms/{id}/edit', 'Invoice\InvoiceTermController@edit');

Route::post('terms', 'Invoice\InvoiceTermController@store')->middleware('request.validation');

Route::put('terms/{id}', 'Invoice\InvoiceTermController@update')->middleware('request.validation');

Route::delete('terms/{id}', 'Invoice\InvoiceTermController@destroy');