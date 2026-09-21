<?php

/**
 * Routes for Role
 **/
Route::get('roles', 'RoleController@index')->middleware('role.check:Role@View');

Route::post('roles', 'RoleController@store')->middleware('role.check:Role@Create');

Route::get('roles/create', 'RoleController@create')->middleware('role.check:Role@Create');

Route::get('roles/{id}/edit', 'RoleController@edit')->middleware('role.check:Role@Edit');

Route::put('roles/{id}', 'RoleController@update')->middleware('role.check:Role@Edit');

Route::delete('roles/{id}', 'RoleController@destroy')->middleware('role.check:Role@Delete');

Route::get('currentuser/role', 'RoleController@currentUserRoles');
