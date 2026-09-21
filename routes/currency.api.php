<?php

/**
 * Routes for Currency
 **/

Route::middleware(['role.check:Warehouse@View'])->group(function () {
    // organization currency list with sorting
    Route::get('currencies', 'Currency\CurrencyController@index');
});

Route::middleware(['role.check:Warehouse@Create'])->group(function () {
    //Get data required for currency create
    Route::get('currencies/create', 'Currency\CurrencyController@create');
    // organization currency create
    Route::post('currencies', 'Currency\CurrencyController@store')->middleware('request.validation');
});

Route::middleware(['role.check:Warehouse@Edit'])->group(function () {
    // fetch organization currency by id
    Route::get('currencies/{id}/edit', 'Currency\CurrencyController@edit');
    // Update currency
    Route::put('currencies/{id}', 'Currency\CurrencyController@update')->middleware('request.validation');
});

Route::middleware(['role.check:Warehouse@Delete'])->group(function () {
    // Delete currency
    Route::delete('currencies/{id}', 'Currency\CurrencyController@destroy');
});