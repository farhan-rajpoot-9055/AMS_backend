<?php

/**
 * Purchase Order Report API
 */
Route::get('report/purchase', 'Report\PurchaseReportController@purchaseOrderReport')
    ->middleware('role.check:PurchaseOrderReport@View');
Route::get('report/purchase/pdf', 'Report\PurchaseReportController@purchaseOrderReportPdf')
    ->middleware('role.check:PurchaseOrderReport@View');
// PDF convert to JPG in Mobile
Route::get('report/purchase/pdfmobile','Report\PurchaseReportController@pdfMobilePurchaseOrderReport')
    ->middleware('role.check:PurchaseOrderReport@View');
// delete Jpeg from folder mobile print
Route::delete('report/purchase/pdfmobiledelete/{folderdate}','Report\PurchaseReportController@pdfMobilePurchaseOrderReportDelete')
    ->middleware('role.check:PurchaseOrderReport@Delete');
Route::get('report/receive', 'Report\PurchaseReportController@receiveReport')
    ->middleware('role.check:PurchaseOrderReport@View');
Route::get('report/receive/pdf', 'Report\PurchaseReportController@receiveReportPdf')
    ->middleware('role.check:PurchaseOrderReport@View');
// PDF convert to JPG in Mobile
Route::get('report/receive/pdfmobile','Report\PurchaseReportController@pdfMobileReceiveReport')
    ->middleware('role.check:PurchaseOrderReport@View');
// delete Jpeg from folder mobile print
Route::delete('report/receive/pdfmobiledelete/{folderdate}','Report\PurchaseReportController@pdfMobileReceiveReportDelete')
    ->middleware('role.check:PurchaseOrderReport@Delete');
/**
 * Bill Report API
 */
Route::get('report/bill', 'Report\PurchaseReportController@billReport')
    ->middleware('role.check:BillReport@View');
Route::get('report/bill/pdf', 'Report\PurchaseReportController@billReportPdf')
    ->middleware('role.check:BillReport@View');
// PDF convert to JPG in Mobile
Route::get('report/bill/pdfmobile','Report\PurchaseReportController@pdfMobileBillReport')
    ->middleware('role.check:PurchaseOrderReport@View');
// delete Jpeg from folder mobile print
Route::delete('report/bill/pdfmobiledelete/{folderdate}','Report\PurchaseReportController@pdfMobileBillReportDelete')
    ->middleware('role.check:PurchaseOrderReport@Delete');
/**
 * Bill Payment Report API
 */
Route::get('report/bill/payment', 'Report\PurchaseReportController@paymentReport')
    ->middleware('role.check:BillPaymentReport@View');
Route::get('report/bill/payment/pdf', 'Report\PurchaseReportController@paymentReportPdf')
    ->middleware('role.check:BillPaymentReport@View');
// PDF convert to JPG in Mobile
Route::get('report/bill/payment/pdfmobile','Report\PurchaseReportController@pdfMobilePaymentReport')
    ->middleware('role.check:PurchaseOrderReport@View');
// delete Jpeg from folder mobile print
Route::delete('report/bill/payment/pdfmobiledelete/{folderdate}','Report\PurchaseReportController@pdfMobilePaymentReportDelete')
    ->middleware('role.check:PurchaseOrderReport@Delete');

/**
 * Sales Order Report API
 */
Route::get('report/sales', 'Report\SalesReportController@salesOrderReport')
    ->middleware('role.check:SalesOrderReport@View');
Route::get('report/sales/pdf', 'Report\SalesReportController@salesOrderReportPdf')
    ->middleware('role.check:SalesOrderReport@View');
// PDF convert to JPG in Mobile
Route::get('report/sales/pdfmobile','Report\SalesReportController@pdfMobileSalesOrderReport')
    ->middleware('role.check:SalesOrderReport@View');
// delete Jpeg from folder mobile print
Route::delete('report/sales/pdfmobiledelete/{folderdate}','Report\SalesReportController@pdfMobileSalesOrderReportDelete')
    ->middleware('role.check:SalesOrderReport@Delete');

/**
 * Invoice Report API
 */
