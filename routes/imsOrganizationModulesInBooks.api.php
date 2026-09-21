<?php

/**
 * Routes for Role
 **/


Route::get('modules_permissions/{id}/edit', 'ImsOrganizationModulesInBooksController@edit');

Route::put('modules_permissions/{id}', 'ImsOrganizationModulesInBooksController@update')->middleware('request.validation');

Route::delete('modules_permissions/{id}', 'ImsOrganizationModulesInBooksController@destroy');

Route::get('currentuser/modules_permissions', 'ImsOrganizationModulesInBooksController@currentUserRoles');
