<?php

/**
 * Routes for number preferences
 **/

Route::middleware(['role.check:PrefixPreference@View'])->group(function () {
    // get all Preference
    Route::get('numberPreferences/all', 'NumberPreferenceController@getAllPreferences');
    // get sales order preference
    Route::get('numberPreferences/salesorder', 'NumberPreferenceController@getSalesOrderPreference');
    // get package preference
    Route::get('numberPreferences/package', 'NumberPreferenceController@getPackagePreference');
    // get shipment preference
    Route::get('numberPreferences/shipment', 'NumberPreferenceController@getShipmentPreference');
    // invoice preference
    Route::get('numberPreferences/invoice', 'NumberPreferenceController@getInvoicePreference');
    // get purchase order preference
    Route::get('numberPreferences/purchaseorder', 'NumberPreferenceController@getPurchaseOrderPreference');
    // bill preference
    Route::get('numberPreferences/bill', 'NumberPreferenceController@getBillPreference');
    // get Sales Return Preference
    Route::get('numberPreferences/salesreturn', 'NumberPreferenceController@getSalesReturnPreference');
    // get Return Receive Preference
    Route::get('numberPreferences/returnreceive', 'NumberPreferenceController@getReturnReceivePreference');
    // get Credit Note Preference
    Route::get('numberPreferences/creditnote', 'NumberPreferenceController@getCreditNotePreference');
    // get Receive Preference
    Route::get('numberPreferences/receive', 'NumberPreferenceController@getReceivePreference');
    // get estimates preference
    Route::get('numberPreferences/estimate', 'NumberPreferenceController@getEstimatesPreference');
});

Route::middleware(['role.check:PrefixPreference@Edit'])->group(function () {
    // sales order preference update
    Route::put('numberPreferences/all', 'NumberPreferenceController@updateAllPreference')->middleware('request.validation');
    // sales order preference update
    Route::put('numberPreferences/salesorder', 'NumberPreferenceController@updateSalesOrderPreference')->middleware('request.validation');
    // package preference update
    Route::put('numberPreferences/package', 'NumberPreferenceController@updatePackagePreference')->middleware('request.validation');
    // shipment preference update
    Route::put('numberPreferences/shipment', 'NumberPreferenceController@updateShipmentPreference')->middleware('request.validation');
    // invoice preference update
    Route::put('numberPreferences/invoice', 'NumberPreferenceController@updateInvoicePreference')->middleware('request.validation');
    // purchase order preference update
    Route::put('numberPreferences/purchaseorder', 'NumberPreferenceController@updatePurchaseOrderPreference')->middleware('request.validation');
    // bill preference update
    Route::put('numberPreferences/bill', 'NumberPreferenceController@updateBillPreference')->middleware('request.validation');
    // Sales Return Preference update
    Route::put('numberPreferences/salesreturn', 'NumberPreferenceController@updateSalesReturnPreference')->middleware('request.validation');
    // Return Receive Preference update
    Route::put('numberPreferences/returnreceive', 'NumberPreferenceController@updateReturnReceivePreference')->middleware('request.validation');
    // Credit Note Preference update
    Route::put('numberPreferences/creditnote', 'NumberPreferenceController@updateCreditNotePreference')->middleware('request.validation');
    // Receive Preference update
    Route::put('numberPreferences/receive', 'NumberPreferenceController@updateReceivePreference')->middleware('request.validation');
    // sku Preference update
    Route::put('numberPreferences/sku', 'NumberPreferenceController@updateSkuPreference')->middleware('request.validation');
});