Route::get('report/invoice', 'Report\SalesReportController@invoiceReport')
    ->middleware('role.check:InvoiceReport@View');
Route::get('report/invoice/pdf', 'Report\SalesReportController@invoiceReportPdf')
    ->middleware('role.check:InvoiceReport@View');
// PDF convert to JPG in Mobile
Route::get('report/invoice/pdfmobile','Report\SalesReportController@pdfMobileInvoiceReport')
    ->middleware('role.check:SalesOrderReport@View');
// delete Jpeg from folder mobile print
Route::delete('report/invoice/pdfmobiledelete/{folderdate}','Report\SalesReportController@pdfMobileInvoiceReportDelete')
    ->middleware('role.check:SalesOrderReport@Delete');

/**
 * Invoice Payment Report API
 */
Route::get('report/invoice/payment', 'Report\SalesReportController@paymentReport')
    ->middleware('role.check:PaymentReceiptsReport@View');
Route::get('report/invoice/payment/pdf', 'Report\SalesReportController@paymentReportPdf')
    ->middleware('role.check:PaymentReceiptsReport@View');
// PDF convert to JPG in Mobile
Route::get('report/invoice/payment/pdfmobile','Report\SalesReportController@pdfMobilePaymentReport')
    ->middleware('role.check:SalesOrderReport@View');
// delete Jpeg from folder mobile print
Route::delete('report/invoice/payment/pdfmobiledelete/{folderdate}','Report\SalesReportController@pdfMobilePaymentReportDelete')
    ->middleware('role.check:SalesOrderReport@Delete');
Route::get('report/package', 'Report\SalesReportController@packageReport')
    ->middleware('role.check:SalesOrderReport@View');
Route::get('report/package/pdf', 'Report\SalesReportController@packageReportPdf')
    ->middleware('role.check:SalesOrderReport@View');
// PDF convert to JPG in Mobile
Route::get('report/package/pdfmobile','Report\SalesReportController@pdfMobilePackageReport')
    ->middleware('role.check:SalesOrderReport@View');
// delete Jpeg from folder mobile print
Route::delete('report/package/pdfmobiledelete/{folderdate}','Report\SalesReportController@pdfMobilePackageReportDelete')
    ->middleware('role.check:SalesOrderReport@Delete');
Route::get('report/saleReturns', 'Report\SalesReportController@saleReturnReport')
    ->middleware('role.check:SalesOrderReport@View');
Route::get('report/saleReturns/pdf', 'Report\SalesReportController@saleReturnReportPdf')
    ->middleware('role.check:SalesOrderReport@View');
// PDF convert to JPG in Mobile
Route::get('report/saleReturns/pdfmobile','Report\SalesReportController@pdfMobileSaleReturnReport')
    ->middleware('role.check:SalesOrderReport@View');
// delete Jpeg from folder mobile print
Route::delete('report/saleReturns/pdfmobiledelete/{folderdate}','Report\SalesReportController@pdfMobileSaleReturnReportDelete')
    ->middleware('role.check:SalesOrderReport@Delete');
/**
 * Refund Report API
 */
Route::get('report/refund', 'Report\SalesReportController@refundReport')
    ->middleware('role.check:RefundReport@View');
Route::get('report/refund/pdf', 'Report\SalesReportController@refundReportPdf')
    ->middleware('role.check:RefundReport@View');
// PDF convert to JPG in Mobile
Route::get('report/refund/pdfmobile','Report\SalesReportController@pdfMobileRefundReport')
    ->middleware('role.check:SalesOrderReport@View');
// delete Jpeg from folder mobile print
Route::delete('report/refund/pdfmobiledelete/{folderdate}','Report\SalesReportController@pdfMobileRefundReportDelete')
    ->middleware('role.check:SalesOrderReport@Delete');

/**
 * Customet Report API
 */
Route::get('report/customer', 'Report\SalesReportController@customerReport')
  ->middleware('role.check:SalesByCustomerReport@View');
Route::get('report/customer/pdf', 'Report\SalesReportController@customerReportPdf')
  ->middleware('role.check:SalesByCustomerReport@View');
