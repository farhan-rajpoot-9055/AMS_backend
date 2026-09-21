<?php

/**
 * Routes for supplier comment
 **/
// Create new supplier comment
Route::middleware(['module.check:contact'])->group(function () {
    Route::post('supplier/comment', 'Contact\ContactCommentController@create')->middleware('role.check:Supplier@Create');
// Get individual or all supplier comment
    Route::get('supplier/comment/{customer_id}', 'Contact\ContactCommentController@get')->middleware('role.check:Supplier@View');
// Delete supplier comment
    Route::delete('supplier/comment/{id}', 'Contact\ContactCommentController@delete')->middleware('role.check:Supplier@Delete');

    /**
     * Routes for supplier preference custom fields
     **/
// Get individual or all supplier preference custom field
    Route::get('supplier/preference/customField/{id?}', 'Contact\ContactPreferenceCustomController@get');
// Create new supplier preference custom field
    Route::post('supplier/preference/customField', 'Contact\ContactPreferenceCustomController@create')->middleware('request.validation');
// Update supplier preference custom field
    Route::put('supplier/preference/customField/{id}', 'Contact\ContactPreferenceCustomController@update')->middleware('request.validation');
// Delete supplier preference custom field
    Route::delete('supplier/preference/customField/{id}', 'Contact\ContactPreferenceCustomController@delete');
// save suppliers attachments
    Route::post('suppliers/attachments', 'Contact\ContactController@storeAttachments');
//get all Customers
    // Route::get('customers', 'Contact\ContactController@getCustomers');
//get all Vendors
    Route::get('suppliers', 'Contact\ContactController@getSuppliers');
//download Attachments
    Route::get('suppliers/{id}/download-attachment', 'Contact\ContactController@downloadAttachment');
    Route::get('suppliers/{id}/download-all', 'Contact\ContactController@downloadAllAttachments');
    /**
     * Routes for Supplier
     **/
    Route::middleware(['role.check:Supplier@Create'])->group(function () {
        // Get required data to create supplier
        Route::get('suppliers/create', 'Contact\ContactController@create');
        // Create Supplier
        Route::post('suppliers', 'Contact\ContactController@store')->middleware('request.validation');
        // get route for clone supplier
        Route::get('suppliers/{id}/clone', 'Contact\ContactController@getCloneContactData');
        // Get required data to create supplier address
        Route::get('suppliers/{id}/addresses/create', 'Contact\ContactAddressController@create');
        // Create supplier address for a supplier
        Route::post('suppliers/{id}/addresses', 'Contact\ContactAddressController@store')->middleware('request.validation');

        // Create new supplier person of a supplier
        Route::post('suppliers/{id}/persons', 'Contact\ContactPersonController@store')->middleware('request.validation');
        // Get CSV headers and labels
        Route::post('suppliers/importheader', 'Contact\ContactController@importHeader');
        // Import preview
        Route::post('suppliers/importpreview', 'Contact\ContactController@importPreview');
        // Import suppliers
        Route::post('suppliers/import', 'Contact\ContactController@import');
    });

    Route::middleware(['role.check:Supplier@View'])->group(function () {
        // Get an unique display name
        Route::get('suppliers/uniquedisplayname/{displayName}', 'Contact\ContactController@checkDisplayName');
        // Ready supplier email
        Route::get('suppliers/{id}/mail', 'Contact\ContactController@readyMail');
        // Send supplier email
        Route::post('suppliers/{id}/mail', 'Contact\ContactController@sendMail');
        // supplier statement
        Route::get('suppliers/{id}/statement', 'Contact\ContactController@statement');
        // Ready supplier statement email
        Route::get('suppliers/statement/{id}/mail/{starting_date}/{ending_date}', 'Contact\ContactController@readyStatementMail');
        // Send supplier statement email
        Route::post('suppliers/statement/{id}/mail/{starting_date}/{ending_date}', 'Contact\ContactController@sendStatementMail');
        // suppliers transaction history with filters
        Route::get('suppliers/{id}/transaction', 'Contact\ContactController@transaction');
        // supplier activity log
        Route::get('suppliers/{id}/activity', 'ActivityLogController@contactActivity');
        // supplier export
        Route::post('suppliers/export', 'Contact\ContactController@export');
        // supplier export current view
        Route::post('suppliers/exportcurrentview', 'Contact\ContactController@exportCurrentView');
        // Get a specific supplier
        Route::get('suppliers/{id}', 'Contact\ContactController@show');
        // Get list of suppliers
//    Route::get('suppliers', 'Contact\ContactController@index');


        // supplier addresses of a supplier
        Route::get('suppliers/{id}/addresses', 'Contact\ContactAddressController@index');
        // Get a specific supplier address of a supplier
        Route::get('suppliers/{customerId}/addresses/{contactAddressId}', 'Contact\ContactAddressController@show');

        // Get list of supplier persons of a supplier
        Route::get('suppliers/{customerId}/persons', 'Contact\ContactPersonController@index');
        // Get a specific supplier person of a supplier
        Route::get('suppliers/{customerId}/persons/{contactPersonId}', 'Contact\ContactPersonController@show');

        // view statement in pdf
        Route::get('suppliers/{id}/pdf', 'Contact\ContactController@pdf');

        // view statement in print
        Route::get('suppliers/{id}/print', 'Contact\ContactController@print');
    });

    Route::middleware(['role.check:Supplier@Edit'])->group(function () {
        // Bulk mark as active
        Route::put('suppliers/active', 'Contact\ContactController@bulkMarkAsActive');
        // Bulk mark as inactive
        Route::put('suppliers/inactive', 'Contact\ContactController@bulkMarkAsInactive');
        // Mark as active
        Route::put('suppliers/{id}/active', 'Contact\ContactController@markAsActive');
        // Mark as inactive
        Route::put('suppliers/{id}/inactive', 'Contact\ContactController@markAsInactive');
        // Get edit data of a specific supplier
        Route::get('suppliers/{id}/edit', 'Contact\ContactController@edit');
        // Update a supplier
        Route::post('suppliers/{id}', 'Contact\ContactController@update')->middleware('request.validation');
        // Update supplier Notes
        Route::put('suppliers/{id}/contact_note', 'Contact\ContactController@updateContactNote')->middleware('request.validation');

        // Mark additional address as billing or shipping address of a supplier
        Route::put('suppliers/{customerId}/addresses/{contactAddressId}/mark/{flag}', 'Contact\ContactAddressController@markAs');
        // Get edit data of a specific supplier address of a supplier
        Route::get('suppliers/{customerId}/addresses/{contactAddressId}/edit', 'Contact\ContactAddressController@edit');
        // Update a supplier address of a supplier
        Route::put('suppliers/{customerId}/addresses/{contactAddressId}', 'Contact\ContactAddressController@update')->middleware('request.validation');

        // Make primary supplier person of a supplier
        Route::put('suppliers/{customerId}/persons/{contactPersonId}/primary', 'Contact\ContactPersonController@makePrimaryContact')->middleware('request.validation');
        // Get edit data of a specific supplier person of a supplier
        Route::get('suppliers/{customerId}/persons/{contactPersonId}/edit', 'Contact\ContactPersonController@edit');
        // Update a supplier person of a supplier
        Route::put('suppliers/{customerId}/persons/{contactPersonId}', 'Contact\ContactPersonController@update')->middleware('request.validation');
    });

    Route::middleware(['role.check:Supplier@Delete'])->group(function () {
        // Delete a supplier
        Route::delete('suppliers/{id}', 'Contact\ContactController@destroy');
        // Delete bulk suppliers
        Route::delete('suppliers', 'Contact\ContactController@bulkDestroy');

        // Delete a supplier address of a supplier
        Route::delete('suppliers/{customerId}/addresses/{contactAddressId}', 'Contact\ContactAddressController@destroy');

        // Delete a supplier person of a supplier
        Route::delete('suppliers/{customerId}/persons/{contactPersonId}', 'Contact\ContactPersonController@destroy');

        // delete Item attachment
        Route::delete('suppliers/attachment/{id}', 'Contact\ContactController@destroyAttachment');
        Route::delete('suppliers/attachment/delete_all/{id}', 'Contact\ContactController@destroyAllAttachments');
    });

});
