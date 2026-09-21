<?php

/**
 * Routes for User
 **/
Route::get('users', 'UserController@index')->middleware('role.check:User@View');
//for all users (invited,active,inactive)
Route::get('all-users', 'UserController@allUsers')->middleware('role.check:User@View');
Route::get('organizations/users/{id}/edit', 'UserController@organizationUserEdit')->middleware('role.check:User@Edit');
Route::put('organizations/users/{id}', 'UserController@organizationUserUpdate')->middleware('role.check:User@Edit');
Route::delete('organizations/users/{id}', 'UserController@organizationUserDelete')->middleware('role.check:User@Delete');
Route::put('user/profile', 'UserController@update');
Route::get('user/profile', 'UserController@edit');
Route::post('user/passwordreset', 'UserController@passwordReset');

// Mark as active
Route::put('user/{id}/active', 'UserController@markAsActive')->middleware('role.check:User@Edit');
// Mark as inactive
Route::put('user/{id}/inactive', 'UserController@markAsInactive')->middleware('role.check:User@Edit');