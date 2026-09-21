<?php

use Illuminate\Support\Facades\Route;
Route::get('dashboard/estimates_information/{dateRange}', 'DashboardController@estimatesInformation')->middleware('role.check:DashboardEstimateInformation@View');
Route::get('dashboard/purchase_information/{dateRange}', 'DashboardController@purchaseInformation')->middleware('role.check:DashboardPurchaseInformation@View');
Route::get('dashboard/receive_ables/{dateRange}', 'DashboardController@receiveAbleInvoices')->middleware('role.check:DashboardReceivables@View');
Route::get('dashboard/pay_ables/{dateRange}', 'DashboardController@payAbleBills')->middleware('role.check:DashboardPayable@View');
Route::get('dashboard/topSellingItems/{dateRange}/{filter}', 'DashboardController@topSellingItems')->middleware('role.check:DashboardTopSellingItems@View');
Route::get('dashboard/topSellingCustomers/{dateRange}', 'DashboardController@topSellingCustomers')->middleware('role.check:DashboardTopCustomers@View');
Route::get('dashboard/order_details/{type}', 'DashboardController@orderDetails')->middleware('role.check:DashboardOrderDetails@View');
Route::get('dashboard/sales_purchase/{dateRange}', 'DashboardController@salesPurchaseChart')->middleware('role.check:DashboardSalesVsPurchase@View');
Route::get('dashboard/estimate_summary/{dateRange}', 'DashboardController@estimatesSummary')->middleware('role.check:DashboardEstimateSummary@View');