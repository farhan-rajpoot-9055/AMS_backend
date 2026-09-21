<?php

/**
 * Routes for packages.
 **/


Route::middleware(['role.check:Package@Create'])->group(function () {
    // get Package create data
    Route::get('packages/create','Package\PackageController@create');
    // store Package
    Route::post('packages', 'Package\PackageController@store')->middleware('request.validation');
    // save package attachments
    Route::post('packages/attachments', 'Package\PackageController@storeAttachments');
});

Route::middleware(['role.check:Package@Edit'])->group(function () {
    // get package edit data
    Route::get('packages/{id}/edit', 'Package\PackageController@edit');
    // update Package
    Route::put('packages/{id}', 'Package\PackageController@update')->middleware('request.validation');

});

Route::middleware(['role.check:Package@View'])->group(function () {
    // export
    Route::post('packages/export', 'Package\PackageController@export');
    Route::post('packages/exportCurrentView', 'Package\PackageController@exportCurrentView');
    // get Package list
    Route::get('packages', 'Package\PackageController@index');
    // Package details
    Route::get('packages/{id}', 'Package\PackageController@show');
    // PDF
    Route::get('packages/{id}/pdf','Package\PackageController@pdf');
    // PDF convert to JPG in Mobile
    Route::get('packages/{id}/pdfmobile','Package\PackageController@pdfMobile');
     //Print
    Route::get('packages/{id}/print','Package\PackageController@print');
    // Ready mail
    Route::get('packages/{id}/mail','Package\PackageController@readyMail');
    // Send mail
    Route::post('packages/{id}/mail','Package\PackageController@sendMail');
    //Package Attachment
    Route::get('packages/{id}/download-attachment', 'Package\PackageController@downloadAttachment');
    Route::get('packages/{id}/download-all', 'Package\PackageController@downloadAllAttachments');
    //Package History
    Route::get('packages/{id}/activity','ActivityLogController@packageActivity');
});

Route::middleware(['role.check:Package@Delete'])->group(function () {
    // delete Package
    Route::delete('packages/{id}', 'Package\PackageController@destroy');
    // Package bulk delete
    Route::delete('packages', 'Package\PackageController@bulkDestroy');
    // delete package attachment
    Route::delete('packages/attachment/{id}', 'Package\PackageController@destroyAttachment');
    Route::delete('packages/attachment/delete_all/{id}', 'Package\PackageController@destroyAllAttachments');
    // delete Jpeg from folder mobile print
    Route::delete('packages/{id}/pdfmobiledelete/{folderdate}','Package\PackageController@pdfMobileDelete');
});
