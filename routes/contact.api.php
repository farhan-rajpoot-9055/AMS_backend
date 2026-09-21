<?php

/**
 * Routes for contact comment
 **/
    // Contact addresses of a contact
    Route::get('contacts/{id}/addresses', 'Contact\ContactAddressController@index');
// Create new contact comment
Route::middleware(['module.check:contact'])->group(function () {
    Route::post('contact/comment', 'Contact\ContactCommentController@create')->middleware('role.check:Contact@Create');
// Get individual or all contact comment
    Route::get('contact/comment/{contact_id}', 'Contact\ContactCommentController@get')->middleware('role.check:Contact@View');
// Delete contact comment
    Route::delete('contact/comment/{id}', 'Contact\ContactCommentController@delete')->middleware('role.check:Contact@Delete');

    /**
     * Routes for contact preference custom fields
     **/
// Get individual or all contact preference custom field
    Route::get('contact/preference/customField/{id?}', 'Contact\ContactPreferenceCustomController@get');
// Create new contact preference custom field
    Route::post('contact/preference/customField', 'Contact\ContactPreferenceCustomController@create')->middleware('request.validation');
// Update contact preference custom field
    Route::put('contact/preference/customField/{id}', 'Contact\ContactPreferenceCustomController@update')->middleware('request.validation');
// Delete contact preference custom field
    Route::delete('contact/preference/customField/{id}', 'Contact\ContactPreferenceCustomController@delete');
// save $contacts attachments
    Route::post('contacts/attachments', 'Contact\ContactController@storeAttachments');
//get all Customers
    Route::get('customers', 'Contact\ContactController@getCustomers');
//get all Vendors
    Route::get('suppliers', 'Contact\ContactController@getSuppliers');
//download Attachments
    Route::get('contacts/{id}/download-attachment', 'Contact\ContactController@downloadAttachment');
    Route::get('contacts/{id}/download-all', 'Contact\ContactController@downloadAllAttachments');
    /**
     * Routes for contact
     **/
    Route::middleware(['role.check:Contact@Create'])->group(function () {
        // Get required data to create contact
        Route::get('contacts/create', 'Contact\ContactController@create');
        // Create contact
        Route::post('contacts', 'Contact\ContactController@store')->middleware('request.validation');
        // get route for clone contact
        Route::get('contacts/{id}/clone', 'Contact\ContactController@getCloneContactData');
        // Get required data to create contact address
        Route::get('contacts/{id}/addresses/create', 'Contact\ContactAddressController@create');
        // Create contact address for a contact
        Route::post('contacts/{id}/addresses', 'Contact\ContactAddressController@store')->middleware('request.validation');

        // Create new contact person of a contact
        Route::post('contacts/{id}/persons', 'Contact\ContactPersonController@store')->middleware('request.validation');
        // Get CSV headers and labels
        Route::post('contacts/importheader', 'Contact\ContactController@importHeader');
        // Import preview
        Route::post('contacts/importpreview', 'Contact\ContactController@importPreview');
        // Import contacts
        Route::post('contacts/import', 'Contact\ContactController@import');
    });

    Route::middleware(['role.check:Contact@View'])->group(function () {
        // Get an unique display name
        Route::get('contacts/uniquedisplayname/{displayName}', 'Contact\ContactController@checkDisplayName');
        // Ready contact email
        Route::get('contacts/{id}/mail', 'Contact\ContactController@readyMail');
        // Send contact email
        Route::post('contacts/{id}/mail', 'Contact\ContactController@sendMail');
        // Contact statement
        Route::get('contacts/{id}/statement', 'Contact\ContactController@statement');
        // Ready contact statement email
        Route::get('contacts/statement/{id}/mail/{starting_date}/{ending_date}', 'Contact\ContactController@readyStatementMail');
        // Send contact statement email
        Route::post('contacts/statement/{id}/mail/{starting_date}/{ending_date}', 'Contact\ContactController@sendStatementMail');
        // Contacts transaction history with filters
        Route::get('contacts/{id}/transaction', 'Contact\ContactController@transaction');
        // Contact activity log
        Route::get('contacts/{id}/activity', 'ActivityLogController@contactActivity');
        // Contact export
        Route::post('contacts/export', 'Contact\ContactController@export');
        // Contact export current view
        Route::post('contacts/exportcurrentview', 'Contact\ContactController@exportCurrentView');
        // Get a specific contact
        Route::get('contacts/{id}', 'Contact\ContactController@show');
        // Get list of contacts
//    Route::get('contacts', 'Contact\ContactController@index');


        // Contact addresses of a contact
        //Route::get('contacts/{id}/addresses', 'Contact\ContactAddressController@index');
        // Get a specific contact address of a contact
        Route::get('contacts/{contactId}/addresses/{contactAddressId}', 'Contact\ContactAddressController@show');

        // Get list of contact persons of a contact
        Route::get('contacts/{contactId}/persons', 'Contact\ContactPersonController@index');
        // Get a specific contact person of a contact
        Route::get('contacts/{contactId}/persons/{contactPersonId}', 'Contact\ContactPersonController@show');

        // view statement in pdf
        Route::get('contacts/{id}/pdf', 'Contact\ContactController@pdf');

        // view statement in print
        Route::get('contacts/{id}/print', 'Contact\ContactController@print');
    });

    Route::middleware(['role.check:Contact@Edit'])->group(function () {
        // Bulk mark as active
        Route::put('contacts/active', 'Contact\ContactController@bulkMarkAsActive');
        // Bulk mark as inactive
        Route::put('contacts/inactive', 'Contact\ContactController@bulkMarkAsInactive');
        // Mark as active
        Route::put('contacts/{id}/active', 'Contact\ContactController@markAsActive');
        // Mark as inactive
        Route::put('contacts/{id}/inactive', 'Contact\ContactController@markAsInactive');
        // Get edit data of a specific contact
        Route::get('contacts/{id}/edit', 'Contact\ContactController@edit');
        // Update a contact
        Route::post('contacts/{id}', 'Contact\ContactController@update')->middleware('request.validation');
        // Update Contact Notes
        Route::put('contacts/{id}/contact_note', 'Contact\ContactController@updateContactNote')->middleware('request.validation');

        // Mark additional address as billing or shipping address of a contact
        Route::put('contacts/{contactId}/addresses/{contactAddressId}/mark/{flag}', 'Contact\ContactAddressController@markAs');
        // Get edit data of a specific contact address of a contact
        Route::get('contacts/{contactId}/addresses/{contactAddressId}/edit', 'Contact\ContactAddressController@edit');
        // Update a contact address of a contact
        Route::put('contacts/{contactId}/addresses/{contactAddressId}', 'Contact\ContactAddressController@update')->middleware('request.validation');

        // Make primary contact person of a contact
        Route::put('contacts/{contactId}/persons/{contactPersonId}/primary', 'Contact\ContactPersonController@makePrimaryContact')->middleware('request.validation');
        // Get edit data of a specific contact person of a contact
        Route::get('contacts/{contactId}/persons/{contactPersonId}/edit', 'Contact\ContactPersonController@edit');
        // Update a contact person of a contact
        Route::put('contacts/{contactId}/persons/{contactPersonId}', 'Contact\ContactPersonController@update')->middleware('request.validation');
    });

    Route::middleware(['role.check:Contact@Delete'])->group(function () {
        // Delete a contact
        Route::delete('contacts/{id}', 'Contact\ContactController@destroy');
        // Delete bulk contacts
        Route::delete('contacts', 'Contact\ContactController@bulkDestroy');

        // Delete a contact address of a contact
        Route::delete('contacts/{contactId}/addresses/{contactAddressId}', 'Contact\ContactAddressController@destroy');

        // Delete a contact person of a contact
        Route::delete('contacts/{contactId}/persons/{contactPersonId}', 'Contact\ContactPersonController@destroy');

        // delete Item attachment
        Route::delete('contacts/attachment/{id}', 'Contact\ContactController@destroyAttachment');
        Route::delete('contacts/attachment/delete_all/{id}', 'Contact\ContactController@destroyAllAttachments');
    });

});
