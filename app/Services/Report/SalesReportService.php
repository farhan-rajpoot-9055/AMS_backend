<?php

namespace App\Services\Report;

use App\Models\AdvancePayment\PaymentRefund;
use App\Models\Contact\Contact;
use App\Models\Estimates\Estimates;
use App\Models\Estimates\EstimatesItemDetail;
use App\Models\Item\Item;
use App\Models\Organization\OrganizationUser;
use App\Models\Role;
use App\Models\SalesReturn\CreditNoteDetails;
use App\Models\SalesReturn\CreditNotes;
use App\Models\SalesReturn\CreditRefund;
use App\Models\SalesReturn\SaleReturn;
use App\Models\SalesReturn\SalesReturnDetails;
use App\Models\User;
use App\Queries\PaymentReceiveReportQuery;
use App\Services\PreferenceService;
use DB;
use App\Models\SalesOrder\SalesOrder;
use App\Models\SalesOrder\SalesOrderItemDetail;
use App\Models\Invoice\Invoice;
use App\Models\Invoice\InvoicePaymentRecord;
use App\Models\Package\Package;
use App\Models\Package\PackageItemDetail;
use App\Models\Organization\Organization;
use App\Models\Currency\Currency;
use App\Models\Warehouse;
use App\Models\Invoice\InvoiceItemDetail;
use Illuminate\Support\Facades\File;

class SalesReportService extends BaseReportService
{
    private $paymentReceiveReportQuery;
    /**
     * SalesReportService constructor.
     *
     * @param $sortBy
     * @param $orderBy
     * @param $view
     * @param $page
     * @param $date_range
     * @param $start
     * @param $end
     * @param $warehouseId
     * @param $contactId
     * @param $status
     * @param $item
     * @param $items
     */
    public function __construct($sortBy, $orderBy, $view, $page,$date_range, $start, $end, $warehouseId, $status, $contactId, $item, $items)
    {
        parent::__construct($sortBy, $orderBy, $view, $page, $date_range, $start, $end, $warehouseId, $status, $contactId, $item, $items);
        $this->paymentReceiveReportQuery = new PaymentReceiveReportQuery();
    }

    /**
     * Returns the sales order report
     *
     * @return array
     */
    public function getSalesOrderReport()
    {
        //dd($this->startingDate."--->".$this->endingDate);
        $preference = with(new PreferenceService())->getSalesOrderPreference()->preferences;
        if($this->warehouseId !== 'all') {
            $salesOrders = SalesOrder::select('sales_orders.*', 'sales_order_item_details.amount as amount', 'sales_orders.display_name')
              //->leftJoin('contacts', 'sales_orders.customer_id', '=', 'contacts.id')
              //->join('sales_order_item_details', 'sales_order_item_details.sales_order_id', '=', 'sales_orders.id')
              ->leftJoin('sales_order_item_details', 'sales_orders.id', '=', 'sales_order_item_details.sales_order_id')
              ->whereNull('sales_order_item_details.deleted_at')
              ->where('sales_orders.organization_id', request()->get('_current_user')->current_organization_id)
              ->where('sales_orders.deleted_at', null)
              ->where('sales_order_item_details.warehouse_id', $this->warehouseId)
              ->whereBetween('sales_orders.order_date', [$this->startingDate, $this->endingDate]);

            $totalSalesAmount = SalesOrder::select('sales_orders.*', 'sales_order_item_details.amount as amount')
              ->where('sales_orders.organization_id', request()->get('_current_user')->current_organization_id)
              ->leftJoin('sales_order_item_details', 'sales_orders.id', '=', 'sales_order_item_details.sales_order_id')
              ->whereNull('sales_order_item_details.deleted_at')
              ->where('sales_orders.deleted_at', null)
              ->where('sales_order_item_details.warehouse_id', $this->warehouseId)
              ->whereBetween('sales_orders.order_date', [$this->startingDate, $this->endingDate]);
        }else{
            $salesOrders = SalesOrder::select('sales_orders.*')
              //->leftJoin('contacts', 'sales_orders.customer_id', '=', 'contacts.id')
              ->where('sales_orders.organization_id', request()->get('_current_user')->current_organization_id)
              ->where('sales_orders.deleted_at', null)
              ->whereBetween('sales_orders.order_date', [$this->startingDate, $this->endingDate]);

            $totalSalesAmount = SalesOrder::where('sales_orders.organization_id', request()->get('_current_user')->current_organization_id)
              ->where('sales_orders.deleted_at', null)
              ->whereBetween('sales_orders.order_date', [$this->startingDate, $this->endingDate]);
        }

        //return $this->status;

        /*if ($this->warehouseId !== 'all') {
            $salesOrders = $salesOrders
                ->where('sales_order_item_details.warehouse_id', $this->warehouseId);
            $totalSalesAmount = $totalSalesAmount
                ->where('sales_order_item_details.warehouse_id', $this->warehouseId);
        }*/

        if ($this->status !== 'all') {
            switch ($this->status) {
                case 'draft':
                case 'onhold':
                case 'void':
                    $salesOrders = $salesOrders
                        ->where('sales_orders.status', $this->status);
                    $totalSalesAmount = $totalSalesAmount
                        ->where('sales_orders.status', $this->status);
                    break;
                case 'confirmed':
                    if ($preference->invoice && $preference->shipment) {
                        /*$salesOrders = $salesOrders
                            ->where(function ($query) {
                                $query->whereRaw("IFNULL(sales_orders.invoice_status, '') <> 'invoiced'")->union(function ($query2){
                                  $query2->whereRaw("sales_orders.invoice_status = 'partially invoiced'");
                                  $query2->whereRaw("sales_orders.status = 'confirmed' and sales_orders.deleted_at is null");
                                });
                                $query->whereRaw("IFNULL(sales_orders.shipment_status, '') <> 'delivered'")->union(function ($query4){
                                  $query4->whereRaw("sales_orders.shipment_status = 'partially delivered'");
                                  $query4->whereRaw("sales_orders.status = 'confirmed' and sales_orders.deleted_at is null");
                                });
                                $query->whereRaw("sales_orders.status = 'confirmed' and sales_orders.deleted_at is null");
                            });
                        $totalSalesAmount = $totalSalesAmount
                            ->where(function ($query) {
                                $query->whereRaw("IFNULL(sales_orders.invoice_status, '') <> 'invoiced'")->union(function ($query3){
                                  $query3->whereRaw("sales_orders.invoice_status = 'partially invoiced'");
                                  $query3->whereRaw("sales_orders.status = 'confirmed' and sales_orders.deleted_at is null");
                                });
                                $query->whereRaw("IFNULL(sales_orders.shipment_status, '') <> 'delivered'")->union(function ($query5){
                                  $query5->whereRaw("sales_orders.shipment_status = 'partially delivered'");
                                  $query5->whereRaw("sales_orders.status = 'confirmed' and sales_orders.deleted_at is null");
                                });
                                $query->whereRaw("sales_orders.status = 'confirmed' and sales_orders.deleted_at is null");
                            });*/
                        /*$salesOrders = $salesOrders
                          ->where(function ($query) {
                            $query->whereRaw("IFNULL(sales_orders.invoice_status, '') <> 'invoiced' AND IFNULL(sales_orders.shipment_status, '') <> 'delivered'");
                            //$query->orWhereRaw("IFNULL(sales_orders.shipment_status, '') <> 'delivered'");
                            $query->whereRaw("sales_orders.status = 'confirmed' and sales_orders.deleted_at is null");
                          });
                        $totalSalesAmount = $totalSalesAmount
                          ->where(function ($query) {
                            $query->whereRaw("IFNULL(sales_orders.invoice_status, '') <> 'invoiced' AND IFNULL(sales_orders.shipment_status, '') <> 'delivered'");
                            //$query->orWhereRaw("IFNULL(sales_orders.shipment_status, '') <> 'delivered'");
                            $query->whereRaw("sales_orders.status = 'confirmed' and sales_orders.deleted_at is null");
                          });*/
                        /*$salesOrders = $salesOrders
                          ->where(function ($query) {
                            $query->whereRaw("IFNULL(sales_orders.invoice_status, '') NOT IN('invoiced') AND IFNULL(sales_orders.shipment_status, '') NOT IN('delivered')");
                            //$query->orWhereRaw("IFNULL(sales_orders.shipment_status, '') <> 'delivered'");
                            $query->whereRaw("sales_orders.status = 'confirmed' and sales_orders.deleted_at is null");
                          });
                        $totalSalesAmount = $totalSalesAmount
                          ->where(function ($query) {
                            $query->whereRaw("IFNULL(sales_orders.invoice_status, '') NOT IN('invoiced') AND IFNULL(sales_orders.shipment_status, '') NOT IN('delivered')");
                            //$query->orWhereRaw("IFNULL(sales_orders.shipment_status, '') <> 'delivered'");
                            $query->whereRaw("sales_orders.status = 'confirmed' and sales_orders.deleted_at is null");
                          });*/
                        $salesOrders = $salesOrders
                          ->where(function ($query) {
                            $query->whereRaw("(IFNULL(sales_orders.invoice_status, '') NOT IN('invoiced') OR IFNULL(sales_orders.shipment_status, '') NOT IN('delivered'))");
                            //$query->orWhereRaw("IFNULL(sales_orders.shipment_status, '') <> 'delivered'");
                            $query->whereRaw("sales_orders.status = 'confirmed' and sales_orders.deleted_at is null");
                          });
                        $totalSalesAmount = $totalSalesAmount
                          ->where(function ($query) {
                            $query->whereRaw("(IFNULL(sales_orders.invoice_status, '') NOT IN('invoiced') OR IFNULL(sales_orders.shipment_status, '') NOT IN('delivered'))");
                            //$query->orWhereRaw("IFNULL(sales_orders.shipment_status, '') <> 'delivered'");
                            $query->whereRaw("sales_orders.status = 'confirmed' and sales_orders.deleted_at is null");
                          });
                    }else if($preference->invoice)
                    {
                        $salesOrders = $salesOrders
                            ->whereRaw("IFNULL(sales_orders.invoice_status, '') <> 'invoiced' and sales_orders.status = 'confirmed' and sales_orders.deleted_at is null");
                        $totalSalesAmount = $totalSalesAmount
                            ->whereRaw("IFNULL(sales_orders.invoice_status, '') <> 'invoiced' and sales_orders.status = 'confirmed' and sales_orders.deleted_at is null");
                    }else if($preference->shipment)
                    {
                        $salesOrders = $salesOrders
                            ->whereRaw("IFNULL(sales_orders.shipment_status, '') <> 'delivered' and sales_orders.status = 'confirmed' and sales_orders.deleted_at is null");
                        $totalSalesAmount = $totalSalesAmount
                            ->whereRaw("IFNULL(sales_orders.shipment_status, '') <> 'delivered' and sales_orders.status = 'confirmed' and sales_orders.deleted_at is null");
                    }
                    break;
                case 'closed':
                    if($preference->invoice)
                    {
                        $salesOrders = $salesOrders
                            ->where('sales_orders.invoice_status', 'invoiced');
                        $totalSalesAmount = $totalSalesAmount
                            ->where('sales_orders.invoice_status', 'invoiced');
                    }
                    if($preference->shipment)
                    {
                        $salesOrders = $salesOrders
                            ->where('sales_orders.shipment_status', 'delivered');
                        $totalSalesAmount = $totalSalesAmount
                            ->where('sales_orders.shipment_status', 'delivered');
                    }
                    break;
                case 'shipped':
                    $salesOrderIds = SalesOrderItemDetail::select('sales_orders.id')
                        ->leftJoin('sales_orders', 'sales_order_item_details.sales_order_id', '=', 'sales_orders.id')
                        ->groupBy('sales_order_item_details.sales_order_id')
                        ->havingRaw(DB::raw("sum(quantity) = sum(shipped)"))
                        ->pluck('sales_orders.id')->toArray();
                    $salesOrders = $salesOrders->whereIn('sales_orders.id', $salesOrderIds);
                    $totalSalesAmount = $totalSalesAmount->whereIn('sales_orders.id', $salesOrderIds);
                    break;
                case 'dropshipped':
                    $salesOrders = $salesOrders
                        ->whereNotNull('sales_orders.dropship_status');
                    $totalSalesAmount = $totalSalesAmount
                        ->whereNotNull('sales_orders.dropship_status');
                    break;
                case 'backorder':
                    $salesOrders = $salesOrders
                        ->whereNotNull('sales_orders.backorder_status');
                    $totalSalesAmount = $totalSalesAmount
                        ->whereNotNull('sales_orders.backorder_status');
                    break;
                case 'fulfilled':
                    $salesOrderIds = SalesOrderItemDetail::select('sales_orders.id')
                        ->leftJoin('sales_orders', 'sales_order_item_details.sales_order_id', '=', 'sales_orders.id')
                        ->groupBy('sales_order_item_details.sales_order_id')
                        ->havingRaw(DB::raw("sum(quantity) = sum(delivered)"))
                        ->pluck('sales_orders.id')->toArray();
                    $salesOrders = $salesOrders->whereIn('sales_orders.id', $salesOrderIds);
                    $totalSalesAmount = $totalSalesAmount->whereIn('sales_orders.id', $salesOrderIds);
                    break;
                case 'invoiced':
                    $salesOrders = $salesOrders
                        ->whereNotNull('sales_orders.invoice_status');
                    $totalSalesAmount = $totalSalesAmount
                        ->whereNotNull('sales_orders.invoice_status');
                    break;
            }
        }

        $salesOrders = $salesOrders->orderBy(
            $this->sortBy,
            $this->orderBy
        );

        if($this->warehouseId !== 'all') {
            $totalSalesAmount = $totalSalesAmount->sum('amount');
        }else{
            $totalSalesAmount = $totalSalesAmount->sum('total');
        }

        $salesOrders = $this->view ? $salesOrders->paginate($this->view) : $salesOrders->get();
        $filter = $this->setFilterForSaleOrder($this->warehouseId, $this->status);
        return [
            'data' => $salesOrders,
            'total_sales_amount' => formatNumber($totalSalesAmount, 'price'),
            'warehouse_list' => Warehouse::where('organization_id', request()->get('_current_user')->current_organization_id)->get(),
            'organization' => Organization::where('id', request()->get('_current_user')->current_organization_id)->with(['baseCurrency'])->first(),
            'filter' => $filter
        ];
    }