// PDF convert to JPG in Mobile
Route::get('report/customer/pdfmobile','Report\SalesReportController@pdfMobileCustomerReport')
    ->middleware('role.check:SalesOrderReport@View');
// delete Jpeg from folder mobile print
Route::delete('report/customer/pdfmobiledelete/{folderdate}','Report\SalesReportController@pdfMobileCustomerReportDelete')
    ->middleware('role.check:SalesOrderReport@Delete');

/**
 * Sale by Item Report API
 */
Route::get('report/salesbyitem', 'Report\SalesReportController@salesbyitemReport')
  ->middleware('role.check:SalesByProductReport@View');
Route::get('report/salesbyitem/pdf', 'Report\SalesReportController@salesbyitemReportPdf')
  ->middleware('role.check:SalesByProductReport@View');
// PDF convert to JPG in Mobile
Route::get('report/salesbyitem/pdfmobile','Report\SalesReportController@pdfMobileSalesbyitemReport')
    ->middleware('role.check:SalesOrderReport@View');

/**
 * sale by saleperson Report API
 */

Route::get('report/salesbysalesperson', 'Report\SalesReportController@salesbysalespersonReport')
  ->middleware('role.check:SalesBySalesPersonReport@View');
Route::get('report/salesbysalesperson/pdf', 'Report\SalesReportController@salesbysalespersonReportPdf')
  ->middleware('role.check:SalesBySalesPersonReport@View');
// PDF convert to JPG in Mobile
Route::get('report/salesbysalesperson/pdfmobile','Report\SalesReportController@pdfMobileSalesbysalespersonReport')
    ->middleware('role.check:SalesOrderReport@View');

Route::get('report/orderfulfillmentbyitem', 'Report\SalesReportController@orderfulfillmentbyitemReport')
  ->middleware('role.check:SalesOrderReport@View');
Route::get('report/orderfulfillmentbyitem/pdf', 'Report\SalesReportController@orderfulfillmentbyitemReportPdf')
  ->middleware('role.check:SalesOrderReport@View');
// PDF convert to JPG in Mobile
Route::get('report/orderfulfillmentbyitem/pdfmobile','Report\SalesReportController@pdfMobileorderfulfillmentbyitemReport')
    ->middleware('role.check:SalesOrderReport@View');
/**
 * Estimate Report API
 */
// estimate report
Route::get('report/estimate', 'Report\SalesReportController@estimateReport')
    ->middleware('role.check:EstimateReport@View');
// estimate report pdf
Route::get('report/estimate/pdf', 'Report\SalesReportController@estimateReportPdf')
    ->middleware('role.check:EstimateReport@View');

/**
 * Inventory Report API
 */
Route::get('report/inventory/details', 'Report\InventoryReportController@inventoryDetailsReport')
    ->middleware('role.check:InventoryReport@View');
Route::get('report/inventory/details/pdf', 'Report\InventoryReportController@inventoryDetailsReportPdf')
    ->middleware('role.check:InventoryReport@View');
// PDF convert to JPG in Mobile
Route::get('report/inventory/details/pdfmobile','Report\InventoryReportController@pdfMobileInventoryDetailsReport')
    ->middleware('role.check:InventoryReport@View');
// delete Jpeg from folder mobile print
Route::delete('report/inventory/details/pdfmobiledelete/{folderdate}','Report\InventoryReportController@pdfMobileInventoryDetailsReportDelete')
    ->middleware('role.check:InventoryReport@Delete');
Route::get('report/warehouse', 'Report\InventoryReportController@inventoryWarehouseReport')
    ->middleware('role.check:InventoryReport@View');
Route::get('report/warehouse/pdf', 'Report\InventoryReportController@inventoryWarehouseReportPdf')
    ->middleware('role.check:InventoryReport@View');
// PDF convert to JPG in Mobile
Route::get('report/warehouse/pdfmobile','Report\InventoryReportController@pdfMobiInventoryWarehouseReport')
    ->middleware('role.check:InventoryReport@View');
