<?php

/**
 * Routes for receives
 **/
Route::get('purchaseorders/{id}/receives', 'ReceiveController@getPurchaseOrderReceives')->middleware('role.check:Receive@View');
Route::middleware(['role.check:Receive@Create'])->group(function () {
    Route::get('purchaseorders/{id}/receives/create', 'ReceiveController@purchaseOrderReceiveCreate')->middleware('role.check:Receive@Create');
    Route::post('purchaseorders/{id}/receives/store', 'ReceiveController@purchaseOrderReceiveStore')->middleware('request.validation');
});
Route::delete('receives/{id}', 'ReceiveController@destroy')->middleware('role.check:Receive@Delete');
