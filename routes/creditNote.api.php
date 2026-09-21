<?php

/**
 * Routes for Credit Notes.
 **/
Route::middleware(['module.check:credit-notes'])->group(function () {
    Route::middleware(['role.check:CreditNote@Create'])->group(function () {
        // get Credit Note create data
        Route::get('creditnotes/create', 'SalesReturn\CreditNotesController@create');
        // create Credit Note
        Route::post('creditnotes', 'SalesReturn\CreditNotesController@store')->middleware('request.validation');
        // get clone Credit Note data
        Route::get('creditnotes/{id}/clone', 'SalesReturn\CreditNotesController@clone');
        // save Credit Note attachments
        Route::post('creditnotes/attachments', 'SalesReturn\CreditNotesController@storeAttachments');
    });

    Route::middleware(['role.check:CreditNote@Edit'])->group(function () {
        // Credit Note bulk mark as confirmed
        Route::put('creditnotes/confirmed', 'SalesReturn\CreditNotesController@bulkMarkAsConfirmed');
        // Credit Note mark as confirmed
        Route::put('creditnotes/{id}/confirmed', 'SalesReturn\CreditNotesController@markAsConfirmed');
        // Credit Note mark as void
        Route::put('creditnotes/{id}/void', 'SalesReturn\CreditNotesController@markAsVoid');
        // Credit Note mark as Draft
        Route::put('creditnotes/{id}/draft', 'SalesReturn\CreditNotesController@markAsDraft');
        // Credit Note edit data
        Route::get('creditnotes/{id}/edit', 'SalesReturn\CreditNotesController@edit');
        // update Credit Note
        Route::put('creditnotes/{id}', 'SalesReturn\CreditNotesController@update')->middleware('request.validation');
        // update Credit Note CustomerNote
        Route::put('creditnotes/{id}/note', 'SalesReturn\CreditNotesController@updateCustomerNote')->middleware('request.validation');
    });

    Route::middleware(['role.check:CreditNote@View'])->group(function () {
        // get estimate contacts
        Route::get('creditnotes/contact', 'SalesReturn\CreditNotesController@getContacts');
        // export
        Route::post('creditnotes/export', 'SalesReturn\CreditNotesController@export');
        Route::post('creditnotes/exportSelected', 'SalesReturn\CreditNotesController@exportSelected');
        //Credit Notes list
        Route::get('creditnotes','SalesReturn\CreditNotesController@index');
        // Credit Note details
        Route::get('creditnotes/{id}','SalesReturn\CreditNotesController@show');
        // PDF
        Route::get('creditnotes/{id}/pdf','SalesReturn\CreditNotesController@pdf');
        // PDF convert to JPG in Mobile
        Route::get('creditnotes/{id}/pdfmobile','SalesReturn\CreditNotesController@pdfMobile');
        // Print
        Route::get('creditnotes/{id}/print','SalesReturn\CreditNotesController@print');
        // Ready mail
        Route::get('creditnotes/{id}/mail','SalesReturn\CreditNotesController@readyMail');
        // Send mail
        Route::post('creditnotes/{id}/mail','SalesReturn\CreditNotesController@sendMail');
        // activity log for credit note
        Route::get('creditnotes/{id}/activity-log', 'ActivityLogController@creditNoteActivity');
        // credit utilize list on invoices
        Route::get('creditnotes/{id}/utilizaecredits', 'SalesReturn\CreditNotesController@utilizeCreditsList');
        //download Attachments
        Route::get('creditnotes/{id}/download-attachment', 'SalesReturn\CreditNotesController@downloadAttachment');
        Route::get('creditnotes/{id}/download-all', 'SalesReturn\CreditNotesController@downloadAllAttachments');
    });


    Route::middleware(['role.check:CreditNote@Delete'])->group(function () {
        // delete Credit Note
        Route::delete('creditnotes/{id}', 'SalesReturn\CreditNotesController@destroy');
        // delete Credit Note
        Route::delete('creditnotes', 'SalesReturn\CreditNotesController@bulkDestroy');
        // delete Jpeg from folder mobile print
        Route::delete('creditnotes/{id}/pdfmobiledelete/{folderdate}','SalesReturn\CreditNotesController@pdfMobileDelete');
        // delete Credit Note attachment
        Route::delete('creditnotes/attachment/{id}', 'SalesReturn\CreditNotesController@destroyAttachment');
        Route::delete('creditnotes/attachment/delete_all/{id}', 'SalesReturn\CreditNotesController@destroyAllAttachments');
    });
});

