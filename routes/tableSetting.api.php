<?php

// Get Table Setting
Route::get('table-setting', 'TableSettings\TableSettingsController@index');
// Get Table Setting for Updaye
Route::get('column-lockable', 'TableSettings\TableSettingsController@getColumnLockable');
// Store  Table Setting
Route::post('table-setting', 'TableSettings\TableSettingsController@store');
// Store  Table Setting freez columns greater than 100%
Route::post('locked-columns', 'TableSettings\TableSettingsController@storeLockedColumns');
// sorting Table Setting
Route::post('reorder', 'TableSettings\TableSettingsController@reorder');
// Update Table Setting
Route::put('table-setting/{slug}', 'TableSettings\TableSettingsController@update');
// reset Freeze Table Columns Width
Route::put('reset/freeze', 'TableSettings\TableSettingsController@resetFreeze');
// reset unFreeze Table Columns Width
Route::put('reset/unfreeze', 'TableSettings\TableSettingsController@resetUnFreeze');
// reset unFreeze Table Columns Width
Route::put('reset/all', 'TableSettings\TableSettingsController@resetAll');
// reset Table Setting
Route::put('reset', 'TableSettings\TableSettingsController@reset');

Route::post('reorder/item', 'TableSettings\TableSettingsController@reorder')->middleware('role.check:ItemTablePreference@Edit');
Route::post('reorder/customer', 'TableSettings\TableSettingsController@reorder')->middleware('role.check:CustomerTablePreference@Edit');
Route::post('reorder/supplier', 'TableSettings\TableSettingsController@reorder')->middleware('role.check:SupplierTablePreference@Edit');
Route::post('reorder/estimates', 'TableSettings\TableSettingsController@reorder')->middleware('role.check:ESTTablePreference@Edit');
Route::post('reorder/invoices', 'TableSettings\TableSettingsController@reorder')->middleware('role.check:INVTablePreference@Edit');
Route::post('reorder/payment-received', 'TableSettings\TableSettingsController@reorder')->middleware('role.check:PRTablePreference@Edit');
Route::post('reorder/credit-notes', 'TableSettings\TableSettingsController@reorder')->middleware('role.check:CNTablePreference@Edit');
Route::post('reorder/bills', 'TableSettings\TableSettingsController@reorder')->middleware('role.check:BillTablePreference@Edit');
Route::post('reorder/bill-payment-received', 'TableSettings\TableSettingsController@reorder')->middleware('role.check:BillPaymentTablePreference@Edit');
Route::post('reorder/accounts', 'TableSettings\TableSettingsController@reorder')->middleware('role.check:AccountsTablePreference@Edit');