// delete Jpeg from folder mobile print
Route::delete('report/warehouse/pdfmobiledelete/{folderdate}','Report\InventoryReportController@pdfMobilInventoryWarehouseReportDelete')
    ->middleware('role.check:InventoryReport@Delete');
Route::get('report/inventory/fifo-cost-lot-tracking', 'Report\InventoryReportController@inventoryFifoCostLotTrackingReport')
    ->middleware('role.check:InventoryReport@View');
Route::get('report/inventory/fifo-cost-lot-tracking/pdf', 'Report\InventoryReportController@inventoryFifoCostLotTrackingReportPdf')
    ->middleware('role.check:InventoryReport@View');
// PDF convert to JPG in Mobile
Route::get('report/inventory/fifo-cost-lot-tracking/pdfmobile','Report\InventoryReportController@pdfMobilenventoryFifoCostLotTrackingReport')
    ->middleware('role.check:InventoryReport@View');
// delete Jpeg from folder mobile print
Route::delete('report/inventory/fifo-cost-lot-tracking/pdfmobiledelete/{folderdate}','Report\InventoryReportController@pdfMobilenventoryFifoCostLotTrackingReportDelete')
    ->middleware('role.check:InventoryReport@Delete');
Route::get('report/inventory/valuation', 'Report\InventoryReportController@inventoryValuationReport')
    ->middleware('role.check:InventoryReport@View');
Route::get('report/inventory/valuation/pdf', 'Report\InventoryReportController@inventoryValuationReportPdf')
    ->middleware('role.check:InventoryReport@View');
// PDF convert to JPG in Mobile
Route::get('report/inventory/valuation/pdfmobile','Report\InventoryReportController@pdfMobileinventoryValuationReport')
    ->middleware('role.check:InventoryReport@View');
// delete Jpeg from folder mobile print
Route::delete('report/inventory/valuation/pdfmobiledelete/{folderdate}','Report\InventoryReportController@pdfMobileinventoryValuationReportDelete')
    ->middleware('role.check:InventoryReport@Delete');

/**
 * Tax Summary Report API
 */

// tax summary report
Route::get('report/tax/summary', 'Report\TaxReportController@taxSummaryReport')
    ->middleware('role.check:TaxSummaryReport@View');
Route::get('report/tax/summary/pdf', 'Report\TaxReportController@taxSummaryReportPdf')
    ->middleware('role.check:TaxSummaryReport@View');

/**
 * Tax summary detail Report API
 */
// tax details report
Route::get('report/tax/details', 'Report\TaxReportController@taxDetailsReport')
  ->middleware('role.check:TaxByProductsReport@View');
Route::get('report/tax/details/pdf', 'Report\TaxReportController@taxDetailsReportPdf')
  ->middleware('role.check:TaxByProductsReport@View');


// tax summary report time duration
Route::get('report/tax/summary_time_duration', 'Report\TaxReportController@taxSummaryReportTimeDuration')
    ->middleware('role.check:TaxSummaryTimeDurationReport@View');


Route::get('report/tax/summary/pdf_time_duration', 'Report\TaxReportController@taxSummaryReportPdfTimeDuration')
    ->middleware('role.check:TaxReportView@View');
// tax details report time duration
Route::get('report/tax/details_time_duration', 'Report\TaxReportController@taxDetailsReportTimeDuration')
  ->middleware('role.check:TaxByProductsTimeDurationReport@View');
Route::get('report/tax/details/pdf_time_duration', 'Report\TaxReportController@taxDetailsReportPdfTimeDuration')
  ->middleware('role.check:TaxReportView@View');  
// tax details customers report time duration
Route::get('report/tax_customers/details_time_duration', 'Report\TaxReportController@taxDetailsCustomersReportTimeDuration')
  ->middleware('role.check:TaxByCustomerReport@View');

Route::get('report/tax_customers/details/pdf_time_duration', 'Report\TaxReportController@taxDetailsCustomersReportPdfTimeDuration')
  ->middleware('role.check:TaxReportView@View');

// tax details suppliers report time duration
Route::get('report/tax_suppliers/details_time_duration', 'Report\TaxReportController@taxDetailsSuppliersReportTimeDuration')
  ->middleware('role.check:TaxBySupplierReport@View');

