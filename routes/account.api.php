<?php

/**routes for account**/
Route::middleware(['role.check:Accounts@Create'])->group(function () {
    //Fetch account group list needed for account create
    Route::get('accounts/create', 'Account\AccountController@create');
    Route::get('accounts/types/{category_id}', 'Account\AccountController@getAccountTypes');
    Route::get('accounts/subtypes/{type_id}', 'Account\AccountController@getAccountSubTypes');
    Route::get('accounts/parent/{cat_id}/{type_id}/{subType_id}', 'Account\AccountController@getParentAccounts');
    //Creates a new inventory account
    Route::post('accounts', 'Account\AccountController@store')->middleware('request.validation');
});

// user cannot edit account
Route::middleware(['role.check:Accounts@Edit'])->group(function () {
    Route::get('accounts/{id}/edit', 'Account\AccountController@edit');
    Route::put('accounts/{id}', 'Account\AccountController@update');
    Route::put('accounts/{id}/active', 'Account\AccountController@markAsActive');
    Route::put('accounts/{id}/inactive', 'Account\AccountController@markAsInactive');
});

Route::middleware(['role.check:Accounts@View'])->group(function () {
    Route::get('accounts/system-settings', 'Account\AccountController@systemSettings');
    Route::get('accounts', 'Account\AccountController@index');
    Route::get('accounts/sub_accounts/{id}', 'Account\AccountController@getSubAccounts');
    Route::get('accounts/opening_transactions/{account_id}', 'Account\AccountController@getHasOnlyOpeningBalance');
});

Route::middleware(['role.check:Accounts@Delete'])->group(function () {
    Route::delete('accounts/{id}', 'Account\AccountController@destroy');
    Route::delete('accounts', 'Account\AccountController@bulkDestroy');
});

/**routes for account group**/

Route::middleware(['role.check:Accounts@Create'])->group(function () {
    //creates a new account group
    Route::post('accountGroups', 'Account\AccountGroupController@store')->middleware('request.validation');
});

// user cannot edit account group
/*Route::middleware(['role.check:Accounts@Edit'])->group(function () {
    Route::get('accountGroups/{id}/edit', 'V1\Account\AccountGroupController@edit');
    Route::put('accountGroups/{id}', 'V1\Account\AccountGroupController@update');
});*/

Route::middleware(['role.check:Accounts@View'])->group(function () {
    Route::get('accountGroups', 'Account\AccountGroupController@index');
});

Route::middleware(['role.check:Accounts@Delete'])->group(function () {
    Route::delete('accountGroups/{id}', 'Account\AccountGroupController@destroy');
});
