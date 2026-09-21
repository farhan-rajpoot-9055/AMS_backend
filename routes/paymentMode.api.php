<?php

// store payment mode
Route::post('paymentmethods', 'PaymentModeController@store');
// get payment mode list
Route::get('paymentmethods', 'PaymentModeController@index');
// Get a specific payment mode
Route::get('paymentmethods/{id}/edit', 'PaymentModeController@show');
// Update a specific payment mode
Route::put('paymentmethods/{id}', 'PaymentModeController@update');
// Delete a specific payment mode
Route::delete('paymentmethods/{id}', 'PaymentModeController@destroy');