    /**
     * Returns the sales order report pdf
     *
     * @return mixed
     */
    public function getSalesOrderReportPdf()
    {
        $this->view = 0;
        $organization = Organization::where('id', request()->get('_current_user')->current_organization_id)->first();
        $currency = Currency::where('organization_id', $organization->id)->where('id', $organization->base_currency_id)->first();
        $salesOrderReport = $this->getSalesOrderReport();
        return \PDF::loadView(
            'pdf.sales-order-report-pdf',
            [
                'result' => [
                    $salesOrderReport['data'],
                    $salesOrderReport['total_sales_amount'],
                    $organization,
                    //convertTimeToUserZone($this->startingDate, request()->get('_current_organization')->time_zone),
                    $this->startingDate,
                    //convertTimeToUserZone($this->endingDate, request()->get('_current_organization')->time_zone),
                    $this->endingDate,
                    $currency,
                    $salesOrderReport['filter']
                ]
            ]
        )->stream();
    }
    public function pdfMobileSalesOrderReport()
    {
        $this->view = 0;
        $organization = Organization::where('id', request()->get('_current_user')->current_organization_id)->first();
        $currency = Currency::where('organization_id', $organization->id)->where('id', $organization->base_currency_id)->first();
        $salesOrderReport = $this->getSalesOrderReport();
        $pdf = \PDF::loadView(
            'pdf.sales-order-report-pdf',
            [
                'result' => [
                    $salesOrderReport['data'],
                    $salesOrderReport['total_sales_amount'],
                    $organization,
                    //convertTimeToUserZone($this->startingDate, request()->get('_current_organization')->time_zone),
                    $this->startingDate,
                    //convertTimeToUserZone($this->endingDate, request()->get('_current_organization')->time_zone),
                    $this->endingDate,
                    $currency,
                    $salesOrderReport['filter']
                ]
            ]
        );
        $img_name = imagickConversion($pdf,'sales-order-report-pdf');
        return $img_name;
    }
    /**
     * Imagic Jpg Folder Delete Function
     * @param string $folderdate
     * @return mixed
     */
    public function pdfMobileSalesOrderReportDelete($folderdate)
    {

        $user_id = request()->_current_user->id;
        $date = $folderdate;

        $printFolderName = 'sales-order-report-pdf'.'_'.$user_id."_".$date;

        $dir_path = storage_path('app/public/'.$printFolderName);
        $files = File::files($dir_path);
        $filecount = 0;

        if ($files !== false) {
            $filecount = count($files);
        }
        if($filecount > 0){
            File::deleteDirectory($dir_path);
            return 'Success: Directory Delete';
        }else{
            return 'Error: No Directory Found';
        }

    }

    /**
     * Returns the sales order invoice report
     *
     * @return array
     */
    public function getInvoiceReport()
    {
        $dateRange = [];
        $today = convertTimeToUserZone(
            date('Y-m-d H:i:s'),
            request()->get('_current_organization')->time_zone,
            'Y-m-d 00:00:00'
        );
        if ($this->date_range) {
            $dateRange = DateRangeFilter($this->date_range, $today, $this->start, $this->end);
        }
        $invoicesHistory = Invoice::select(
          'invoices.status',
          'invoices.invoice_date',
          'invoices.due_date',
          'invoices.invoice_no',
          'invoices.order_no as sales_order_no',
          //'contacts.display_name as customer_name',
          'invoices.total as invoice_amount',
          'invoices.payment_due as balance_due',
          'invoices.display_name as customer_name'
        )
          //->join('contacts', 'contacts.id', '=', 'invoices.customer_id')
          ->join('invoice_item_details', 'invoice_item_details.invoice_id', '=', 'invoices.id')
          ->where('invoices.organization_id', request()->get('_current_user')->current_organization_id)
          ->whereNull('invoices.deleted_at')
          ->whereNull('invoice_item_details.deleted_at')
          ->groupBy('invoices.id');

            if ($dateRange['start'] === $dateRange['end']) {
                $invoicesHistory->whereDate('invoices.invoice_date', $dateRange['start']);
            } else {
                $invoicesHistory->whereBetween('invoices.invoice_date',[$dateRange['start'], $dateRange['end']]);
            }
        $totalInvoiceAndDueAmount = Invoice::select(
            DB::raw('sum(invoices.total) as total_invoice_amount, sum(invoices.payment_due) as total_payment_due' )
        )
            ->where('invoices.organization_id', request()->get('_current_user')->current_organization_id)
            //->where('invoices.deleted_at', NULL)
            ->whereNull('invoices.deleted_at');
        if ($dateRange['start'] === $dateRange['end']) {
            $totalInvoiceAndDueAmount->whereDate('invoices.invoice_date', $dateRange['start']);
        } else {
            $totalInvoiceAndDueAmount->whereBetween('invoices.invoice_date',[$dateRange['start'], $dateRange['end']]);
        }

        if ($this->warehouseId !== 'all') {
            $warehouseFilteredInvoiceIds = InvoiceItemDetail::where('warehouse_id', $this->warehouseId)->pluck('invoice_id');
            $invoicesHistory = $invoicesHistory
                ->whereIn('invoices.id', $warehouseFilteredInvoiceIds);
            $totalInvoiceAndDueAmount = $totalInvoiceAndDueAmount
                ->whereIn('invoices.id', $warehouseFilteredInvoiceIds);
        }

        if ($this->status !== 'all') {
            switch ($this->status) {
                case 'draft':
                case 'paid':
                case 'void':
                    $invoicesHistory = $invoicesHistory
                        ->where('invoices.status', $this->status);
                    $totalInvoiceAndDueAmount = $totalInvoiceAndDueAmount
                        ->where('invoices.status', $this->status);
                    break;
                case 'unpaid':
                    $invoicesHistory = $invoicesHistory
                        ->where('invoices.status', 'sent');
                    $totalInvoiceAndDueAmount = $totalInvoiceAndDueAmount
                        ->where('invoices.status', 'sent');
                    break;
                case 'overdue':
                    $today = date('Y-m-d');
                    $today = $today.' 23:59:59';
                    /*$today = convertTimeToUserZone(date('Y-m-d'), request()->get('_current_organization')->time_zone);
                    $temp = explode(" ", $today);
                    $today = $temp[0].' 23:59:59';*/
                    //var_dump($today);
                    $invoicesHistory = $invoicesHistory
                        ->where('invoices.due_date', '<', $today)->whereNotIn('invoices.status', ['draft', 'paid']);
                    $totalInvoiceAndDueAmount = $totalInvoiceAndDueAmount
                        ->where('invoices.due_date', '<', $today)->whereNotIn('invoices.status', ['draft', 'paid']);
                    break;
                case 'sent':
                    $invoicesHistory = $invoicesHistory->where('invoices.status', 'sent')
                        ->where('invoices.due_date', '>', $today);
                    $totalInvoiceAndDueAmount = $totalInvoiceAndDueAmount->where('invoices.status', 'sent')
                        ->where('invoices.due_date', '>', $today);
                    break;
                case 'partially paid':
                    $invoicesHistory = $invoicesHistory->where('invoices.status', 'partially paid')
                        ->where('invoices.due_date', '>', $today);
                    $totalInvoiceAndDueAmount = $totalInvoiceAndDueAmount->where('invoices.status', 'partially paid')
                        ->where('invoices.due_date', '>', $today);
                    break;
            }
        }

        $invoicesHistory = $invoicesHistory->orderBy(
            $this->sortBy == 'created_at' ? 'invoices.created_at' : $this->sortBy,
            $this->orderBy
        );

        if($this->contactId !== 'all'){
            $invoicesHistory = $invoicesHistory->where('customer_id', $this->contactId);
            $totalInvoiceAndDueAmount = $totalInvoiceAndDueAmount->where('customer_id', $this->contactId);
        }
        $totalInvoiceAndDueAmount = $totalInvoiceAndDueAmount->first();

        //return $invoicesHistory->get();

        $invoicesHistory = $this->view ? $invoicesHistory->paginate($this->view) : $invoicesHistory->get();
        $filter = $this->setFilterForInvoiceReport($this->warehouseId, $this->status);
        /*$finalInvoiceHistory = null;
        foreach($invoicesHistory as $invoice){
          print_r($invoice->sales_order_no);
        }
        return false;*/
        return [
            'data' => $invoicesHistory,
            'total_invoiced_amount' => $totalInvoiceAndDueAmount->total_invoice_amount == null ? 0 : formatNumber($totalInvoiceAndDueAmount->total_invoice_amount, 'price'),
            'total_payment_due' => $totalInvoiceAndDueAmount->total_payment_due == null ? 0 : formatNumber($totalInvoiceAndDueAmount->total_payment_due, 'price'),
            'warehouse_list' => Warehouse::where('organization_id', request()->get('_current_user')->current_organization_id)->get(),
            'organization' => Organization::where('id', request()->get('_current_user')->current_organization_id)->with(['baseCurrency'])->first(),
            'filter' => $filter
        ];
    }

    /**
     * Returns the invoice report pdf
     *
     * @return mixed
     */
    public function getInvoiceReportPdf()
    {

        $dateRange =[];
        $startingDate = null;
        $endingDate = null;
        $this->view = 0;
        $organization = Organization::where('id', request()->get('_current_user')->current_organization_id)->first();
        $currency = Currency::where('organization_id', $organization->id)->where('id', $organization->base_currency_id)->first();
        $invoiceReport = $this->getInvoiceReport();
        $today = convertTimeToUserZone(
            date('Y-m-d H:i:s'),
            request()->get('_current_organization')->time_zone,
            'Y-m-d 00:00:00'
        );
        if ($this->date_range) {
            $dateRange = DateRangeFilter($this->date_range, $today, $this->start, $this->end);
        }
        if(!empty($dateRange)){
            $startingDate = $dateRange['start'];
            $endingDate = $dateRange['end'];
        }
        //$filterName = $this->getDateRangeFilterName($this->date_range);
        return \PDF::loadView(
            'pdf.invoice-report-pdf',
            [
                'result' =>
                    [
                        $invoiceReport['data'],
                        [
                            'total_invoiced_amount' => $invoiceReport['total_invoiced_amount'],
                            'total_payment_due' => $invoiceReport['total_payment_due']
                        ],
                        $organization,
                        //convertTimeToUserZone($this->startingDate, request()->get('_current_organization')->time_zone),
                        $startingDate,
                        //convertTimeToUserZone($this->endingDate, request()->get('_current_organization')->time_zone),
                        $endingDate,
                        $currency,
                        $invoiceReport['filter'],
                        //$filterName
                    ]
            ]
        )->stream();
    }
    public function pdfMobileInvoiceReport()
    {
        $this->view = 0;
        $organization = Organization::where('id', request()->get('_current_user')->current_organization_id)->first();
        $currency = Currency::where('organization_id', $organization->id)->where('id', $organization->base_currency_id)->first();
        $invoiceReport = $this->getInvoiceReport();
        $pdf = \PDF::loadView(
            'pdf.invoice-report-pdf',
            [
                'result' =>
                    [
                        $invoiceReport['data'],
                        [
                            'total_invoiced_amount' => $invoiceReport['total_invoiced_amount'],
                            'total_payment_due' => $invoiceReport['total_payment_due']
                        ],
                        $organization,
                        //convertTimeToUserZone($this->startingDate, request()->get('_current_organization')->time_zone),
                        $this->startingDate,
                        //convertTimeToUserZone($this->endingDate, request()->get('_current_organization')->time_zone),
                        $this->endingDate,
                        $currency,
                        $invoiceReport['filter']
                    ]
            ]
        );
        $img_name = imagickConversion($pdf,'invoice-report-pdf');
        return $img_name;
    }
    /**
     * Imagic Jpg Folder Delete Function
     * @param string $folderdate
     * @return mixed
     */
    public function pdfMobileInvoiceReportDelete($folderdate)
    {

        $user_id = request()->_current_user->id;
        $date = $folderdate;

        $printFolderName = 'invoice-report-pdf'.'_'.$user_id."_".$date;

        $dir_path = storage_path('app/public/'.$printFolderName);
        $files = File::files($dir_path);
        $filecount = 0;

        if ($files !== false) {
            $filecount = count($files);
        }
        if($filecount > 0){
            File::deleteDirectory($dir_path);
            return 'Success: Directory Delete';
        }else{
            return 'Error: No Directory Found';
        }

    }

