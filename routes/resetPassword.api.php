<?php

/**
 * Routes for reset password
 **/
Route::get('reset_password', 'ResetPasswordController@getResetPassword');
Route::post('reset_password', 'ResetPasswordController@resetPassword')->middleware('request.validation');
