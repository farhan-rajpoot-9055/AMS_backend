<?php

/**
 * Routes for organization
 **/

//organization create(get all information for organization create)
Route::get( 'organizations/create', 'OrganizationController@create' );
//organization details
Route::get( 'organizations/{id}', 'OrganizationController@show' );
//organization edit (get all information for edit)
Route::get( 'organizations/{id}/edit', 'OrganizationController@edit' );
// Add a new organization.
Route::post('organizations', 'OrganizationController@store')->middleware('request.validation');
//Route::middleware(['role.check:Organization@Edit'])->group(function () {
    // Update organization
    Route::post('organizations/{id}', 'OrganizationController@update')->middleware('request.validation');

    // organization logo update
    //Route::post('organizations/{id}/logo', 'OrganizationController@updateLogo');
//});
// organization logo delete
Route::delete('organizations/{id}/logo', 'OrganizationController@removeLogo')->middleware('role.check:Organization@Delete');

//get currency list
Route::get( 'organizations/currency/all', 'Currency\CurrencyController@getAllCurrencies' );
// current organization profile
Route::get( 'organizations/profile', 'OrganizationController@organizationProfile' );
//update organization default
Route::post( 'organizations/set_default/{id}', 'OrganizationController@organizationDefault' );