    /**
     * Returns the estimates report
     *
     * @return array
     */
    public function getEstimateReport()
    {
        $dateRange = [];
        $today = convertTimeToUserZone(
            date('Y-m-d H:i:s'),
            request()->get('_current_organization')->time_zone,
            'Y-m-d 00:00:00'
        );
        $preferences  = with(new PreferenceService())->getEstimatePreference();
        $maxEstimateAge = ($preferences['preferences']->maximum_estimate_age) ? $preferences['preferences']->maximum_estimate_age : config('constants.MAXIMUM_ESTIMATE_AGE');
        if ($this->date_range) {
            $dateRange = DateRangeFilter($this->date_range, $today, $this->start, $this->end);
        }
        $estimateHistory = Estimates::select(
            'estimates.status',
            'estimates.estimate_date',
            'estimates.expiry_date',
            'estimates.estimate_no',
            'estimates.estimate_accept_date',
            //'contacts.display_name as customer_name',
            'estimates.total as estimate_amount',
            'estimates.display_name as customer_name',
            'estimates.reference as reference'
            )
            ->where('estimates.organization_id', request()->get('_current_user')->current_organization_id)
            //->join('contacts', 'contacts.id', '=', 'invoices.customer_id')
            ->join('estimate_item_details', 'estimate_item_details.estimate_id', '=', 'estimates.id')
            ->whereNull('estimates.deleted_at')
            ->whereNull('estimate_item_details.deleted_at')
            ->groupBy('estimates.id');

        if ($dateRange['start'] === $dateRange['end']) {
            $estimateHistory->whereDate('estimates.estimate_date', $dateRange['start']);
        } else {
            $estimateHistory->whereBetween('estimates.estimate_date',[$dateRange['start'], $dateRange['end']]);
        }



        $totalInvoiceAndDueAmount = Estimates::select(
            DB::raw('sum(estimates.total) as total_estimate_amount' )
        )
            ->where('estimates.organization_id', request()->get('_current_user')->current_organization_id)
            //->where('invoices.deleted_at', NULL)
            ->whereNull('estimates.deleted_at');
        if ($dateRange['start'] === $dateRange['end']) {
            $totalInvoiceAndDueAmount->whereDate('estimates.estimate_date', $dateRange['start']);
        } else {
            $totalInvoiceAndDueAmount->whereBetween('estimates.estimate_date',[$dateRange['start'], $dateRange['end']]);
        }

        if ($this->warehouseId !== 'all') {
            $warehouseFilteredInvoiceIds = EstimatesItemDetail::where('warehouse_id', $this->warehouseId)->pluck('estimate_id')
                ->where('organization_id', request()->get('_current_user')->current_organization_id);
            $estimateHistory = $estimateHistory
                ->whereIn('estimates.id', $warehouseFilteredInvoiceIds);
            $totalInvoiceAndDueAmount = $totalInvoiceAndDueAmount
                ->whereIn('estimates.id', $warehouseFilteredInvoiceIds);
        }

        if ($this->status !== 'all') {
            switch ($this->status) {
                case 'draft':
                    $estimateHistory->where(function ($query) {
                        $query->where('status','draft')
                            ->orWhere('status','pending');
                    });
                    $totalInvoiceAndDueAmount = $totalInvoiceAndDueAmount
                        ->where('status','draft')
                        ->orWhere('status','pending');
                    break;

                case 'accepted':
                    $estimateHistory->where('status','accepted')
                        ->whereRaw("DATE_ADD(estimate_accept_date , INTERVAL ".$maxEstimateAge.") > '".$today."'");
                    $totalInvoiceAndDueAmount = $totalInvoiceAndDueAmount
                        ->where('status','accepted');
                    break;
                case 'sent':
                    $estimateHistory->where(function ($query) {
                        $query->where('status','sent')
                            ->orWhere('status','re_sent');
                    })->where('expiry_date' ,'>', $today);
                    $totalInvoiceAndDueAmount = $totalInvoiceAndDueAmount
                        ->where('status','sent');
                    break;
                case 'rejected':
                    $estimateHistory->where('status','rejected');
                    $totalInvoiceAndDueAmount = $totalInvoiceAndDueAmount
                        ->where('status','rejected');
                    break;
                case 'closed':
                    $estimateHistory->where('status','closed');
                    $totalInvoiceAndDueAmount = $totalInvoiceAndDueAmount
                        ->where('status','closed');
                    break;
                case 'invoiced':
                    $estimateHistory->where('status','invoiced')->where('expiry_date' ,'>', $today)->get()->toArray();
                    break;
                case 'expired':
                    $estimateHistory->whereRaw(" CASE WHEN `estimate_accept_date` IS NULL THEN
                CASE 
                WHEN status = 'sent' THEN
                status = 'sent' AND `expiry_date` < '".$today."'
                WHEN status = 're_sent' THEN
                status = 're_sent' AND `expiry_date` < '".$today."'
                WHEN status = 'expired' THEN
                status = 'expired'
                WHEN status = 'accepted' THEN
                status = 'accepted' AND `expiry_date` < '".$today."'
                END
                ELSE
                status = 'accepted' AND `expiry_date` < '".$today."'
                END")->get()->toArray();
                    $totalInvoiceAndDueAmount = $totalInvoiceAndDueAmount
                        ->where('estimates.expiry_date', '<', $today)->whereNotIn('estimates.status', ['draft', 'closed', 'rejected']);
                    break;
                default:
                    $estimateHistory->where('status', $this->status);
                    $totalInvoiceAndDueAmount = $totalInvoiceAndDueAmount
                        ->where('status', $this->status);
            }
        }

        $estimateHistory = $estimateHistory->orderBy(
            $this->sortBy == 'created_at' ? 'estimates.estimate_date' : $this->sortBy,
            $this->orderBy
        );

        if($this->contactId !== 'all'){
            $estimateHistory = $estimateHistory->where('customer_id', $this->contactId);
            $totalInvoiceAndDueAmount = $totalInvoiceAndDueAmount->where('customer_id', $this->contactId);
        }

        $totalInvoiceAndDueAmount = $totalInvoiceAndDueAmount->first();

        //return $estimateHis/pdftory->get();
        $estimateHistory = $this->view ? $estimateHistory->paginate($this->view) : $estimateHistory->get();
        $filter = $this->setFilterForInvoiceReport($this->warehouseId, $this->status);
        /*$finalInvoiceHistory = null;
        foreach($estimateHistory as $invoice){
          print_r($invoice->sales_order_no);
        }
        return false;*/
        return [
            'data' => $estimateHistory,
            'total_estimate_amount' => $totalInvoiceAndDueAmount->total_estimate_amount == null ? 0 : formatNumber($totalInvoiceAndDueAmount->total_estimate_amount, 'price'),
            //'total_payment_due' => $totalInvoiceAndDueAmount->total_payment_due == null ? 0 : round($totalInvoiceAndDueAmount->total_payment_due, 2),
            'warehouse_list' => Warehouse::where('organization_id', request()->get('_current_user')->current_organization_id)->get(),
            'organization' => Organization::where('id', request()->get('_current_user')->current_organization_id)->with(['baseCurrency'])->first(),
            'filter' => $filter
        ];
    }

    /**
     * Returns the invoice report pdf
     *
     * @return mixed
     */
    public function getEstimateReportPdf()
    {

        $dateRange =[];
        $startingDate = null;
        $endingDate = null;
        $this->view = 0;
        $organization = Organization::where('id', request()->get('_current_user')->current_organization_id)->first();
        $currency = Currency::where('organization_id', $organization->id)->where('id', $organization->base_currency_id)->first();
        $estimateReport = $this->getEstimateReport();
        $today = convertTimeToUserZone(
            date('Y-m-d H:i:s'),
            request()->get('_current_organization')->time_zone,
            'Y-m-d 00:00:00'
        );
        if ($this->date_range) {
            $dateRange = DateRangeFilter($this->date_range, $today, $this->start, $this->end);
        }
        if(!empty($dateRange)){
            $startingDate = $dateRange['start'];
            $endingDate = $dateRange['end'];
        }
        return \PDF::loadView(
            'pdf.estimate-report-pdf',
            [
                'result' =>
                    [
                        $estimateReport['data'],
                        [
                            'total_estimate_amount' => $estimateReport['total_estimate_amount']
                        ],
                        $organization,
                        //convertTimeToUserZone($this->startingDate, request()->get('_current_organization')->time_zone),
                        $startingDate,
                        //convertTimeToUserZone($this->endingDate, request()->get('_current_organization')->time_zone),
                        $endingDate,
                        $currency,
                        $estimateReport['filter']
                    ]
            ]
        )->stream();
    }

    /**
     * Returns the sales order customer report
     *
     * @return array
     */
    public function getCustomerReport()
    {

        $invoicesHistory = Invoice::select(
            DB::raw("COUNT(DISTINCT(invoices.id)) as countTotal,
            COUNT(invoices.id) as countOriginalTotal,
            invoices.customer_id as customer_id,
            contacts.display_name as customer_name,
            SUM(invoices.total) as invoice_amount,
            SUM(invoices.payment_due) as balance_due,
            SUM(invoice_item_details.amount) as sales_with_tax,
            SUM(invoice_item_details.tax_amount) as tax_amount")
        )
        ->leftjoin('contacts', 'contacts.id', '=', 'invoices.customer_id')
        ->leftjoin('invoice_item_details', 'invoice_item_details.invoice_id', '=', 'invoices.id')
        ->where('invoices.organization_id', request()->get('_current_user')->current_organization_id)
        ->where('invoice_item_details.organization_id', request()->get('_current_user')->current_organization_id)
        ->whereNull('invoices.deleted_at')
        ->whereNull('contacts.deleted_at')
        ->whereNull('invoice_item_details.deleted_at');

        $today = convertTimeToUserZone(
            date('Y-m-d H:i:s'),
            request()->get('_current_organization')->time_zone,
            'Y-m-d 00:00:00'
        );
        if ($this->date_range) {
            $dateRange = DateRangeFilter($this->date_range, $today, $this->start, $this->end);
            if ($dateRange['start'] === $dateRange['end']) {
                $invoicesHistory->whereDate('invoices.invoice_date', $dateRange['start'])->groupBy('invoices.customer_id');
            } else {
                $invoicesHistory->whereBetween('invoices.invoice_date',[$dateRange['start'], $dateRange['end']])->groupBy('invoices.customer_id');
            }
        }
        //dd($invoicesHistory);

        $totalInvoiceAndDueAmount = Invoice::select(
            DB::raw("SUM(invoices.total) as total_payment,
                SUM(invoice_item_details.amount) as total_invoice_amount,
                SUM(invoice_item_details.tax_amount) as total_tax_amount,
                SUM(invoices.payment_due) as total_payment_due")
            )
            ->leftjoin('invoice_item_details', function($join) {
                $join->on('invoice_item_details.invoice_id', '=', 'invoices.id');
                  //->where(DB::raw("invoice_item_details.deleted_at IS NULL"));
            })
          /*DB::raw('sum(invoices.total) as total_payment,
          IFNULL(item_detail_map.sales_with_tax, 0.00) as total_invoice_amount,
          sum(invoices.payment_due) as total_payment_due,
          IFNULL(item_detail_map.tax_amounts, 0.00) as total_tax_amount' )
        )
        ->leftjoin(DB::raw("(SELECT invoice_item_details.organization_id as organization_id,
          SUM(invoice_item_details.amount) as sales_with_tax,
          SUM(invoice_item_details.tax_amount) as tax_amounts
          FROM invoice_item_details
          WHERE invoice_item_details.organization_id = ".request()->get('_current_user')->current_organization_id."
          AND invoice_item_details.deleted_at IS NULL
          AND invoice_item_details.created_at BETWEEN '".$this->startingDate."' AND '".$this->endingDate."'
          GROUP BY invoice_item_details.organization_id) as item_detail_map"), 'item_detail_map.organization_id', '=', 'invoices.organization_id')*/
          ->whereNull('invoices.deleted_at')
          ->whereNull('invoice_item_details.deleted_at')
          ->where('invoices.organization_id', request()->get('_current_user')->current_organization_id);
        if ($this->date_range) {
            $dateRange = DateRangeFilter($this->date_range, $today, $this->start, $this->end);
            if ($dateRange['start'] === $dateRange['end']) {
                $totalInvoiceAndDueAmount->whereDate('invoices.invoice_date', $dateRange['start']);
            } else {
                $totalInvoiceAndDueAmount->whereBetween('invoices.invoice_date',[$dateRange['start'], $dateRange['end']]);
            }
        }
          //dd($this->contactId);
        if ($this->contactId && $this->contactId != 'all') {
            $invoicesHistory = $invoicesHistory->where('invoices.customer_id', $this->contactId);
            $totalInvoiceAndDueAmount = $totalInvoiceAndDueAmount->where('invoices.customer_id', $this->contactId);
        }

        /*if ($this->status !== 'all') {
            switch ($this->status) {
                case 'draft':
                case 'paid':
                case 'partially paid':
                case 'void':
                    $invoicesHistory = $invoicesHistory->where('invoices.status', $this->status);
                    $totalInvoiceAndDueAmount = $totalInvoiceAndDueAmount->where('invoices.status', $this->status);
                    break;
                case 'unpaid':
                    $invoicesHistory = $invoicesHistory->where('invoices.status', 'sent');
                    $totalInvoiceAndDueAmount = $totalInvoiceAndDueAmount->where('invoices.status', 'sent');
                    break;
                case 'overdue':
                    $today = date('Y-m-d');
                    $today = $today.' 23:59:59';*/
                    /*$today = convertTimeToUserZone(date('Y-m-d'), request()->get('_current_organization')->time_zone);
                    $temp = explode(" ", $today);
                    $today = $temp[0].' 23:59:59';*/
                    //var_dump($today);
                    /*$invoicesHistory = $invoicesHistory->where('invoices.due_date', '<', $today)->whereNotIn('invoices.status', ['draft', 'paid']);
                    $totalInvoiceAndDueAmount = $totalInvoiceAndDueAmount->where('invoices.due_date', '<', $today)->whereNotIn('invoices.status', ['draft', 'paid']);
                    break;
                case 'sent':
                    $invoicesHistory = $invoicesHistory->where('invoices.status', 'sent');
                    $totalInvoiceAndDueAmount = $totalInvoiceAndDueAmount->where('invoices.status', 'sent');
                    break;
            }
        }*/

        $invoicesHistory = $invoicesHistory->orderBy(
            $this->sortBy == 'created_at' ? 'invoices.created_at' : $this->sortBy,
            $this->orderBy
        );

        $totalInvoiceAndDueAmount = $totalInvoiceAndDueAmount->first();

        //return $invoicesHistory->get();
        $invoicesHistory = $this->view ? $invoicesHistory->paginate($this->view) : $invoicesHistory->get();
        $filter = $this->setFilterForSalesByCustomerReport($this->contactId);
        /*$finalInvoiceHistory = null;
        foreach($invoicesHistory as $invoice){
            print_r($invoice->sales_order_no);
        }
        return false;*/
        $contacts = Contact::where(['organization_id'=>request()->get('_current_user')->current_organization_id,'contact_type_id'=> 2])
            ->orderByRaw("CAST(display_name AS UNSIGNED), display_name ASC")->get();
        return [
            'data' => $invoicesHistory,
            'total_amount' => $totalInvoiceAndDueAmount->total_payment == null ? 0 : formatNumber($totalInvoiceAndDueAmount->total_payment, 'price'),
            'total_invoiced_amount' => $totalInvoiceAndDueAmount->total_invoice_amount == null ? 0 : formatNumber($totalInvoiceAndDueAmount->total_invoice_amount, 'price'),
            'total_payment_due' => $totalInvoiceAndDueAmount->total_payment_due == null ? 0 : formatNumber($totalInvoiceAndDueAmount->total_payment_due, 'price'),
            'total_tax_amount' => $totalInvoiceAndDueAmount->total_tax_amount == null ? 0 : formatNumber($totalInvoiceAndDueAmount->total_tax_amount, 'price'),
            'contact_list' => $contacts,
            'organization' => Organization::where('id', request()->get('_current_user')->current_organization_id)->with(['baseCurrency'])->first(),
            'filter' => $filter
        ];
    }

  /**
   * Returns the Customer report pdf
   *
   * @return mixed
   */
    public function getCustomerReportPdf()
    {


        $dateRange =[];
        $startingDate = null;
        $endingDate = null;
        $this->view = 0;
        $organization = Organization::where('id', request()->get('_current_user')->current_organization_id)->first();
        $currency = Currency::where('organization_id', $organization->id)->where('id', $organization->base_currency_id)->first();
        $invoiceReport = $this->getCustomerReport();
        $today = convertTimeToUserZone(
            date('Y-m-d H:i:s'),
            request()->get('_current_organization')->time_zone,
            'Y-m-d 00:00:00'
        );
        if ($this->date_range) {
            $dateRange = DateRangeFilter($this->date_range, $today, $this->start, $this->end);
        }
        if(!empty($dateRange)){
            $startingDate = $dateRange['start'];
            $endingDate = $dateRange['end'];
        }
        return \PDF::loadView(
            'pdf.customer-report-pdf',
            [
                'result' =>[
                      $invoiceReport['data'],
                      [
                        'total_invoiced_amount' => $invoiceReport['total_invoiced_amount'],
                        'total_payment_due' => $invoiceReport['total_payment_due'],
                        'total_tax_amount' => $invoiceReport['total_tax_amount']
                      ],
                      $organization,
                      //convertTimeToUserZone($this->startingDate, request()->get('_current_organization')->time_zone),
                      $startingDate,
                      //convertTimeToUserZone($this->endingDate, request()->get('_current_organization')->time_zone),
                      $endingDate,
                      $currency,
                      $invoiceReport['filter']
                  ]
            ]
        )->stream();
    }

    public function pdfMobileCustomerReport()
    {
        //$this->view = 0;
        $organization = Organization::where('id', request()->get('_current_user')->current_organization_id)->first();
        $currency = Currency::where('organization_id', $organization->id)->where('id', $organization->base_currency_id)->first();
        $invoiceReport = $this->getCustomerReport();
        $pdf = \PDF::loadView(
            'pdf.customer-report-pdf',
            [
                'result' =>[
                    $invoiceReport['data'],
                    [
                        'total_invoiced_amount' => $invoiceReport['total_invoiced_amount'],
                        'total_payment_due' => $invoiceReport['total_payment_due'],
                        'total_tax_amount' => $invoiceReport['total_tax_amount']
                    ],
                    $organization,
                    //convertTimeToUserZone($this->startingDate, request()->get('_current_organization')->time_zone),
                    $this->startingDate,
                    //convertTimeToUserZone($this->endingDate, request()->get('_current_organization')->time_zone),
                    $this->endingDate,
                    $currency,
                    $invoiceReport['filter']
                ]
            ]
        );
        $img_name = imagickConversion($pdf,'customer-report-pdf');
        return $img_name;
    }
    /**
     * Imagic Jpg Folder Delete Function
     * @param string $folderdate
     * @return mixed
     */
    public function pdfMobileCustomerReportDelete($folderdate)
    {

        $user_id = request()->_current_user->id;
        $date = $folderdate;

        $printFolderName = 'customer-report-pdf'.'_'.$user_id."_".$date;

        $dir_path = storage_path('app/public/'.$printFolderName);
        $files = File::files($dir_path);
        $filecount = 0;

        if ($files !== false) {
            $filecount = count($files);
        }
        if($filecount > 0){
            File::deleteDirectory($dir_path);
            return 'Success: Directory Delete';
        }else{
            return 'Error: No Directory Found';
        }

    }

    /**
     * Returns the sales by item report
     *
     * @return array
     */
    public function getSalesbyitemReport()
    {
        $invoicesHistory = InvoiceItemDetail::select(
            DB::raw("
                items.name as item_name,
                items.sku as item_sku,
                SUM(invoice_item_details.quantity) as sales_quantity,
                SUM(invoice_item_details.amount) as sales_with_tax,
                SUM(invoice_item_details.tax_amount) as tax_amount
            ")
        )
        ->join('items', 'items.id', '=', 'invoice_item_details.item_id')
        ->where('invoice_item_details.organization_id', request()->get('_current_user')->current_organization_id)
        ->where('items.organization_id', request()->get('_current_user')->current_organization_id)
        ->whereNull('items.deleted_at')
        ->whereNull('invoice_item_details.deleted_at');

        $today = convertTimeToUserZone(
            date('Y-m-d H:i:s'),
            request()->get('_current_organization')->time_zone,
            'Y-m-d 00:00:00'
        );
        if ($this->date_range) {
            $dateRange = DateRangeFilter($this->date_range, $today, $this->start, $this->end);
            if ($dateRange['start'] === $dateRange['end']) {
                $invoicesHistory->whereDate('invoice_item_details.updated_at', $dateRange['start'])->groupBy('invoice_item_details.item_id');
            } else {
                $invoicesHistory->whereBetween('invoice_item_details.updated_at',[$dateRange['start'], $dateRange['end']])->groupBy('invoice_item_details.item_id');
            }
        }


        //dd($invoicesHistory);

        $totalInvoiceAndDueAmount = InvoiceItemDetail::select(
            DB::raw('sum(invoice_item_details.amount) as total_invoice_amount, 
                sum(invoice_item_details.quantity) as total_quantity,
                sum(invoice_item_details.tax_amount) as total_tax_amount' )
        )
        ->where('invoice_item_details.organization_id', request()->get('_current_user')->current_organization_id)
        //->where('invoices.deleted_at', NULL)
        ->whereNull('invoice_item_details.deleted_at');

        if ($this->date_range) {
            $dateRange = DateRangeFilter($this->date_range, $today, $this->start, $this->end);
            if ($dateRange['start'] === $dateRange['end']) {
                $totalInvoiceAndDueAmount->whereDate('invoice_item_details.updated_at', $dateRange['start']);
            } else {
                $totalInvoiceAndDueAmount->whereBetween('invoice_item_details.updated_at',[$dateRange['start'], $dateRange['end']]);
            }
        }

        /*if ($this->warehouseId !== 'all') {
            $warehouseFilteredInvoiceIds = InvoiceItemDetail::where('warehouse_id', $this->warehouseId)->pluck('invoice_id');
            $invoicesHistory = $invoicesHistory->whereIn('invoices.id', $warehouseFilteredInvoiceIds);
            $totalInvoiceAndDueAmount = $totalInvoiceAndDueAmount->whereIn('invoices.id', $warehouseFilteredInvoiceIds);
        }*/

        if ($this->items != 'all' && count($this->items)) {
            $invoicesHistory = $invoicesHistory->whereIn('invoice_item_details.item_id', $this->items);
            $totalInvoiceAndDueAmount = $totalInvoiceAndDueAmount->whereIn('invoice_item_details.item_id', $this->items);
        }

        $invoicesHistory = $invoicesHistory->orderBy(
            $this->sortBy == 'created_at' ? 'invoice_item_details.created_at' : $this->sortBy,
            $this->orderBy
        );
        $totalInvoiceAndDueAmount = $totalInvoiceAndDueAmount->first();
        $invoicesHistory = $this->view ? $invoicesHistory->paginate($this->view) : $invoicesHistory->get();
        $filter = $this->setFilterForItems($this->items);
        return [
            'data' => $invoicesHistory,
            'total_invoiced_amount' => $totalInvoiceAndDueAmount->total_invoice_amount == null ? 0 : formatNumber($totalInvoiceAndDueAmount->total_invoice_amount, 'price'),
            'total_tax_amount' => $totalInvoiceAndDueAmount->total_tax_amount == null ? 0 : formatNumber($totalInvoiceAndDueAmount->total_tax_amount, 'price'),
            'total_quantity' => $totalInvoiceAndDueAmount->total_quantity == null ? 0 : formatNumber($totalInvoiceAndDueAmount->total_quantity,'quantity'),
            //'warehouse_list' => Warehouse::where('organization_id', request()->get('_current_user')->current_organization_id)->get(),
            'item_list' => Item::where('organization_id', request()->get('_current_user')->current_organization_id)->where('inventory_type', 'inventory')->orderBy('name','asc')->get(),
            'organization' => Organization::where('id', request()->get('_current_user')->current_organization_id)->with(['baseCurrency'])->first(),
            'filter' => $filter
        ];
    }

    /**
     * Returns the sales by item report pdf
     *
     * @return mixed
     */
    public function getSalesbyitemReportPdf()
    {
        $dateRange =[];
        $startingDate = null;
        $endingDate = null;
        $this->view = 0;
        $organization = Organization::where('id', request()->get('_current_user')->current_organization_id)->first();
        $currency = Currency::where('organization_id', $organization->id)->where('id', $organization->base_currency_id)->first();
        $invoiceReport = $this->getSalesbyitemReport();
        $today = convertTimeToUserZone(
            date('Y-m-d H:i:s'),
            request()->get('_current_organization')->time_zone,
            'Y-m-d 00:00:00'
        );
        if ($this->date_range) {
            $dateRange = DateRangeFilter($this->date_range, $today, $this->start, $this->end);
        }
        if(!empty($dateRange)){
            $startingDate = $dateRange['start'];
            $endingDate = $dateRange['end'];
        }
        return \PDF::loadView(
            'pdf.salesbyitem-report-pdf',
            [
                'result' =>[
                    $invoiceReport['data'],
                    [
                        'total_quantity' => $invoiceReport['total_quantity'],
                        'total_invoiced_amount' => $invoiceReport['total_invoiced_amount'],
                        'total_tax_amount' => $invoiceReport['total_tax_amount']
                    ],
                    $organization,
                    //convertTimeToUserZone($this->startingDate, request()->get('_current_organization')->time_zone),
                    $startingDate,
                    //convertTimeToUserZone($this->endingDate, request()->get('_current_organization')->time_zone),
                    $endingDate,
                    $currency,
                    $invoiceReport['filter']
                ]
            ]
        )->stream();
    }

    public function pdfMobileSalesbyitemReport()
    {
        //$this->view = 0;
        $organization = Organization::where('id', request()->get('_current_user')->current_organization_id)->first();
        $currency = Currency::where('organization_id', $organization->id)->where('id', $organization->base_currency_id)->first();
        $invoiceReport = $this->getSalesbyitemReport();
        $pdf = \PDF::loadView(
            'pdf.salesbyitem-report-pdf',
            [
                'result' =>[
                    $invoiceReport['data'],
                    [
                        'total_quantity' => $invoiceReport['total_quantity'],
                        'total_invoiced_amount' => $invoiceReport['total_invoiced_amount'],
                        'total_tax_amount' => $invoiceReport['total_tax_amount']
                    ],
                    $organization,
                    //convertTimeToUserZone($this->startingDate, request()->get('_current_organization')->time_zone),
                    $this->startingDate,
                    //convertTimeToUserZone($this->endingDate, request()->get('_current_organization')->time_zone),
                    $this->endingDate,
                    $currency,
                    $invoiceReport['filter']
                ]
            ]
        );
        $img_name = imagickConversion($pdf,'salesbyitem-report-pdf');
        return $img_name;
    }
    /**
     * Imagic Jpg Folder Delete Function
     * @param string $folderdate
     * @return mixed
     */
    public function pdfMobileSalesbyitemReportDelete($folderdate)
    {

        $user_id = request()->_current_user->id;
        $date = $folderdate;

        $printFolderName = 'salesbyitem-report-pdf'.'_'.$user_id."_".$date;

        $dir_path = storage_path('app/public/'.$printFolderName);
        $files = File::files($dir_path);
        $filecount = 0;

        if ($files !== false) {
            $filecount = count($files);
        }
        if($filecount > 0){
            File::deleteDirectory($dir_path);
            return 'Success: Directory Delete';
        }else{
            return 'Error: No Directory Found';
        }

    }

    /**
     * Returns the sales by sales person report
     *
     * @return array
     */
    public function getSalesbysalespersonReport()
    {
        $reportData = [];
        $dateRange = [];
        $startingDate = null;
        $endingDate = null;
        $today = convertTimeToUserZone(
            date('Y-m-d H:i:s'),
            request()->get('_current_organization')->time_zone,
            'Y-m-d 00:00:00'
        );
        if ($this->date_range) {
            $dateRange = DateRangeFilter($this->date_range, $today, $this->start, $this->end);
        }
        if(!empty($dateRange)){
            $startingDate = $dateRange['start'];
            $endingDate = $dateRange['end'];
        }
        $invoicesWithDetails = Invoice::select(
            DB::raw("DISTINCT(invoices.id) as inid"),
            DB::raw("invoices.id as invoiceId,
                COUNT(DISTINCT(invoices.id)) as countTotal,                
                IFNULL(invoices.sales_person_id, 0) as sales_person_id,
                IFNULL(users.name, 'Other') as sales_person_name,
                SUM(invoice_item_details.amount) as sales_with_tax,
                SUM(invoice_item_details.tax_amount) as tax_amount")
        )
        ->leftjoin('users', 'users.id', '=', 'invoices.sales_person_id')
        ->leftjoin('invoice_item_details', 'invoices.id', '=', 'invoice_item_details.invoice_id')
        ->where('invoices.organization_id', request()->get('_current_user')->current_organization_id)
        ->whereNull('invoices.deleted_at')
        ->whereNull('invoice_item_details.deleted_at')
        ->whereBetween('invoices.invoice_date',
            [$startingDate, $endingDate]
        );
        //var_dump($this->contactId);
        //var_dump($this->contactId === 0);
        if ($this->contactId != 'all' && $this->contactId != 0) {
            //var_dump('i m here in if');
            $invoicesWithDetails = $invoicesWithDetails->where('invoices.sales_person_id', $this->contactId);
        }else if($this->contactId === 0){
            //var_dump('i m here in else');
            $invoicesWithDetails = $invoicesWithDetails->whereNull('invoices.sales_person_id');
        }
        //dd($invoicesWithDetails->toSql());
        $invoicesWithDetails = $invoicesWithDetails->groupBy('invoices.sales_person_id')
        ->orderBy('invoices.created_at', 'desc')
        ->get();
        foreach ($invoicesWithDetails as $key=>$invDetail){
            $reportData[$key]['id'] = $invDetail->id;
            $reportData[$key]['countTotal'] = $invDetail->countTotal;
            $reportData[$key]['sales_person_id'] = $invDetail->sales_person_id;
            $reportData[$key]['sales_person_name'] = $invDetail->sales_person_name;
            $reportData[$key]['sales_with_tax'] = $invDetail->sales_with_tax;
            $reportData[$key]['tax_amount'] = $invDetail->tax_amount;
            $reportData[$key]['CreditTotal'] = 0;
            $reportData[$key]['issuedCredits'] = 0.00;
        }

        $invoiceIds = Invoice::select(DB::raw("DISTINCT(invoices.id)"))
            ->whereBetween('invoices.invoice_date', [$startingDate, $endingDate])
            ->where('invoices.organization_id', request()->get('_current_user')->current_organization_id)
            ->whereNull('invoices.deleted_at');
        if ($this->contactId != 'all' && $this->contactId != 0) {
            $invoiceIds = $invoiceIds->where('invoices.sales_person_id', $this->contactId);
        }else if($this->contactId === 0){
            $invoiceIds = $invoiceIds->whereNull('invoices.sales_person_id');
        }
        $invoiceIds = $invoiceIds->get()->pluck('id')->toArray();

        $invoicesWithCreditnotes = Invoice::select(
            DB::raw("DISTINCT(invoices.id)"),
            DB::raw("              
                COUNT(DISTINCT(invoices.id)) as countTotal,                
                IFNULL(invoices.sales_person_id, 0) as sales_person_id,
                IFNULL(users.name, 'Other') as sales_person_name,
                COUNT(DISTINCT(credit_notes.id)) as CreditTotal,
                IFNULL(SUM(credit_notes.issued_credits), 0.00) as issuedCredits")
        )
        ->leftjoin('users', 'users.id', '=', 'invoices.sales_person_id')
        ->leftjoin('credit_notes', function($join)use($invoiceIds) {
            $join->on('invoices.id', '=', 'credit_notes.invoice_id')
            //$join->on('invoices.organization_id', '=', 'credit_notes.organization_id')
                ->where('credit_notes.organization_id', request()->get('_current_user')->current_organization_id)
                ->whereIn('credit_notes.invoice_id',$invoiceIds)
                ->whereNull("credit_notes.deleted_at");
        })//->groupBy('credit_notes.sales_person_id')
        ->where('invoices.organization_id', request()->get('_current_user')->current_organization_id)
        ->whereNull('invoices.deleted_at')
        /*->whereBetween('invoices.invoice_date',
            [$this->startingDate, $this->endingDate]
        )*/
        ->whereBetween('credit_notes.credit_note_date',
          [$startingDate, $endingDate]
        );
        //dd($invoicesWithCreditnotes->toSql());
        $invoicesWithCreditnotes = $invoicesWithCreditnotes->groupBy('invoices.sales_person_id')
        ->orderBy('invoices.created_at', 'desc')
        ->get();
        //dd($invoicesWithCreditnotes);
        $count = count($reportData);
        foreach ($invoicesWithCreditnotes as $key=>$invCR){
            $foundData = false;
            //echo "sales_person_id--->". $invCR->sales_person_id;
            foreach ($reportData as $key1=>$rd){
                if($rd['sales_person_id'] == $invCR->sales_person_id){
                    //echo $rd['id'] . "-------------" . $invCR->id . "\r\n";
                    $reportData[$key1]['CreditTotal'] = $invCR->CreditTotal;
                    $reportData[$key1]['issuedCredits'] = $invCR->issuedCredits;
                    $foundData = true;
                    break;
                }
            }
            if($foundData == false){
                $reportData[$count]['id'] = $invCR->id;
                $reportData[$count]['countTotal'] = $invCR->countTotal;
                $reportData[$count]['sales_person_id'] = $invCR->sales_person_id;
                $reportData[$count]['sales_person_name'] = $invCR->sales_person_name;
                $reportData[$count]['sales_with_tax'] = isset($invCR->sales_with_tax) ? $invCR->sales_with_tax : 0;
                $reportData[$count]['tax_amount'] = isset($invCR->tax_amount) ? $invCR->tax_amount : 0;
                $reportData[$count]['CreditTotal'] = $invCR->CreditTotal;
                $reportData[$count]['issuedCredits'] = $invCR->issuedCredits;
            }
        }
        //dd($reportData);

        //var_dump(implode(', ',$invoiceIds));
        //dd(count($invoiceIds));
        if(count($invoiceIds) > 0) {
            $totalInvoiceAndDueAmount = Invoice::select(
                DB::raw("COUNT(DISTINCT(invoices.id)) as finalCountTotal,
                    IFNULL(credit_notes_map.countCreditTotal, 0) as finalCreditTotal,
                    SUM(invoice_item_details.amount) as total_invoice_amount, 
                    SUM(invoice_item_details.tax_amount) as total_tax_amount, 
                    IFNULL(credit_notes_map.issued_credits, 0.00) as total_issued_credits")
            )
                //(DB::raw("LEFT JOIN credit_notes ON invoice_item_details.invoice_id = credit_notes.invoice_id AND credit_notes.deleted_at IS NULL"))
                //->leftjoin('credit_notes', 'invoice_item_details.invoice_id', '=', 'credit_notes.invoice_id')
                /*->leftjoin('credit_notes', function($join) {
                    $join->on('invoice_item_details.invoice_id', '=', 'credit_notes.invoice_id')
                      ->where(DB::raw("credit_notes.deleted_at IS NULL"));
                })*/
                ->leftjoin(DB::raw("(SELECT credit_notes.organization_id as organization_id, 
          COUNT(DISTINCT(credit_notes.id)) as countCreditTotal, 
          SUM(credit_notes.issued_credits) as issued_credits
          FROM credit_notes 
          WHERE credit_notes.organization_id = " . request()->get('_current_user')->current_organization_id . "
          AND credit_notes.invoice_id in (" . implode(',', $invoiceIds) . ")
          AND credit_notes.deleted_at IS NULL             
          AND credit_notes.credit_note_date BETWEEN '" . $startingDate . "' AND '" . $endingDate . "' 
          GROUP BY credit_notes.organization_id) as credit_notes_map"), 'credit_notes_map.organization_id', '=', 'invoices.organization_id')
                ->leftjoin('invoice_item_details', 'invoices.id', '=', 'invoice_item_details.invoice_id')
                ->where('invoice_item_details.organization_id', request()->get('_current_user')->current_organization_id)
                ->whereIn('invoice_item_details.invoice_id', $invoiceIds)
                ->whereNull('invoices.deleted_at')
                ->whereNull('invoice_item_details.deleted_at')
                //->whereNull('credit_notes.deleted_at')
                ->whereBetween('invoices.invoice_date',
                    [$startingDate, $endingDate]
                );

            //dd($totalInvoiceAndDueAmount->toSql());
            $totalInvoiceAndDueAmount = $totalInvoiceAndDueAmount->first();
            $total_invoice_amount = ($totalInvoiceAndDueAmount && $totalInvoiceAndDueAmount->total_invoice_amount == null) ? 0 : formatNumber($totalInvoiceAndDueAmount->total_invoice_amount, 'price');
            $total_tax_amount = ($totalInvoiceAndDueAmount && $totalInvoiceAndDueAmount->total_tax_amount == null) ? 0 : formatNumber($totalInvoiceAndDueAmount->total_tax_amount, 'price');
            $total_issued_credits = ($totalInvoiceAndDueAmount && $totalInvoiceAndDueAmount->total_issued_credits == null) ? 0 : formatNumber($totalInvoiceAndDueAmount->total_issued_credits, 'price');
            $finalCreditTotal = ($totalInvoiceAndDueAmount && $totalInvoiceAndDueAmount->finalCreditTotal == null) ? 0 : formatNumber($totalInvoiceAndDueAmount->finalCreditTotal,'quantityPdf');
            $finalCountTotal = ($totalInvoiceAndDueAmount && $totalInvoiceAndDueAmount->finalCountTotal == null) ? 0 : formatNumber($totalInvoiceAndDueAmount->finalCountTotal,'quantityPdf');
        } else{
            $total_invoice_amount = 0;
            $total_tax_amount = 0;
            $total_issued_credits = 0;
            $finalCreditTotal = 0;
            $finalCountTotal = 0;
        }
        $invoicesHistory = $this->view ? GetCustomPagination($reportData, $this->page, $this->view) : $reportData;
        $filter = $this->setFilterForInvoiceReport($this->warehouseId, $this->status);

        $sales_persons = [];
        $roles = Role::where('slug', 'sales_person')->where('organization_id', request()->_current_user->current_organization_id)->pluck('id')->toArray();
        if ($roles) {
            $users = OrganizationUser::whereIn('role_id', $roles)->with('users')->get();
            $userIds = $users->pluck('user_id')->toArray();

            $otherRoles =  Role::where('type', 'sales')->where('organization_id', request()->_current_user->current_organization_id)
                ->whereNotIn('slug', ['sales_person'])->pluck('id')->toArray();
            $otherUsers = OrganizationUser::whereIn('role_id', $otherRoles)->with('users')->get();
            $otherUserIds = $otherUsers->pluck('user_id')->toArray();

            $allUserIds = array_merge($userIds,$otherUserIds);
            $sales_persons = User::whereIn('id',$allUserIds)->orderBy('name','asc')->get();
        }
        if($sales_persons){
            $sales_persons->push(['id'=>0, 'name' => 'Other']);
        }else{
            $sales_persons = array(['id'=>0, 'name' => 'Other']);
        }
        return [
            'data' => $invoicesHistory,
            'total_invoiced_amount' => $total_invoice_amount,
            'total_tax_amount' => $total_tax_amount,
            'total_issued_credits' => $total_issued_credits,
            'final_credit_total' => $finalCreditTotal,
            'final_count_total' => $finalCountTotal,
            'sales_person_list' => $sales_persons,
            //'warehouse_list' => Warehouse::where('organization_id', request()->get('_current_user')->current_organization_id)->get(),
            'organization' => Organization::where('id', request()->get('_current_user')->current_organization_id)->with(['baseCurrency'])->first(),
            'filter' => $filter
        ];
    }

    /**
     * Returns the sales by sales person report pdf
     *
     * @return mixed
     */
    public function getSalesbysalespersonReportPdf()
    {
        $dateRange =[];
        $startingDate = null;
        $endingDate = null;
        $this->view = 0;
        $organization = Organization::where('id', request()->get('_current_user')->current_organization_id)->first();
        $currency = Currency::where('organization_id', $organization->id)->where('id', $organization->base_currency_id)->first();
        $invoiceReport = $this->getSalesbysalespersonReport();
        $today = convertTimeToUserZone(
            date('Y-m-d H:i:s'),
            request()->get('_current_organization')->time_zone,
            'Y-m-d 00:00:00'
        );
        if ($this->date_range) {
            $dateRange = DateRangeFilter($this->date_range, $today, $this->start, $this->end);
        }
        if(!empty($dateRange)){
            $startingDate = $dateRange['start'];
            $endingDate = $dateRange['end'];
        }


        return \PDF::loadView(
            'pdf.salesbysalesperson-report-pdf',
            [
                'result' =>[
                    $invoiceReport['data'],
                    [
                        'total_invoiced_amount' => $invoiceReport['total_invoiced_amount'],
                        'total_tax_amount' => $invoiceReport['total_tax_amount'],
                        'total_issued_credits' => $invoiceReport['total_issued_credits'],
                        'final_credit_total' => $invoiceReport['final_credit_total'],
                        'final_count_total' => $invoiceReport['final_count_total'],
                    ],
                    $organization,
                    $startingDate,
                    $endingDate,
                    $currency,
                    $invoiceReport['filter']
                ]
            ]
        )->stream();
    }

    public function pdfMobileSalesbysalespersonReport()
    {
        //$this->view = 0;
        $organization = Organization::where('id', request()->get('_current_user')->current_organization_id)->first();
        $currency = Currency::where('organization_id', $organization->id)->where('id', $organization->base_currency_id)->first();
        $invoiceReport = $this->getSalesbysalespersonReport();
        $pdf = \PDF::loadView(
            'pdf.salesbysalesperson-report-pdf',
            [
                'result' =>[
                    $invoiceReport['data'],
                    [
                        'total_invoiced_amount' => $invoiceReport['total_invoiced_amount'],
                        'total_tax_amount' => $invoiceReport['total_tax_amount'],
                        'total_issued_credits' => $invoiceReport['total_issued_credits'],
                        'final_credit_total' => $invoiceReport['final_credit_total'],
                        'final_count_total' => $invoiceReport['final_count_total'],
                    ],
                    $organization,
                    $this->startingDate,
                    $this->endingDate,
                    $currency,
                    $invoiceReport['filter']
                ]
            ]
        );
        $img_name = imagickConversion($pdf,'salesbysalesperson-report-pdf');
        return $img_name;
    }
    /**
     * Imagic Jpg Folder Delete Function
     * @param string $folderdate
     * @return mixed
     */
    public function pdfMobileSalesbysalespersonReportDelete($folderdate)
    {

        $user_id = request()->_current_user->id;
        $date = $folderdate;

        $printFolderName = 'salesbysalesperson-report-pdf'.'_'.$user_id."_".$date;

        $dir_path = storage_path('app/public/'.$printFolderName);
        $files = File::files($dir_path);
        $filecount = 0;

        if ($files !== false) {
            $filecount = count($files);
        }
        if($filecount > 0){
            File::deleteDirectory($dir_path);
            return 'Success: Directory Delete';
        }else{
            return 'Error: No Directory Found';
        }

    }

    /**
     * Returns the Order fulfillment by item report
     *
     * @return array
     */
    public function getOrderfulfillmentbyitemReport()
    {
        $saleordersHistory = SalesOrderItemDetail::select(
            DB::raw("
                items.name as item_name,
                items.sku as item_sku,
                items.unit as item_unit,
                SUM(sales_order_item_details.quantity) as sales_quantity,
                SUM(sales_order_item_details.invoiced) as sales_invoiced,
                SUM(sales_order_item_details.packed) as sales_packed,
                SUM(sales_order_item_details.shipped) as sales_shipped,
                SUM(sales_order_item_details.delivered) as sales_delivered,
                SUM(sales_order_item_details.dropshipped) as sales_dropshipped
            ")
        )
        ->join('items', 'items.id', '=', 'sales_order_item_details.item_id')
        ->where('sales_order_item_details.organization_id', request()->get('_current_user')->current_organization_id)
        ->where('items.organization_id', request()->get('_current_user')->current_organization_id)
        ->whereNull('items.deleted_at')
        ->whereNull('sales_order_item_details.deleted_at')
        ->whereBetween('sales_order_item_details.updated_at',
            [$this->startingDate, $this->endingDate]
        )->groupBy('sales_order_item_details.item_id');

        //dd($saleordersHistory);

        $totalSaleOrderAndDueAmount = SalesOrderItemDetail::select(
            DB::raw('SUM(sales_order_item_details.quantity) as total_quantity,
                SUM(sales_order_item_details.invoiced) as total_invoiced,
                SUM(sales_order_item_details.packed) as total_packed,
                SUM(sales_order_item_details.shipped) as total_shipped,
                SUM(sales_order_item_details.delivered) as total_delivered,
                SUM(sales_order_item_details.dropshipped) as total_dropshipped' )
        )
        ->where('sales_order_item_details.organization_id', request()->get('_current_user')->current_organization_id)
        //->where('invoices.deleted_at', NULL)
        ->whereNull('sales_order_item_details.deleted_at')
        ->whereBetween('sales_order_item_details.updated_at',
            [$this->startingDate, $this->endingDate]
        );

        /*if ($this->warehouseId !== 'all') {
            $warehouseFilteredSaleOrderIds = SalesOrderItemDetail::where('warehouse_id', $this->warehouseId)->pluck('sales_order_id');
            $saleordersHistory = $saleordersHistory->whereIn('sales_order_item_details.sales_order_id', $warehouseFilteredSaleOrderIds);
            $totalSaleOrderAndDueAmount = $saleordersHistory->whereIn('sales_order_item_details.sales_order_id', $warehouseFilteredSaleOrderIds);
        }*/
        if ($this->items != 'all' && count($this->items)) {
            $saleordersHistory = $saleordersHistory->whereIn('sales_order_item_details.item_id', $this->items);
            $totalSaleOrderAndDueAmount = $saleordersHistory->whereIn('sales_order_item_details.item_id', $this->items);
        }
        $saleordersHistory = $saleordersHistory->orderBy(
            $this->sortBy == 'created_at' ? 'sales_order_item_details.created_at' : $this->sortBy,
            $this->orderBy
        );
        $totalSaleOrderAndDueAmount = $totalSaleOrderAndDueAmount->first();
        $saleordersHistory = $this->view ? $saleordersHistory->paginate($this->view) : $saleordersHistory->get();
        $filter = $this->setFilterForItems($this->items);
        return [
            'data' => $saleordersHistory,
            'total_quantity' => $totalSaleOrderAndDueAmount->total_quantity == null ? 0 : $totalSaleOrderAndDueAmount->total_quantity,
            'total_invoiced' => $totalSaleOrderAndDueAmount->total_invoiced == null ? 0 : round($totalSaleOrderAndDueAmount->total_invoiced, 2),
            'total_packed' => $totalSaleOrderAndDueAmount->total_packed == null ? 0 : round($totalSaleOrderAndDueAmount->total_packed, 2),
            'total_shipped' => $totalSaleOrderAndDueAmount->total_shipped == null ? 0 : round($totalSaleOrderAndDueAmount->total_shipped, 2),
            'total_delivered' => $totalSaleOrderAndDueAmount->total_delivered == null ? 0 : round($totalSaleOrderAndDueAmount->total_delivered, 2),
            'total_dropshipped' => $totalSaleOrderAndDueAmount->total_dropshipped == null ? 0 : round($totalSaleOrderAndDueAmount->total_dropshipped, 2),
            //'warehouse_list' => Warehouse::where('organization_id', request()->get('_current_user')->current_organization_id)->get(),
            'item_list' => Item::where('organization_id', request()->get('_current_user')->current_organization_id)->where('inventory_type', 'inventory')->orderBy('name','asc')->get(),
            'organization' => Organization::where('id', request()->get('_current_user')->current_organization_id)->with(['baseCurrency'])->first(),
            'filter' => $filter
        ];
    }

    /**
     * Returns the Order fulfillment by item report pdf
     *
     * @return mixed
     */
    public function getOrderfulfillmentbyitemReportPdf()
    {
        $this->view = 0;
        $organization = Organization::where('id', request()->get('_current_user')->current_organization_id)->first();
        $currency = Currency::where('organization_id', $organization->id)->where('id', $organization->base_currency_id)->first();
        $invoiceReport = $this->getOrderfulfillmentbyitemReport();
        return \PDF::loadView(
            'pdf.orderfulfillmentbyitem-report-pdf',
            [
                'result' =>[
                    $invoiceReport['data'],
                    [
                        'total_quantity' => $invoiceReport['total_quantity'],
                        'total_invoiced' => $invoiceReport['total_invoiced'],
                        'total_packed' => $invoiceReport['total_packed'],
                        'total_shipped' => $invoiceReport['total_shipped'],
                        'total_delivered' => $invoiceReport['total_delivered'],
                        'total_dropshipped' => $invoiceReport['total_dropshipped'],
                    ],
                    $organization,
                    //convertTimeToUserZone($this->startingDate, request()->get('_current_organization')->time_zone),
                    $this->startingDate,
                    //convertTimeToUserZone($this->endingDate, request()->get('_current_organization')->time_zone),
                    $this->endingDate,
                    $currency,
                    $invoiceReport['filter']
                ]
            ]
        )->stream();
    }

    public function pdfMobileorderfulfillmentbyitemReport()
    {
        $this->view = 0;
        $organization = Organization::where('id', request()->get('_current_user')->current_organization_id)->first();
        $currency = Currency::where('organization_id', $organization->id)->where('id', $organization->base_currency_id)->first();
        $invoiceReport = $this->getOrderfulfillmentbyitemReport();
        $pdf = \PDF::loadView(
            'pdf.orderfulfillmentbyitem-report-pdf',
            [
                'result' =>[
                    $invoiceReport['data'],
                    [
                        'total_quantity' => $invoiceReport['total_quantity'],
                        'total_invoiced' => $invoiceReport['total_invoiced'],
                        'total_packed' => $invoiceReport['total_packed'],
                        'total_shipped' => $invoiceReport['total_shipped'],
                        'total_delivered' => $invoiceReport['total_delivered'],
                        'total_dropshipped' => $invoiceReport['total_dropshipped'],
                    ],
                    $organization,
                    //convertTimeToUserZone($this->startingDate, request()->get('_current_organization')->time_zone),
                    $this->startingDate,
                    //convertTimeToUserZone($this->endingDate, request()->get('_current_organization')->time_zone),
                    $this->endingDate,
                    $currency,
                    $invoiceReport['filter']
                ]
            ]
        );
        $img_name = imagickConversion($pdf,'orderfulfillmentbyitem-report-pdf');
        return $img_name;
    }

    /**
     * Returns the sales order payment report
     *
     * @return array
     */
    public function getPaymentReport($start, $end)
    {
        $dateRange= [];

        $today = convertTimeToUserZone(
            date('Y-m-d H:i:s'),
            request()->get('_current_organization')->time_zone,
            'Y-m-d 00:00:00'
        );
        if ($this->date_range) {
            $dateRange = DateRangeFilter($this->date_range, $today, $start, $end);
        }
        $invoicePaymentRecords = InvoicePaymentRecord::select(
            'invoice_payment_records.id as payment',
            'invoice_payment_records.payment_date as date',
            'invoice_payment_records.reference',
            'contacts.display_name as customer_name',
            'invoice_payment_records.payment_mode as payment_method',
            'invoice_payment_records.note',
            'invoices.invoice_no as invoice',
            'invoice_payment_records.payment_made as amount'
        )->distinct()
            ->join('invoices', 'invoices.id', '=', 'invoice_payment_records.invoice_id')
            ->join('contacts', 'contacts.id', '=', 'invoices.customer_id')
            ->where('invoice_payment_records.organization_id', request()->get('_current_user')->current_organization_id);
        if ($dateRange['start'] === $dateRange['end']) {
            $invoicePaymentRecords->whereDate('invoice_payment_records.payment_date', $dateRange['start']);
        } else {
            $invoicePaymentRecords->whereBetween('invoice_payment_records.payment_date',[$dateRange['start'], $dateRange['end']]);
        }

        if ($this->warehouseId !== 'all') {
            $invoicePaymentRecords = $invoicePaymentRecords
                ->join('invoice_item_details', 'invoice_item_details.invoice_id', 'invoices.id')
                ->where('invoice_item_details.warehouse_id', $this->warehouseId);
        }
        $invoicePaymentRecords = $invoicePaymentRecords->orderBy(
            $this->sortBy == 'created_at' ? 'invoice_payment_records.created_at' : $this->sortBy,
            $this->orderBy
        );
        $totalPaidAmount = 0;
        $allPayments = (clone $invoicePaymentRecords)->get();
        foreach ($allPayments as $payment){
            $totalPaidAmount+=$payment->amount;
        }

        $invoicePaymentRecords = $this->view ? $invoicePaymentRecords->paginate($this->view) : $invoicePaymentRecords->get();
        $filter = $this->setFilterForPaymentReport($this->warehouseId);

        return [
            'data' => $invoicePaymentRecords,
            'total_paid_amount' => $totalPaidAmount,
            'warehouse_list' => Warehouse::where('organization_id', request()->get('_current_user')->current_organization_id)->get(),
            'organization' => Organization::where('id', request()->get('_current_user')->current_organization_id)->with(['baseCurrency'])->first(),
            'filter' => $filter
        ];
    }

    /**
     * Returns the sales order payment and advance payments report
     *
     * @param string $start
     * @param string $end
     * @return array
     */
    public function getNewPaymentReport(){
        $contact = ($this->contactId != 'all') ? $this->contactId : null;
        $invoicePaymentRecords = $this->paymentReceiveReportQuery->get(
            request()->_current_user->current_organization_id,
            'all', $this->sortBy, $this->orderBy, $this->page, $this->view, $this->date_range, $this->start,  $this->end, $contact);
        $filter = $this->setFilterForPaymentReport($this->warehouseId);
        return [
            'data' => $invoicePaymentRecords['data'],
            'total_paid_amount' => formatNumber($invoicePaymentRecords['totalPaidAmount'],'price'),
            'total_unused_amount' => formatNumber($invoicePaymentRecords['totalUnusedAmount'],'price'),
            'warehouse_list' => Warehouse::where('organization_id', request()->get('_current_user')->current_organization_id)->get(),
            'organization' => Organization::where('id', request()->get('_current_user')->current_organization_id)->with(['baseCurrency'])->first(),
            'filter' => $this->setFilterForPaymentReport($this->warehouseId)
        ];
    }

    /**
     * Returns the payment report pdf
     *
     * @return mixed
     */
    public function getPaymentReportPdf()
    {
        $dateRange =[];
        $startingDate = null;
        $endingDate = null;
        $this->view = 0;
        $organization = Organization::where('id', request()->get('_current_user')->current_organization_id)->first();
        $currency = Currency::where('organization_id', $organization->id)->where('id', $organization->base_currency_id)->first();
        $paymentReport = $this->getNewPaymentReport();
        $today = convertTimeToUserZone(
            date('Y-m-d H:i:s'),
            request()->get('_current_organization')->time_zone,
            'Y-m-d 00:00:00'
        );
        if ($this->date_range) {
            $dateRange = DateRangeFilter($this->date_range, $today, $this->start, $this->end);
        }
        if(!empty($dateRange)){
            $startingDate = $dateRange['start'];
            $endingDate = $dateRange['end'];
        }
        return \PDF::loadView(
            'pdf.invoice-payment-report-pdf',
            [
                'result' =>
                    [
                        $paymentReport['data'],
                        $paymentReport['total_paid_amount'],
                        $paymentReport['total_unused_amount'],
                        $organization,
                        //convertTimeToUserZone($this->startingDate, request()->get('_current_organization')->time_zone),
                        $startingDate,
                        //convertTimeToUserZone($this->endingDate, request()->get('_current_organization')->time_zone),
                        $endingDate,
                        $currency,
                        $paymentReport['filter']
                    ]
            ]
        )->stream();
    }
    public function pdfMobilePaymentReport()
    {
        $this->view = 0;
        $organization = Organization::where('id', request()->get('_current_user')->current_organization_id)->first();
        $currency = Currency::where('organization_id', $organization->id)->where('id', $organization->base_currency_id)->first();
        $paymentReport = $this->getNewPaymentReport($this->startingDate, $this->endingDate);
        $pdf = \PDF::loadView(
            'pdf.invoice-payment-report-pdf',
            [
                'result' =>
                    [
                        $paymentReport['data'],
                        $paymentReport['total_paid_amount'],
                        $paymentReport['total_unused_amount'],
                        $organization,
                        //convertTimeToUserZone($this->startingDate, request()->get('_current_organization')->time_zone),
                        $this->startingDate,
                        //convertTimeToUserZone($this->endingDate, request()->get('_current_organization')->time_zone),
                        $this->endingDate,
                        $currency,
                        $paymentReport['filter']
                    ]
            ]
        );
        $img_name = imagickConversion($pdf,'invoice-payment-report-pdf');
        return $img_name;
    }
    /**
     * Imagic Jpg Folder Delete Function
     * @param string $folderdate
     * @return mixed
     */
    public function pdfMobilePaymentReportDelete($folderdate)
    {

        $user_id = request()->_current_user->id;
        $date = $folderdate;

        $printFolderName = 'invoice-payment-report-pdf'.'_'.$user_id."_".$date;

        $dir_path = storage_path('app/public/'.$printFolderName);
        $files = File::files($dir_path);
        $filecount = 0;

        if ($files !== false) {
            $filecount = count($files);
        }
        if($filecount > 0){
            File::deleteDirectory($dir_path);
            return 'Success: Directory Delete';
        }else{
            return 'Error: No Directory Found';
        }

    }
    /**
     * Returns the sales order package report
     *
     * @return array
     */
    public function getPackageReport()
    {
        if($this->warehouseId !== 'all'){
          $packageHistory = Package::select(
            'packages.package_date as date',
            'packages.package_no',
            'sales_orders.sales_order_no',
            'packages.status',
            'sales_order_item_details.warehouse_id',
            DB::raw('package_item_details.quantity as quantity')
          )
            ->join('sales_orders', 'sales_orders.id', '=', 'packages.sales_order_id')
            ->join('package_item_details', 'package_item_details.package_id', '=', 'packages.id')
            //->join('sales_order_item_details', 'sales_order_item_details.sales_order_id', '=', 'packages.sales_order_id')
            ->join('sales_order_item_details', 'sales_order_item_details.id', '=', 'package_item_details.sales_order_item_detail_id')
            ->where('packages.organization_id', request()->get('_current_user')->current_organization_id)
            ->where('sales_order_item_details.warehouse_id', $this->warehouseId)
            ->whereBetween('packages.package_date',
              [$this->startingDate, $this->endingDate]
            )
            ->groupBy('packages.id', 'sales_order_item_details.warehouse_id');

          $totalQuantity = PackageItemDetail::select(
            'packages.package_date as date',
            'packages.package_no',
            'sales_orders.sales_order_no',
            'packages.status',
            'sales_order_item_details.warehouse_id',
            'package_item_details.package_id',
            DB::raw('package_item_details.quantity as quantity')
          )
            ->join('packages', 'packages.id', '=', 'package_item_details.package_id')
            ->join('sales_orders', 'sales_orders.id', '=', 'packages.sales_order_id')
            //->join('sales_order_item_details', 'sales_order_item_details.sales_order_id', '=', 'packages.sales_order_id')
            ->join('sales_order_item_details', 'sales_order_item_details.id', '=', 'package_item_details.sales_order_item_detail_id')
            ->where('sales_order_item_details.warehouse_id', $this->warehouseId)
            ->where('package_item_details.organization_id', request()->get('_current_user')->current_organization_id)
            ->whereBetween('packages.package_date',
              [$this->startingDate, $this->endingDate]
            )->groupBy('packages.id', 'sales_order_item_details.warehouse_id');
        }else{
          $packageHistory = Package::select(
            'packages.package_date as date',
            'packages.package_no',
            'sales_orders.sales_order_no',
            'packages.status',
            DB::raw('sum(package_item_details.quantity) as quantity')
          )
            ->join('sales_orders', 'sales_orders.id', '=', 'packages.sales_order_id')
            ->join('package_item_details', 'package_item_details.package_id', '=', 'packages.id')
            ->where('packages.organization_id', request()->get('_current_user')->current_organization_id)
            ->whereBetween('packages.package_date',
              [$this->startingDate, $this->endingDate]
            )
            ->groupBy('packages.id');

          $totalQuantity = Package::select(
              'packages.package_date as date',
              'packages.package_no',
              'sales_orders.sales_order_no',
              'packages.status',
              DB::raw('sum(package_item_details.quantity) as quantity')
            )
            ->join('sales_orders', 'sales_orders.id', '=', 'packages.sales_order_id')
            ->join('package_item_details', 'package_item_details.package_id', '=', 'packages.id')
            ->where('packages.organization_id', request()->get('_current_user')->current_organization_id)
            ->whereBetween('packages.package_date',
              [$this->startingDate, $this->endingDate]
            );

          /*$totalQuantity = PackageItemDetail::where('package_item_details.organization_id', request()->get('_current_user')->current_organization_id)
            ->join('packages', 'packages.id', '=', 'package_item_details.package_id')
            //->join('sales_orders', 'sales_orders.id', '=', 'packages.sales_order_id')
            ->whereBetween('packages.package_date',
              [$this->startingDate, $this->endingDate]
            );*/
        }

        if ($this->status !== 'all') {
            $packageHistory = $packageHistory
                ->where('packages.status', $this->status);
            $totalQuantity = $totalQuantity
                ->where('packages.status', $this->status);
        }

        $packageHistory = $packageHistory->orderBy(
            $this->sortBy == 'created_at' ? 'packages.created_at' : $this->sortBy,
            $this->orderBy
        );
        $totalPacked = 0;
        if($this->warehouseId !== 'all'){
            $totalQuantity = $totalQuantity->get();
            $countQuantity = 0;
            foreach ($totalQuantity as $item) {
                if($item->warehouse_id === $this->warehouseId){
                  //var_dump($item);
                  //echo $item->quantity."--->".$item->package_id."--->".$item->package_no."\r\n";
                  //var_dump($item->packed);
                  //echo "\r\n";
                  //$countQuantity = $countQuantity + (int) $item->total_quantity;
                  $countQuantity = $countQuantity + (int) $item->quantity;
                }
            }
            //dd($countQuantity);
            $totalPacked =  $countQuantity;
        }else{
            $totalPacked = $totalQuantity->sum('package_item_details.quantity');
        }
        
        $packageHistory = $this->view ? $packageHistory->paginate($this->view) : $packageHistory->get();
        //dd($packageHistory);
        $filter = $this->setFilterForPackageReport($this->warehouseId, $this->status);
        /*foreach($packageHistory as $record){
          $record->date = isset(request()->get('_current_organization')->time_zone) ?
            convertTimeToUserZone($record->date, request()->get('_current_organization')->time_zone) : $record->date;
        }*/
        return [
            'data' => $packageHistory,
            'total_packed_quantity' => $totalPacked,
            'warehouse_list' => Warehouse::where('organization_id', request()->get('_current_user')->current_organization_id)->get(),
            'organization' => Organization::where('id', request()->get('_current_user')->current_organization_id)->with(['baseCurrency'])->first(),
            'filter' => $filter
        ];
    }

    /**
     * Returns the package report pdf
     *
     * @return mixed
     */
    public function getPackageReportPdf()
    {
        $this->view = 0;
        $organization = Organization::where('id', request()->get('_current_user')->current_organization_id)->first();
        $packageReport = $this->getPackageReport();
        return \PDF::loadView(
            'pdf.package-report-pdf',
            [
                'result' => [
                    $packageReport['data'],
                    $packageReport['total_packed_quantity'],
                    $organization,
                    //convertTimeToUserZone($this->startingDate, request()->get('_current_organization')->time_zone),
                    $this->startingDate,
                    //convertTimeToUserZone($this->endingDate, request()->get('_current_organization')->time_zone),
                    $this->endingDate,
                    $packageReport['filter']
                ]
            ]
        )->stream();
    }
    public function pdfMobilePackageReport()
    {
        $this->view = 0;
        $organization = Organization::where('id', request()->get('_current_user')->current_organization_id)->first();
        $packageReport = $this->getPackageReport();
        $pdf = \PDF::loadView(
            'pdf.package-report-pdf',
            [
                'result' => [
                    $packageReport['data'],
                    $packageReport['total_packed_quantity'],
                    $organization,
                    //convertTimeToUserZone($this->startingDate, request()->get('_current_organization')->time_zone),
                    $this->startingDate,
                    //convertTimeToUserZone($this->endingDate, request()->get('_current_organization')->time_zone),
                    $this->endingDate,
                    $packageReport['filter']
                ]
            ]
        );
        $img_name = imagickConversion($pdf,'package-report-pdf');
        return $img_name;
    }
    /**
     * Imagic Jpg Folder Delete Function
     * @param string $folderdate
     * @return mixed
     */
    public function pdfMobilePackageReportDelete($folderdate)
    {

        $user_id = request()->_current_user->id;
        $date = $folderdate;

        $printFolderName = 'package-report-pdf'.'_'.$user_id."_".$date;

        $dir_path = storage_path('app/public/'.$printFolderName);
        $files = File::files($dir_path);
        $filecount = 0;

        if ($files !== false) {
            $filecount = count($files);
        }
        if($filecount > 0){
            File::deleteDirectory($dir_path);
            return 'Success: Directory Delete';
        }else{
            return 'Error: No Directory Found';
        }

    }
    /**
     * Returns the sales order package report
     *
     * @return array
     */
    public function getSaleReturnReport()
    {
        $saleReturnHistory = SaleReturn::select(
            'sales_returns.sales_return_date as date',
            'sales_returns.sales_return_no',
            'sales_orders.sales_order_no',
            'sales_returns.sales_return_status',
            'sales_return_details.id as srid',
            DB::raw('sum(sales_return_details.quantity) as quantity')
        )
            ->join('sales_orders', 'sales_orders.id', '=', 'sales_returns.sale_order_id')
            ->join('sales_return_details', 'sales_return_details.sales_return_id', '=', 'sales_returns.id')
            ->where('sales_returns.organization_id', request()->get('_current_user')->current_organization_id)
            ->where('sales_return_details.deleted_at', "=", NULL)
            ->whereBetween('sales_returns.sales_return_date',
                [$this->startingDate, $this->endingDate]
            )
            ->groupBy('sales_returns.id');

        $totalQuantity = SalesReturnDetails::where('sales_return_details.organization_id', request()->get('_current_user')->current_organization_id)
            ->join('sales_returns', 'sales_returns.id', '=', 'sales_return_details.sales_return_id')
            ->join('sales_orders', 'sales_orders.id', '=', 'sales_returns.sale_order_id')
            ->where('sales_return_details.deleted_at', "=", NULL)
            ->whereBetween('sales_returns.sales_return_date',
                [$this->startingDate, $this->endingDate]
            );

        if ($this->warehouseId !== 'all') {
            $saleReturnHistory = $saleReturnHistory
                ->where('sales_return_details.warehouse_id', $this->warehouseId);
            $totalQuantity = $totalQuantity
                ->where('sales_return_details.warehouse_id', $this->warehouseId);
        }

        if ($this->status !== 'all') {
            $saleReturnHistory = $saleReturnHistory
                ->where('sales_returns.sales_return_status', $this->status);
            $totalQuantity = $totalQuantity
                ->where('sales_returns.sales_return_status', $this->status);
        }

        if($this->sortBy == 'created_at'){
            $this->sortBy = 'sales_returns.created_at';
        } elseif($this->sortBy == 'status'){
            $this->sortBy = 'sales_returns.sales_return_status';
        }
        $saleReturnHistory = $saleReturnHistory->orderBy($this->sortBy, $this->orderBy);

        $totalQuantity = $totalQuantity->sum('sales_return_details.quantity');

        $saleReturnHistory = $this->view ? $saleReturnHistory->paginate($this->view) : $saleReturnHistory->get();

        $filter = $this->setFilterForSaleReturnReport($this->warehouseId, $this->status);
        /*foreach($saleReturnHistory as $repHis){
          var_dump($repHis->srid."---->".$repHis->sales_return_no."---->".$repHis->quantity);
        }
        dd("end");*/
        return [
            'data' => $saleReturnHistory,
            'total_return_quantity' => $totalQuantity,
            'warehouse_list' => Warehouse::where('organization_id', request()->get('_current_user')->current_organization_id)->get(),
            'organization' => Organization::where('id', request()->get('_current_user')->current_organization_id)->with(['baseCurrency'])->first(),
            'filter'=>$filter
        ];
    }


    /**
     * Returns the sale return report pdf
     *
     * @return mixed
     */
    public function getSaleReturnReportPdf()
    {
        $this->view = 0;
        $organization = Organization::where('id', request()->get('_current_user')->current_organization_id)->first();
        $saleReturnReport = $this->getSaleReturnReport();
        return \PDF::loadView(
            'pdf.sales-return-report-pdf',
            [
                'result' => [
                    $saleReturnReport['data'],
                    $saleReturnReport['total_return_quantity'],
                    $organization,
                    //convertTimeToUserZone($this->startingDate, request()->get('_current_organization')->time_zone),
                    $this->startingDate,
                    //convertTimeToUserZone($this->endingDate, request()->get('_current_organization')->time_zone),
                    $this->endingDate,
                    $saleReturnReport['filter']
                ]
            ]
        )->stream();
    }
    public function pdfMobileSaleReturnReport()
    {
        $this->view = 0;
        $organization = Organization::where('id', request()->get('_current_user')->current_organization_id)->first();
        $saleReturnReport = $this->getSaleReturnReport();
        $pdf = \PDF::loadView(
            'pdf.sales-return-report-pdf',
            [
                'result' => [
                    $saleReturnReport['data'],
                    $saleReturnReport['total_return_quantity'],
                    $organization,
                    //convertTimeToUserZone($this->startingDate, request()->get('_current_organization')->time_zone),
                    $this->startingDate,
                    //convertTimeToUserZone($this->endingDate, request()->get('_current_organization')->time_zone),
                    $this->endingDate,
                    $saleReturnReport['filter']
                ]
            ]
        );
        $img_name = imagickConversion($pdf,'sales-return-report-pdf');
        return $img_name;
    }
    /**
     * Imagic Jpg Folder Delete Function
     * @param string $folderdate
     * @return mixed
     */
    public function pdfMobileSaleReturnReportDelete($folderdate)
    {

        $user_id = request()->_current_user->id;
        $date = $folderdate;

        $printFolderName = 'sales-return-report-pdf'.'_'.$user_id."_".$date;

        $dir_path = storage_path('app/public/'.$printFolderName);
        $files = File::files($dir_path);
        $filecount = 0;

        if ($files !== false) {
            $filecount = count($files);
        }
        if($filecount > 0){
            File::deleteDirectory($dir_path);
            return 'Success: Directory Delete';
        }else{
            return 'Error: No Directory Found';
        }

    }

    /**
     * Returns the refund payments report
     *
     * @return array
     */
    public function getRefundReport(){
        $dateRange = [];
        $today = convertTimeToUserZone(
            date('Y-m-d H:i:s'),
            request()->get('_current_organization')->time_zone,
            'Y-m-d 00:00:00'
        );
        if ($this->date_range) {
            $dateRange = DateRangeFilter($this->date_range, $today, $this->start, $this->end);
        }
        $orgId = request()->get('_current_user')->current_organization_id;
        $refunds = PaymentRefund::where(['organization_id'=>$orgId])
            ->whereHas('advance_payment', function ($query) {
            return $query->whereNull('deleted_at');
        })->with([
            'advance_payment' => function ($query) {
            $query->select('id','payment_no','payment_date','payment')
                ->setEagerLoads([]);
            },
            'customer'=> function ($customer) {
                $customer->select('id','display_name','first_name', 'last_name', 'company_name')
                    ->setEagerLoads([]);
            },
            'currency'=> function ($currency) {
                $currency->select('id','name', 'currency_code', 'symbol')
                ->setEagerLoads([]);
            }]);
        $creditRefunds = CreditRefund::where(['organization_id'=>$orgId])
            ->whereHas('credit_note', function ($query) {
                return $query->whereNull('deleted_at');
            })->with([
                'credit_note' => function ($query) {
                    $query->select('id','credit_note_no','credit_note_date')
                        ->setEagerLoads([]);
                },
                'customer'=> function ($customer) {
                    $customer->select('id','display_name','first_name', 'last_name', 'company_name')
                        ->setEagerLoads([]);
                },
                'currency'=> function ($currency) {
                    $currency->select('id','name', 'currency_code', 'symbol')
                        ->setEagerLoads([]);
                }]);
        if ($dateRange['start'] === $dateRange['end']) {
            $refunds->whereDate('refund_date', $dateRange['start']);
            $creditRefunds->whereDate('refund_date', $dateRange['start']);
        } else {
            $refunds->whereBetween('refund_date',[$dateRange['start'], $dateRange['end']]);
            $creditRefunds->whereBetween('refund_date',[$dateRange['start'], $dateRange['end']]);
        }
        if($this->contactId !== 'all'){
            $refunds->where('customer_id', $this->contactId);
            $creditRefunds->where('customer_id', $this->contactId);
        }
        $totalPayment = (clone $refunds)->sum('amount') + (clone $creditRefunds)->sum('refund_credits');
        $refunds = $refunds->get();
        foreach ($refunds as $key=>$i){
            $refunds[$key]['date'] = $i->refund_date;
            $refunds[$key]['display_name'] = $i->customer->display_name;
            $refunds[$key]['transaction_no'] = "Payment # ".$i->advance_payment->payment_no;
            $refunds[$key]['payment_type'] = $i->mode;
            $refunds[$key]['amount'] = $i->amount;
        }
        $itemData = $refunds->toArray();
        $creditRefunds = $creditRefunds->get();
        if(count($creditRefunds) > 0) {
            foreach ($creditRefunds as $key => $i) {
                $creditRefunds[$key]['date'] = $i->refund_date;
                $creditRefunds[$key]['display_name'] = $i->customer->display_name;
                $creditRefunds[$key]['transaction_no'] = $i->credit_note->credit_note_no;
                $creditRefunds[$key]['payment_type'] = $i->refund_mode;
                $creditRefunds[$key]['amount'] = $i->refund_credits;
            }
            $itemData = array_merge($itemData, $creditRefunds->toArray());
        }
        $keys = array_column($itemData, 'date');
        ($this->orderBy == 'desc') ?
            array_multisort($keys, SORT_DESC, $itemData) :
            array_multisort($keys, SORT_ASC, $itemData);
        return [
            'data' => $itemData,
            'total_paid_amount' => formatNumber($totalPayment,'price'),
            'organization' => Organization::where('id', request()->get('_current_user')->current_organization_id)->with(['baseCurrency'])->first(),
        ];
    }

    /**
     * Returns the refund report pdf
     *
     * @return mixed
     */
    public function getRefundReportPdf()
    {
        $dateRange= [];
        $startingDate = null;
        $endingDate = null;
        $today = convertTimeToUserZone(
            date('Y-m-d H:i:s'),
            request()->get('_current_organization')->time_zone,
            'Y-m-d 00:00:00'
        );
        if ($this->date_range) {
            $dateRange = DateRangeFilter($this->date_range, $today, $this->start, $this->end);
        }
        if(!empty($dateRange)){
            $startingDate = $dateRange['start'];
            $endingDate = $dateRange['end'];
        }
        //$this->view = 0;
        //$organization = Organization::where('id', request()->get('_current_user')->current_organization_id)->first();
        $refundReport = $this->getRefundReport();
        return \PDF::loadView(
            'pdf.refund-report-pdf',
            [
                'result' => [
                    $refundReport['data'],
                    $refundReport['total_paid_amount'],
                    $refundReport['organization'],
                    $startingDate,
                    $endingDate,
                    //$saleReturnReport['filter']
                ]
            ]
        )->stream();
    }
    public function pdfMobileRefundReport()
    {
        //$this->view = 0;
        //$organization = Organization::where('id', request()->get('_current_user')->current_organization_id)->first();
        $refundReport = $this->getRefundReport();
        $pdf = \PDF::loadView(
            'pdf.refund-report-pdf',
            [
                'result' => [
                    $refundReport['data'],
                    $refundReport['total_paid_amount'],
                    $refundReport['organization'],
                    $this->startingDate,
                    $this->endingDate,
                    //$saleReturnReport['filter']
                ]
            ]
        );
        $img_name = imagickConversion($pdf,'refund-report-pdf');
        return $img_name;
    }
    /**
     * Imagic Jpg Folder Delete Function
     * @param string $folderdate
     * @return mixed
     */
    public function pdfMobileRefundReportDelete($folderdate)
    {

        $user_id = request()->_current_user->id;
        $date = $folderdate;

        $printFolderName = 'refund-report-pdf'.'_'.$user_id."_".$date;

        $dir_path = storage_path('app/public/'.$printFolderName);
        $files = File::files($dir_path);
        $filecount = 0;

        if ($files !== false) {
            $filecount = count($files);
        }
        if($filecount > 0){
            File::deleteDirectory($dir_path);
            return 'Success: Directory Delete';
        }else{
            return 'Error: No Directory Found';
        }

    }
    /**
     * Returns the filter
     *
     * @return mixed
     */
    public function setFilterForSaleOrder($warehouseId, $status)
    {
        if($warehouseId != 'all'){
            $warehouse = Warehouse::findOrFail($warehouseId);
        }else{
            $warehouse = 'All warehouse';
        }

        return [
            'warehouse'=>$warehouse,
            'status'=>$status
        ];
    }

    /**
     * Returns the filter
     *
     * @return mixed
     */
    public function setFilterForInvoiceReport($warehouseId, $status)
    {
        if($warehouseId != 'all'){
            $warehouse = Warehouse::findOrFail($warehouseId);
        }else{
            $warehouse = 'All warehouse';
        }

        return [
            'warehouse'=>$warehouse,
            'status'=>$status
        ];
    }

    /**
     * Returns the filter
     *
     * @return mixed
     */
    public function setFilterForSalesByCustomerReport($contactId)
    {
        //dd($contactId);
        return [
            'contact'=>($contactId && $contactId != 'all') ? Contact::findOrFail($contactId) : 'All contact',
        ];
    }

    /**
     * Returns the filter
     *
     * @return mixed
     */
    public function setFilterForPaymentReport($warehouseId)
    {
        if($warehouseId != 'all'){
            $warehouse = Warehouse::findOrFail($warehouseId);
        }else{
            $warehouse = 'All warehouse';
        }

        return [
            'warehouse'=>$warehouse
        ];
    }

    /**
     * Returns the filter
     *
     * @return mixed
     */
    public function setFilterForPackageReport($warehouseId, $status)
    {
        if($warehouseId != 'all'){
            $warehouse = Warehouse::findOrFail($warehouseId);
        }else{
            $warehouse = 'All warehouse';
        }

        return [
            'warehouse'=>$warehouse,
            'status'=>$status
        ];
    }

    /**
     * Returns the filter
     *
     * @return mixed
     */
    public function setFilterForSaleReturnReport($warehouseId, $status)
    {
        if($warehouseId != 'all'){
            $warehouse = Warehouse::findOrFail($warehouseId);
        }else{
            $warehouse = 'All warehouse';
        }

        return [
            'warehouse'=>$warehouse,
            'status'=>$status
        ];
    }

    /**
     * Returns the filter
     *
     * @return mixed
     */
    public function setFilterForItems($items)
    {
        return [
            'items'=>$items
        ];
    }

    /**
     * Returns the estimates report
     *
     * @return array
     */
    public function getReceivableSummaryReport()
    {
        $dateRange = [];
        $today = convertTimeToUserZone(
            date('Y-m-d H:i:s'),
            request()->get('_current_organization')->time_zone,
            'Y-m-d 00:00:00'
        );
        if ($this->date_range) {
            $dateRange = DateRangeFilter($this->date_range, $today, $this->start, $this->end);
        }
        $invoices = Invoice::where('invoices.organization_id', request()->get('_current_user')->current_organization_id)
            ->whereNull('invoices.deleted_at')
            ->whereNotIn('status',['draft', 'void', 'paid']);

        $creditNotes = CreditNotes::with('contact')
            ->where('credit_notes.organization_id', request()->get('_current_user')->current_organization_id)
            ->whereNull('credit_notes.deleted_at')
            ->whereNotIn('status',['draft', 'void', 'consumed']);

        if ($dateRange['start'] === $dateRange['end']) {
            $invoices->whereDate('invoices.invoice_date', $dateRange['start']);
            $creditNotes->whereDate('credit_notes.credit_note_date', $dateRange['start']);
        } else {
            $invoices->whereBetween('invoices.invoice_date',[$dateRange['start'], $dateRange['end']]);
            $creditNotes->whereBetween('credit_notes.credit_note_date',[$dateRange['start'], $dateRange['end']]);
        }

        $invoices = $invoices->orderBy(
            $this->sortBy == 'created_at' ? 'invoices.invoice_date' : $this->sortBy,
            $this->orderBy
        );
        $creditNotes = $creditNotes->orderBy(
            $this->sortBy == 'created_at' ? 'credit_notes.credit_note_date' : $this->sortBy,
            $this->orderBy
        );

        $invoices = $this->view ? $invoices->paginate($this->view) : $invoices->get();
        $creditNotes = $this->view ? $creditNotes->paginate($this->view) : $creditNotes->get();
        $data = $invoices->merge($creditNotes);
        $organization = Organization::where('id', request()->get('_current_user')->current_organization_id)->with(['baseCurrency'])->first();
        $summary = [];
        $sortArray = array();
        $total = $total_balance = 0;
        foreach ($data as $key => $report){
            $summary[$key] = [
                'customer_name' => isset($report->contact) ? $report->contact->display_name : $report->display_name,
                'transaction_no' => isset($report->invoice_date) ? $report->invoice_no : $report->credit_note_no,
                'date' => isset($report->invoice_date) ? $report->invoice_date : $report->credit_note_date,
                'reference' => isset($report->reference) ? $report->reference : null,
                'status' => isset($report->status) ? $report->status : null,
                'type' => isset($report->invoice_date) ? 'Invoice' : 'Credit Note',
                'total' => isset($report->total) ? $report->total : $report->issued_credits,
                'balance' => isset($report->payment_due) ? $report->payment_due : $report->balance,
                'currency_symbol' => $organization->baseCurrency->symbol,
            ];
            $sortArray[$key] = $summary[$key]['date'];
            if($summary[$key]['type'] == 'Invoice'){
                $total = $total + $summary[$key]['total'];
                $total_balance = $total_balance + $summary[$key]['balance'];
            }else{
                $total = $total - $summary[$key]['total'];
                $total_balance = $total_balance - $summary[$key]['balance'];
            }
        }
        array_multisort($sortArray, SORT_DESC, $summary);
        return [
            'data' => $summary,
            'total' => $total,
            'balance' => $total_balance,
            'organization' => $organization,
        ];
    }

    /**
     * Returns the Receivable Summary pdf
     *
     * @return mixed
     */
    public function getReceivableSummaryPdf()
    {
        $dateRange =[];
        $startingDate = null;
        $endingDate = null;
        $this->view = 0;
        $organization = Organization::where('id', request()->get('_current_user')->current_organization_id)->first();
        $currency = Currency::where('organization_id', $organization->id)->where('id', $organization->base_currency_id)->first();
        $summaryReport = $this->getReceivableSummaryReport();
        $today = convertTimeToUserZone(
            date('Y-m-d H:i:s'),
            request()->get('_current_organization')->time_zone,
            'Y-m-d 00:00:00'
        );
        if ($this->date_range) {
            $dateRange = DateRangeFilter($this->date_range, $today, $this->start, $this->end);
        }
        if(!empty($dateRange)){
            $startingDate = $dateRange['start'];
            $endingDate = $dateRange['end'];
        }
        return \PDF::loadView(
            'pdf.receivable-summary-report-pdf',
            [
                'result' =>
                    [
                        $summaryReport['data'],
                        [
                            'total' => $summaryReport['total'],
                            'balance' => $summaryReport['balance'],
                        ],
                        $organization,
                        $startingDate,
                        $endingDate,
                        $currency,
                    ]
            ]
        )->stream();
    }

    /**
     * Returns the estimates report
     *
     * @return array
     */
    public function getReceivableDetailReport()
    {
        $dateRange = [];
        $today = convertTimeToUserZone(
            date('Y-m-d H:i:s'),
            request()->get('_current_organization')->time_zone,
            'Y-m-d 00:00:00'
        );
        if ($this->date_range) {
            $dateRange = DateRangeFilter($this->date_range, $today, $this->start, $this->end);
        }
        $invoices = Invoice::where('invoices.organization_id', request()->get('_current_user')->current_organization_id)
            ->whereNull('invoices.deleted_at')
            ->whereNotIn('status',['draft', 'void', 'paid']);

        $creditNotes = CreditNotes::with('contact')
            ->where('credit_notes.organization_id', request()->get('_current_user')->current_organization_id)
            ->whereNull('credit_notes.deleted_at')
            ->whereNotIn('status',['draft', 'void', 'consumed']);

        if ($dateRange['start'] === $dateRange['end']) {
            $invoices->whereDate('invoices.invoice_date', $dateRange['start']);
            $creditNotes->whereDate('credit_notes.credit_note_date', $dateRange['start']);
        } else {
            $invoices->whereBetween('invoices.invoice_date',[$dateRange['start'], $dateRange['end']]);
            $creditNotes->whereBetween('credit_notes.credit_note_date',[$dateRange['start'], $dateRange['end']]);
        }

        $invoices = $invoices->orderBy(
            $this->sortBy == 'created_at' ? 'invoices.invoice_date' : $this->sortBy,
            $this->orderBy
        );
        $creditNotes = $creditNotes->orderBy(
            $this->sortBy == 'created_at' ? 'credit_notes.credit_note_date' : $this->sortBy,
            $this->orderBy
        );

        $invoices = $this->view ? $invoices->paginate($this->view) : $invoices->get();
        $creditNotes = $this->view ? $creditNotes->paginate($this->view) : $creditNotes->get();
        $data = $invoices->merge($creditNotes);
        $summary = [];
        $sortArray = array();
        $total = $total_quantities = $i = 0;
        $organization = Organization::where('id', request()->get('_current_user')->current_organization_id)->with(['baseCurrency'])->first();
        foreach ($data as $key => $report){
            $items = isset($report->invoice_date) ? $report->invoiceDetails : $report->creditNoteDetails;
            foreach ($items as $item){
                $summary[$i] = [
                    'customer_name' => isset($report->contact) ? $report->contact->display_name : $report->display_name,
                    'date' => isset($report->invoice_date) ? $report->invoice_date : $report->credit_note_date,
                    'transaction_no' => isset($report->invoice_date) ? $report->invoice_no : $report->credit_note_no,
                    'reference' => isset($report->reference) ? $report->reference : null,
                    'status' => isset($report->status) ? $report->status : null,
                    'type' => isset($report->invoice_date) ? 'Invoice' : 'Credit Note',
                    'currency_symbol' => $organization->baseCurrency->symbol,
                ];
                $sortArray[$i] = $summary[$i]['date'];
                if(isset($report->invoice_date)){
                    $summary[$i]['item_name'] = $item->item_name;
                    $summary[$i]['quantity'] = $item->quantity;
                    $summary[$i]['rate'] = $item->rate;
                    $summary[$i]['total'] = $summary[$i]['quantity']*$summary[$i]['rate'];
                    $total = $total + $summary[$i]['total'];
                    $total_quantities = $total_quantities + $summary[$i]['quantity'];
                } else {
                    $invoiceDetails = $item->invoice_item_detail;
                    if(!$invoiceDetails){
                        continue;
                    }
                    $summary[$i]['item_name'] = $item->items->name;
                    $summary[$i]['quantity'] = $item->quantity_processed;
                    $summary[$i]['rate'] = $invoiceDetails->rate;
                    $summary[$i]['total'] = $summary[$i]['quantity']*$summary[$i]['rate'];
                    $total = $total - $summary[$i]['total'];
                    $total_quantities = $total_quantities - $summary[$i]['quantity'];
                }
                $i++;
            }
        }
        array_multisort($sortArray, SORT_DESC, $summary);
        return [
            'data' => $summary,
            'total' => $total,
            'quantities' => $total_quantities,
            'organization' => $organization,
        ];
    }

    /**
     * Returns the Receivable details pdf
     *
     * @return mixed
     */
    public function getReceivableDetailsPdf()
    {
        $dateRange =[];
        $startingDate = null;
        $endingDate = null;
        $this->view = 0;
        $organization = Organization::where('id', request()->get('_current_user')->current_organization_id)->first();
        $currency = Currency::where('organization_id', $organization->id)->where('id', $organization->base_currency_id)->first();
        $summaryReport = $this->getReceivableDetailReport();
        $today = convertTimeToUserZone(
            date('Y-m-d H:i:s'),
            request()->get('_current_organization')->time_zone,
            'Y-m-d 00:00:00'
        );
        if ($this->date_range) {
            $dateRange = DateRangeFilter($this->date_range, $today, $this->start, $this->end);
        }
        if(!empty($dateRange)){
            $startingDate = $dateRange['start'];
            $endingDate = $dateRange['end'];
        }
        return \PDF::loadView(
            'pdf.receivable-details-report-pdf',
            [
                'result' =>
                    [
                        $summaryReport['data'],
                        [
                            'total' => $summaryReport['total'],
                            'quantities' => $summaryReport['quantities'],
                        ],
                        $organization,
                        $startingDate,
                        $endingDate,
                        $currency,
                    ]
            ]
        )->stream();
    }

    /**
     * Returns the estimates report
     *
     * @return array
     */
    public function creditNoteReport()
    {
        $dateRange = [];
        $today = convertTimeToUserZone(
            date('Y-m-d H:i:s'),
            request()->get('_current_organization')->time_zone,
            'Y-m-d 00:00:00'
        );
        if ($this->date_range) {
            $dateRange = DateRangeFilter($this->date_range, $today, $this->start, $this->end);
        }

        $creditNotes = CreditNotes::with('contact')
            ->where('credit_notes.organization_id', request()->get('_current_user')->current_organization_id)
            ->whereNull('credit_notes.deleted_at')
            ->whereNotIn('status',['void']);

        if ($dateRange['start'] === $dateRange['end']) {
            $creditNotes->whereDate('credit_notes.credit_note_date', $dateRange['start']);
        } else {
            $creditNotes->whereBetween('credit_notes.credit_note_date',[$dateRange['start'], $dateRange['end']]);
        }
        if($this->contactId !== 'all'){
            $creditNotes = $creditNotes->where('customer_id', $this->contactId);
        }
        $creditNotes = $creditNotes->orderBy(
            $this->sortBy == 'created_at' ? 'credit_notes.credit_note_date' : $this->sortBy,
            $this->orderBy
        );

        $creditNotes = $this->view ? $creditNotes->paginate($this->view) : $creditNotes->get();
        $report = [];
        $total = $total_balance = 0;
        $organization = Organization::where('id', request()->get('_current_user')->current_organization_id)->with(['baseCurrency'])->first();
        foreach ($creditNotes as $key => $creditNote){
            $report[$key] = [
                'id' => $creditNote->id,
                'invoice_id' => $creditNote->invoice_id,
                'customer_name' => $creditNote->contact->display_name,
                'credit_note_no' => $creditNote->credit_note_no,
                'invoice_no' => $creditNote->invoice_no,
                'status' => $creditNote->status,
                'date' => $creditNote->credit_note_date,
                'amount' => $creditNote->issued_credits,
                'balance' => $creditNote->balance,
                'currency_symbol' => $organization->baseCurrency->symbol,
            ];
            $total = $total + $creditNote->issued_credits;
            $total_balance = $total_balance + $creditNote->balance;
        }
        return [
            'data' => $report,
            'total' => $total,
            'balance' => $total_balance,
            'organization' => $organization,
        ];
    }

    /**
     * Returns the credit note report pdf
     *
     * @return mixed
     */
    public function creditNoteReportPdf()
    {
        $dateRange =[];
        $startingDate = null;
        $endingDate = null;
        $this->view = 0;
        $organization = Organization::where('id', request()->get('_current_user')->current_organization_id)->first();
        $currency = Currency::where('organization_id', $organization->id)->where('id', $organization->base_currency_id)->first();
        $summaryReport = $this->creditNoteReport();
        $today = convertTimeToUserZone(
            date('Y-m-d H:i:s'),
            request()->get('_current_organization')->time_zone,
            'Y-m-d 00:00:00'
        );
        if ($this->date_range) {
            $dateRange = DateRangeFilter($this->date_range, $today, $this->start, $this->end);
        }
        if(!empty($dateRange)){
            $startingDate = $dateRange['start'];
            $endingDate = $dateRange['end'];
        }
        return \PDF::loadView(
            'pdf.credit-note-report-pdf',
            [
                'result' =>
                    [
                        $summaryReport['data'],
                        [
                            'total' => $summaryReport['total'],
                            'balance' => $summaryReport['balance'],
                        ],
                        $organization,
                        $startingDate,
                        $endingDate,
                        $currency,
                    ]
            ]
        )->stream();
    }

    public function getDateRangeFilterName($date_range){
        $ranges = explode('_', $date_range);
        $filterName = null;
        foreach ($ranges as $key => $range){
            $filterName = ($key == 0) ? ucfirst($range) : $filterName . ' '. ucfirst($range);
        }
        return $filterName;
    }
}
