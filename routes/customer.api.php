<?php

/**
 * Routes for customer comment
 **/
// Create new customer comment
Route::middleware(['module.check:contact'])->group(function () {
    Route::post('customer/comment', 'Contact\ContactCommentController@create')->middleware('role.check:Customer@Create');
// Get individual or all customer comment
    Route::get('customer/comment/{customer_id}', 'Contact\ContactCommentController@get')->middleware('role.check:Customer@View');
// Delete customer comment
    Route::delete('customer/comment/{id}', 'Contact\ContactCommentController@delete')->middleware('role.check:Customer@Delete');

    /**
     * Routes for customer preference custom fields
     **/
// Get individual or all customer preference custom field
    Route::get('customer/preference/customField/{id?}', 'Contact\ContactPreferenceCustomController@get');
// Create new customer preference custom field
    Route::post('customer/preference/customField', 'Contact\ContactPreferenceCustomController@create')->middleware('request.validation');
// Update customer preference custom field
    Route::put('customer/preference/customField/{id}', 'Contact\ContactPreferenceCustomController@update')->middleware('request.validation');
// Delete customer preference custom field
    Route::delete('customer/preference/customField/{id}', 'Contact\ContactPreferenceCustomController@delete');
// save customers attachments
    Route::post('customers/attachments', 'Contact\ContactController@storeAttachments');
//get all Customers
    Route::get('customers', 'Contact\ContactController@getCustomers');
//get all Vendors
    // Route::get('suppliers', 'Contact\ContactController@getSuppliers');
//download Attachments
    Route::get('customers/{id}/download-attachment', 'Contact\ContactController@downloadAttachment');
    Route::get('customers/{id}/download-all', 'Contact\ContactController@downloadAllAttachments');
    /**
     * Routes for customer
     **/
    Route::middleware(['role.check:Customer@Create'])->group(function () {
        // Get required data to create customer
        Route::get('customers/create', 'Contact\ContactController@create');
        // Create customer
        Route::post('customers', 'Contact\ContactController@store')->middleware('request.validation');
        // get route for clone customer
        Route::get('customers/{id}/clone', 'Contact\ContactController@getCloneContactData');
        // Get required data to create customer address
        Route::get('customers/{id}/addresses/create', 'Contact\ContactAddressController@create');
        // Create customer address for a customer
        Route::post('customers/{id}/addresses', 'Contact\ContactAddressController@store')->middleware('request.validation');

        // Create new customer person of a customer
        Route::post('customers/{id}/persons', 'Contact\ContactPersonController@store')->middleware('request.validation');
        // Get CSV headers and labels
        Route::post('customers/importheader', 'Contact\ContactController@importHeader');
        // Import preview
        Route::post('customers/importpreview', 'Contact\ContactController@importPreview');
        // Import customers
        Route::post('customers/import', 'Contact\ContactController@import');
    });

    Route::middleware(['role.check:Customer@View'])->group(function () {
        // Get an unique display name
        Route::get('customers/uniquedisplayname/{displayName}', 'Contact\ContactController@checkDisplayName');
        // Ready customer email
        Route::get('customers/{id}/mail', 'Contact\ContactController@readyMail');
        // Send customer email
        Route::post('customers/{id}/mail', 'Contact\ContactController@sendMail');
        // customer statement
        Route::get('customers/{id}/statement', 'Contact\ContactController@statement');
        // Ready customer statement email
        Route::get('customers/statement/{id}/mail/{starting_date}/{ending_date}', 'Contact\ContactController@readyStatementMail');
        // Send customer statement email
        Route::post('customers/statement/{id}/mail/{starting_date}/{ending_date}', 'Contact\ContactController@sendStatementMail');
        // customers transaction history with filters
        Route::get('customers/{id}/transaction', 'Contact\ContactController@transaction');
        // customer activity log
        Route::get('customers/{id}/activity', 'ActivityLogController@contactActivity');
        // customer export
        Route::post('customers/export', 'Contact\ContactController@export');
        // customer export current view
        Route::post('customers/exportcurrentview', 'Contact\ContactController@exportCurrentView');
        // Get a specific customer
        Route::get('customers/{id}', 'Contact\ContactController@show');
        // Get list of customers
//    Route::get('customers', 'Contact\ContactController@index');


        // customer addresses of a customer
        Route::get('customers/{id}/addresses', 'Contact\ContactAddressController@index');
        // Get a specific customer address of a customer
        Route::get('customers/{customerId}/addresses/{contactAddressId}', 'Contact\ContactAddressController@show');

        // Get list of customer persons of a customer
        Route::get('customers/{customerId}/persons', 'Contact\ContactPersonController@index');
        // Get a specific customer person of a customer
        Route::get('customers/{customerId}/persons/{contactPersonId}', 'Contact\ContactPersonController@show');

        // view statement in pdf
        Route::get('customers/{id}/pdf', 'Contact\ContactController@pdf');

        // view statement in print
        Route::get('customers/{id}/print', 'Contact\ContactController@print');
    });

    Route::middleware(['role.check:Customer@Edit'])->group(function () {
        // Bulk mark as active
        Route::put('customers/active', 'Contact\ContactController@bulkMarkAsActive');
        // Bulk mark as inactive
        Route::put('customers/inactive', 'Contact\ContactController@bulkMarkAsInactive');
        // Mark as active
        Route::put('customers/{id}/active', 'Contact\ContactController@markAsActive');
        // Mark as inactive
        Route::put('customers/{id}/inactive', 'Contact\ContactController@markAsInactive');
        // Get edit data of a specific customer
        Route::get('customers/{id}/edit', 'Contact\ContactController@edit');
        // Update a customer
        Route::post('customers/{id}', 'Contact\ContactController@update')->middleware('request.validation');
        // Update customer Notes
        Route::put('customers/{id}/contact_note', 'Contact\ContactController@updateContactNote')->middleware('request.validation');

        // Mark additional address as billing or shipping address of a customer
        Route::put('customers/{customerId}/addresses/{contactAddressId}/mark/{flag}', 'Contact\ContactAddressController@markAs');
        // Get edit data of a specific customer address of a customer
        Route::get('customers/{customerId}/addresses/{contactAddressId}/edit', 'Contact\ContactAddressController@edit');
        // Update a customer address of a customer
        Route::put('customers/{customerId}/addresses/{contactAddressId}', 'Contact\ContactAddressController@update')->middleware('request.validation');

        // Make primary customer person of a customer
        Route::put('customers/{customerId}/persons/{contactPersonId}/primary', 'Contact\ContactPersonController@makePrimaryContact')->middleware('request.validation');
        // Get edit data of a specific customer person of a customer
        Route::get('customers/{customerId}/persons/{contactPersonId}/edit', 'Contact\ContactPersonController@edit');
        // Update a customer person of a customer
        Route::put('customers/{customerId}/persons/{contactPersonId}', 'Contact\ContactPersonController@update')->middleware('request.validation');
    });

    Route::middleware(['role.check:Customer@Delete'])->group(function () {
        // Delete a customer
        Route::delete('customers/{id}', 'Contact\ContactController@destroy');
        // Delete bulk customers
        Route::delete('customers', 'Contact\ContactController@bulkDestroy');

        // Delete a customer address of a customer
        Route::delete('customers/{customerId}/addresses/{contactAddressId}', 'Contact\ContactAddressController@destroy');

        // Delete a customer person of a customer
        Route::delete('customers/{customerId}/persons/{contactPersonId}', 'Contact\ContactPersonController@destroy');

        // delete Item attachment
        Route::delete('customers/attachment/{id}', 'Contact\ContactController@destroyAttachment');
        Route::delete('customers/attachment/delete_all/{id}', 'Contact\ContactController@destroyAllAttachments');
    });

});
