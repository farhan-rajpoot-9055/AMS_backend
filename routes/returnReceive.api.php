<?php

/**
 * Routes for return receive.
 **/
Route::middleware(['role.check:ReturnRecieve@Create'])->group(function () {
    // get return receive create data
    Route::get('returnreceives/create', 'SalesReturn\ReturnReceivesController@create');
    // create return receive
    Route::post('returnreceives', 'SalesReturn\ReturnReceivesController@store')->middleware('request.validation');
    // get clone return receive data
    Route::get('returnreceives/{id}/clone', 'SalesReturn\ReturnReceivesController@clone');
});

Route::middleware(['role.check:ReturnRecieve@Edit'])->group(function () {
    // return receive bulk mark as confirmed
    Route::put('returnreceives/confirmed', 'SalesReturn\ReturnReceivesController@bulkMarkAsConfirmed');
    // return receive mark as confirmed
    Route::put('returnreceives/{id}/confirmed', 'SalesReturn\ReturnReceivesController@markAsConfirmed');
    // return receive mark as void
    Route::put('returnreceives/{id}/void', 'SalesReturn\ReturnReceivesController@markAsVoid');
    // return receive edit data
    Route::get('returnreceives/{id}/edit', 'SalesReturn\ReturnReceivesController@edit');
    // update return receive
    Route::put('returnreceives/{id}', 'SalesReturn\ReturnReceivesController@update')->middleware('request.validation');
});

Route::middleware(['role.check:ReturnRecieve@View'])->group(function () {
    Route::get('returnreceives/viewAll','SalesReturn\ReturnReceivesController@showAll');
    //return receive list
    Route::get('returnreceives','SalesReturn\ReturnReceivesController@index');
    // return receive details
    Route::get('returnreceives/{id}','SalesReturn\ReturnReceivesController@show');
    // return receive pdf
    Route::get('returnreceives/{id}/pdf','SalesReturn\ReturnReceivesController@pdf');
    // Ready mail
    Route::get('returnreceives/{id}/mail','SalesReturn\ReturnReceivesController@readyMail');
    // Send mail
    Route::post('returnreceives/{id}/mail','SalesReturn\ReturnReceivesController@sendMail');
});


Route::middleware(['role.check:ReturnRecieve@Delete'])->group(function () {
    // delete return receive
    Route::delete('returnreceives/{id}', 'SalesReturn\ReturnReceivesController@destroy');
    // delete return receive
    Route::delete('returnreceives', 'SalesReturn\ReturnReceivesController@bulkDestroy');
});

