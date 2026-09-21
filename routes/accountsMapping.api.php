<?php

/**routes for account**/
Route::middleware(['role.check:AccountsPreference@Create'])->group(function () {

});

Route::middleware(['role.check:AccountsPreference@Edit'])->group(function () {

    Route::put('accounts_mapping/update', 'Account\AccountsMappingController@update');
});

Route::middleware(['role.check:AccountsPreference@View'])->group(function () {
    Route::get('accounts_mapping', 'Account\AccountsMappingController@create');
});

Route::middleware(['role.check:AccountsPreference@Delete'])->group(function () {

});

