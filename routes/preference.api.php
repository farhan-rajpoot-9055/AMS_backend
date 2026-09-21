<?php

/**
 * Routes for preference
 **/

//Route::middleware(['role.check:Preference@View'])->group(function () {
// get sales order preference
Route::get('preferences/salesorder', 'PreferenceController@getSalesOrderPreference')->middleware('role.check:SalesOrderPreference@View');
// get estimate preference
Route::get('preferences/estimate', 'PreferenceController@getEstimatePreference')->middleware('role.check:EstimatePreference@View');
// get purchase order preference
Route::get('preferences/purchaseorder', 'PreferenceController@getPurchaseOrderPreference')->middleware('role.check:PurchaseOrderPreference@View');
// get discount preference
Route::get('preferences/discount', 'PreferenceController@getDiscountPreference')->middleware('role.check:DiscountPreference@View');
// invoice preference
Route::get('preferences/invoice', 'PreferenceController@getInvoicePreference')->middleware('role.check:InvoicePreference@View');
// bill preference
Route::get('preferences/bill', 'PreferenceController@getBillPreference')->middleware('role.check:BillPreference@View');
// get stock preference
Route::get('preferences/stock', 'PreferenceController@getStockPreference')->middleware('role.check:InventoryPreference@View');
// get Sale Return Policy Preference
Route::get('preferences/salereturnpolicy', 'PreferenceController@getSaleReturnPolicyPreference')->middleware('role.check:CreditNotePreference@View');
Route::get('preferences/allsalereturncriteria', 'PreferenceController@getAllSaleReturnCriteria')->middleware('role.check:CreditNotePreference@View');
// get pdf settings Policy Preference
Route::get('preferences/pdfsettings', 'PreferenceController@getPdfSettingsPreference')->middleware('role.check:PrintPreference@View');
// get General Preference
Route::get('preferences/general', 'PreferenceController@getGeneralPreference')->middleware('role.check:GeneralPreference@View');
// get General Modules Preference
Route::get('preferences/general_modules', 'PreferenceController@getGeneralModulesPreference')->middleware('role.check:ModulePreference@View');
//get internet connectivity preference
Route::get('preferences/internetconnectivity', 'PreferenceController@getInternetConnectivityPreference');
// get dashboard preference
Route::get('preferences/dashboard', 'PreferenceController@getDashboardPreference')->middleware('role.check:DashboardPreference@View');
// Get Table Setting Preference for item
Route::get('preferences/table/item', 'TableSettings\TableSettingsController@getLockableColumnsOfItem')->middleware('role.check:ItemTablePreference@View');
// Get Table Setting Preference for Customer
Route::get('preferences/table/customer', 'TableSettings\TableSettingsController@getLockableColumnsOfCustomer')->middleware('role.check:CustomerTablePreference@View');
// Get Table Setting Preference for Supplier
Route::get('preferences/table/supplier', 'TableSettings\TableSettingsController@getLockableColumnsOfSupplier')->middleware('role.check:SupplierTablePreference@View');
// Get Table Setting Preference for Estimates
Route::get('preferences/table/estimates', 'TableSettings\TableSettingsController@getLockableColumnsOfEstimate')->middleware('role.check:ESTTablePreference@View');
// Get Table Setting Preference for Invoices
Route::get('preferences/table/invoices', 'TableSettings\TableSettingsController@getLockableColumnsOfInvoice')->middleware('role.check:INVTablePreference@View');
// Get Table Setting Preference for Payment Receiept
Route::get('preferences/table/payment-received', 'TableSettings\TableSettingsController@getLockableColumnsOfPaymentReciept')->middleware('role.check:PRTablePreference@View');
// Get Table Setting Preference for Credit NOte
Route::get('preferences/table/credit-notes', 'TableSettings\TableSettingsController@getLockableColumnsOfCreditNote')->middleware('role.check:CNTablePreference@View');
// Get Table Setting Preference for Bills
Route::get('preferences/table/bills', 'TableSettings\TableSettingsController@getLockableColumnsOfBill')->middleware('role.check:BillTablePreference@View');
// Get Table Setting Preference for Bill payments
Route::get('preferences/table/bill-payment-received', 'TableSettings\TableSettingsController@getLockableColumnsOfBillPayment')->middleware('role.check:BillPaymentTablePreference@View');
// Get Table Setting Preference for Bill payments
Route::get('preferences/table/accounts', 'TableSettings\TableSettingsController@getLockableColumnsOfAccounts')->middleware('role.check:AccountsTablePreference@View');
// get role preference
Route::get('preferences/role', 'PreferenceController@getRolePreferences');
// get pdf templates
Route::get('preferences/pdftemplates', 'PDFPreferenceController@getPdfTemplates');
// get pdf templates
Route::get('preferences/pdftemplates/history', 'PDFPreferenceController@getPdfTemplatesHistory');
Route::get('sample-pdf/{slug}', 'PDFTemplate\PdfTemplateController@getSamplePdfPrint');
//});