Route::get('report/tax_suppliers/details/pdf_time_duration', 'Report\TaxReportController@taxDetailsSuppliersReportPdfTimeDuration')
  ->middleware('role.check:TaxReportView@View');  

Route::get('report/inventory/committedstock', 'Report\InventoryReportController@committedStockReport')
  ->middleware('role.check:InventoryReport@View');
Route::get('report/inventory/committedstock/pdf', 'Report\InventoryReportController@committedStockReportPdf')
  ->middleware('role.check:InventoryReport@View');
Route::get('report/inventory/productsales', 'Report\InventoryReportController@productSaleReport')
  ->middleware('role.check:InventoryReport@View');
Route::get('report/inventory/productsales/pdf', 'Report\InventoryReportController@productSaleReportPdf')
  ->middleware('role.check:InventoryReport@View');
Route::get('report/inventory/activepurchaseorders', 'Report\InventoryReportController@activePurchaseOrdersReport')
  ->middleware('role.check:InventoryReport@View');
Route::get('report/inventory/activepurchaseorders/pdf', 'Report\InventoryReportController@activePurchaseOrdersReportPdf')
  ->middleware('role.check:InventoryReport@View');

// Accounting Reports

Route::get('report/ledger', 'Report\AccountingReportController@generalLedgerReport') ->middleware('role.check:GeneralLedgerReport@View');;
Route::get('report/ledger/pdf', 'Report\AccountingReportController@generalLedgerReportPdf') ->middleware('role.check:GeneralLedgerReport@View');;
Route::get('report/account_history/{account_id}', 'Report\AccountingReportController@showAccountHistory');

/**
 * Contact Report API
 */
Route::get('report/customer/balance', 'Report\CustomerReportController@customerBalanceReport')
    ->middleware('role.check:CustomerBalanceReport@View');
Route::get('report/customer/balance/pdf', 'Report\CustomerReportController@customerBalanceReportPdf')
    ->middleware('role.check:CustomerBalanceReport@View');

/**
 * Receivable Report API
 */
Route::get('report/receivable/summary', 'Report\SalesReportController@receivableSummary')
    ->middleware('role.check:ReceivableSummaryReport@View');
Route::get('report/receivable/summary/pdf', 'Report\SalesReportController@receivableSummaryPdf')
    ->middleware('role.check:ReceivableSummaryReport@View');
Route::get('report/receivable/details', 'Report\SalesReportController@receivableDetails')
    ->middleware('role.check:ReceivableDetailReport@View');
Route::get('report/receivable/details/pdf', 'Report\SalesReportController@receivableDetailsPdf')
    ->middleware('role.check:ReceivableDetailReport@View');

/**
 * Credit Note Reports API
 */

Route::get('report/creditnote', 'Report\SalesReportController@creditNoteReport')
    ->middleware('role.check:CreditNotesReport@View');
Route::get('report/creditnote/pdf', 'Report\SalesReportController@creditNoteReportPdf')
    ->middleware('role.check:CreditNotesReport@View');

/**
 * AR Aging Report API
 */
Route::get('report/aragingsummary', 'Report\AgingReportController@aagingReportSummary')
    ->middleware('role.check:ArAgingReport@View');
Route::get('report/aragingsummarypdf', 'Report\AgingReportController@aagingReportSummaryPdf')
    ->middleware('role.check:ArAgingReport@View');
Route::get('report/aragingsummarydetails', 'Report\AgingReportController@aagingReportSummaryDetails')
    ->middleware('role.check:ArAgingDetailsReport@View');
Route::get('report/aragingsummarydetailspdf', 'Report\AgingReportController@aagingReportSummaryDetailsPdf')
    ->middleware('role.check:ArAgingDetailsReport@View');
// get report contacts
Route::get('report/contact', 'Report\AgingReportController@getContacts')->middleware('role.check:CustomerReport@View');   
// get report items
Route::get('report/item', 'Report\AgingReportController@getItems')->middleware('role.check:CustomerReport@View');                   