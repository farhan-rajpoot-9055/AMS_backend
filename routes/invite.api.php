<?php

/**
 * Routes for Invite
 **/
Route::get('invites', 'InviteController@index')->middleware('role.check:User@View');

Route::get('invites/create', 'InviteController@create')->middleware('role.check:User@Create');

Route::post('invites/{id}', 'InviteController@inviteAgain')->middleware('role.check:User@Create');

Route::post('invites', 'InviteController@inviteNewUser')->middleware('role.check:User@Create')->middleware('request.validation');

Route::get('invites/{id}/edit', 'InviteController@edit')->middleware('role.check:User@Edit');

Route::put('invites/{id}', 'InviteController@update')->middleware('role.check:User@Edit')->middleware('request.validation');

Route::delete('invites/{id}', 'InviteController@destroy')->middleware('role.check:User@Delete');