//Route::middleware(['role.check:Preference@Edit'])->group(function () {
// sales order preference update
Route::put('preferences/salesorder', 'PreferenceController@updateSalesOrderPreference')->middleware(['role.check:SalesOrderPreference@Edit','request.validation']);
// Estimate preference update
Route::put('preferences/estimate', 'PreferenceController@updateEstimatePreference')->middleware(['role.check:EstimatePreference@Edit','request.validation']);
// purchase order preference update
Route::put('preferences/purchaseorder', 'PreferenceController@updatePurchaseOrderPreference')->middleware(['role.check:PurchaseOrderPreference@Edit','request.validation']);
// discount preference update
Route::put('preferences/discount', 'PreferenceController@updateDiscountPreference')->middleware(['role.check:DiscountPreference@Edit','request.validation']);
// invoice preference update
Route::put('preferences/invoice', 'PreferenceController@updateInvoicePreference')->middleware(['role.check:InvoicePreference@Edit','request.validation']);
// bill preference update
Route::put('preferences/bill', 'PreferenceController@updateBillPreference')->middleware(['role.check:BillPreference@Edit','request.validation']);
// stock preference update
Route::put('preferences/stock', 'PreferenceController@updateStockPreference')->middleware(['role.check:InventoryPreference@Edit','request.validation']);
// Sale Return Policy Preference update
Route::put('preferences/salereturnpolicy', 'PreferenceController@updateSaleReturnPolicyPreference')->middleware(['role.check:CreditNotePreference@Edit','request.validation']);
// get pdf settings Policy Preference
Route::put('preferences/pdfsettings', 'PreferenceController@updatePdfSettingsPreference')->middleware(['role.check:PrintPreference@Edit','request.validation']);
// get General Modules Preference
Route::put('preferences/general_modules', 'PreferenceController@updateGeneralModulesPreference')->middleware(['role.check:ModulePreference@Edit','request.validation']);
// dashboard preference update
Route::put('preferences/dashboard', 'PreferenceController@updateDashboardPreference')->middleware(['role.check:DashboardPreference@Edit','request.validation']);
// general preference update
Route::put('preferences/general', 'PreferenceController@updateGeneralPreference')->middleware(['role.check:GeneralPreference@Edit','request.validation']);
// internet connectivity preference update
Route::put('preferences/internetconnectivity', 'PreferenceController@updateInternetConnectivityPreference');
// Update Table lockable Columns for item
Route::put('preferences/table/item', 'TableSettings\TableSettingsController@updateLockableColumnsOfItem')->middleware('role.check:ItemTablePreference@Edit');
// Update Table lockable Columns for Customer
Route::put('preferences/table/customer', 'TableSettings\TableSettingsController@updateLockableColumnsOfCustomer')->middleware('role.check:CustomerTablePreference@Edit');
// Update Table lockable Columns for Supplier
Route::put('preferences/table/supplier', 'TableSettings\TableSettingsController@updateLockableColumnsOfSupplier')->middleware('role.check:SupplierTablePreference@Edit');
// Update Table lockable Columns for Estimates
Route::put('preferences/table/estimates', 'TableSettings\TableSettingsController@updateLockableColumnsOfEstimate')->middleware('role.check:ESTTablePreference@Edit');
// Update Table lockable Columns for Invoices
Route::put('preferences/table/invoices', 'TableSettings\TableSettingsController@updateLockableColumnsOfInvoice')->middleware('role.check:INVTablePreference@Edit');
// Update Table lockable Columns for Payment Receiept
Route::put('preferences/table/payment-received', 'TableSettings\TableSettingsController@updateLockableColumnsOfPaymentReciept')->middleware('role.check:PRTablePreference@Edit');
// Update Table lockable Columns for Credit NOte
Route::put('preferences/table/credit-notes', 'TableSettings\TableSettingsController@updateLockableColumnsOfCreditNote')->middleware('role.check:CNTablePreference@Edit');
// Update Table lockable Columns for Bills
Route::put('preferences/table/bills', 'TableSettings\TableSettingsController@updateLockableColumnsOfBill')->middleware('role.check:BillTablePreference@Edit');
// Update Table lockable Columns for Bill payments
Route::put('preferences/table/bill-payment-received', 'TableSettings\TableSettingsController@updateLockableColumnsOfBillPayment')->middleware('role.check:BillPaymentTablePreference@Edit');
// Update Table lockable Columns for Bill payments
Route::put('preferences/table/accounts', 'TableSettings\TableSettingsController@updateLockableColumnsOfAccounts')->middleware('role.check:AccountsTablePreference@Edit');

// update pdf templates
Route::put('preferences/pdftemplates', 'PDFPreferenceController@updatePdfTemplates');

//});