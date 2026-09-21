<?php

/**
 * Routes for item
 **/
Route::middleware(['module.check:item'])->group(function () {
        Route::get('items/category', 'Category\CategoryController@index')->middleware('role.check:Item@View');
    Route::middleware(['role.check:Item@Create'])->group(function () {
        Route::get('items/create', 'Item\ItemController@create');
        Route::post('items', 'Item\ItemController@store')->middleware('request.validation');
        Route::get('items/{id}/clone', 'Item\ItemController@getCloneItemData');
        Route::get('items/create/accounts', 'Item\ItemController@accountGroupList');
        Route::post('items/importheader', 'Item\ItemController@importHeader');
        Route::post('items/importpreview', 'Item\ItemController@importPreview');
        Route::post('items/import', 'Item\ItemController@import');
        Route::post('items/primary_image', 'Item\ItemController@set_primary_image');
        // save items attachments
        Route::post('items/attachments', 'Item\ItemController@storeAttachments');
    });

    Route::middleware(['role.check:Item@View'])->group(function () {
        Route::get('items', 'Item\ItemController@index');
        Route::get('items/generatesku', 'Item\ItemController@skuGenerate');
        Route::get('items/{id}', 'Item\ItemController@show');
        Route::get('items/{id}/whatsapp-share', 'Item\ItemController@whatsappShareContent');
        Route::post('items/export', 'Item\ItemController@export');
        Route::get('items/{id}/adjustment', 'Item\ItemController@itemAdjustmentDetails');
        Route::get('items/{id}/transaction', 'Item\ItemController@transaction');
        Route::get('items/{id}/activity', 'ActivityLogController@itemActivity');
        Route::post('items/exportcurrentview', 'Item\ItemController@exportCurrentView');
        //download Attachments
        Route::get('items/{id}/download-attachment', 'Item\ItemController@downloadAttachment');
        Route::get('items/{id}/download-all', 'Item\ItemController@downloadAllAttachments');

    });

    Route::middleware(['role.check:Item@Edit'])->group(function () {
        Route::get('items/{id}/edit', 'Item\ItemController@edit');
        Route::put('items/inactive', 'Item\ItemController@bulkMarkAsInactive');
        Route::put('items/active', 'Item\ItemController@bulkMarkAsActive');
        Route::put('items/category_assign', 'Item\ItemController@bulkCategoryAssign');
        Route::put('items/{id}/active', 'Item\ItemController@markAsActive');
        Route::put('items/{id}/inactive', 'Item\ItemController@markAsInactive');
        Route::post('items/{id}', 'Item\ItemController@update')->middleware('request.validation');
        Route::put('items/{id}/product_note', 'Item\ItemController@updateProductNote')->middleware('request.validation');
        Route::post('items/{id}/images', 'Item\ItemController@itemImageUpdate');
        Route::get('items/edit/accounts', 'Item\ItemController@accountGroupList');
    });

    Route::middleware(['role.check:Item@Delete'])->group(function () {
        Route::delete('items/{id}', 'Item\ItemController@destroy');
        Route::delete('items', 'Item\ItemController@bulkDestroy');
        // delete Item attachment
        Route::delete('items/attachment/{id}', 'Item\ItemController@destroyAttachment');
        Route::delete('items/attachment/delete_all/{id}', 'Item\ItemController@destroyAllAttachments');
    });


    /**
     * Routes for item adjustment
     **/

    Route::middleware(['role.check:ItemAdjustment@Create'])->group(function () {
        Route::get('itemadjustments/create', 'Item\ItemAdjustmentController@create');
        //get item list with stock by warehouse id
        Route::get('itemadjustments/create/warehouseitemlist/{warehouseId}', 'Item\ItemAdjustmentController@getItemListWithStockDetails');
        Route::post('itemadjustments', 'Item\ItemAdjustmentController@store')->middleware('request.validation');
    });

    Route::middleware(['role.check:ItemAdjustment@View'])->group(function () {
        Route::get('itemadjustments', 'Item\ItemAdjustmentController@index');
        Route::get('itemadjustments/{id}', 'Item\ItemAdjustmentController@show');

    });

    Route::middleware(['role.check:ItemAdjustment@Delete'])->group(function () {
        // bulk delete
        Route::delete('itemadjustments', 'Item\ItemAdjustmentController@bulkDestroy');
        // Delete Item
        Route::delete('itemadjustments/{id}', 'Item\ItemAdjustmentController@destroy');

    });

    /**
     * Routes for item group
     **/

    Route::middleware(['role.check:Item@Create'])->group(function () {
        Route::get('itemgroups/create', 'Item\ItemGroupController@create');
        Route::post('itemgroups', 'Item\ItemGroupController@store')->middleware('request.validation');
        Route::post('itemgroups/stock', 'Item\ItemGroupController@storeStock')->middleware('request.validation');
        //Route::get('itemgroups/{id}/clone', 'V1\Item\ItemGroupController@getCloneItemData');
        //Route::post('itemgroups/primary_image', 'V1\Item\ItemController@set_primary_image');
    });

    Route::middleware(['role.check:Item@View'])->group(function () {
        Route::get('itemgroups', 'Item\ItemGroupController@index');
        Route::get('itemgroups/generatesku/{total_sku}', 'Item\ItemGroupController@skuGenerate');
        Route::get('itemgroups/{id}', 'Item\ItemGroupController@show');
        Route::get('itemgroups/{id}/stocks', 'Item\ItemGroupController@showStocks');
        //Route::get('itemgroups/{id}/activity', 'V1\ActivityLogController@itemGroupActivity');

    });

    Route::middleware(['role.check:Item@Edit'])->group(function () {
        Route::post('itemgroups/{id}', 'Item\ItemGroupController@update')->middleware('request.validation');
        Route::get('itemgroups/{id}/edit', 'Item\ItemGroupController@edit');
        Route::put('itemgroups/inactive', 'Item\ItemGroupController@bulkMarkAsInactive');
        Route::put('itemgroups/active', 'Item\ItemGroupController@bulkMarkAsActive');
        Route::put('itemgroups/{id}/active', 'Item\ItemGroupController@markAsActive');
        Route::put('itemgroups/{id}/inactive', 'Item\ItemGroupController@markAsInactive');
        //Route::post('itemgroups/{id}/images', 'V1\Item\ItemGroupController@itemImageUpdate');
    });

    Route::middleware(['role.check:Item@Delete'])->group(function () {
        Route::delete('itemgroups/{id}', 'Item\ItemGroupController@destroy');
        Route::delete('itemgroups', 'Item\ItemGroupController@bulkDestroy');
    });
});



