<?php

namespace App\Services\Report;

use App\Services\PreferenceService;
use DB;
use App\Models\PurchaseOrder\PurchaseOrder;
use App\Models\Bill\Bill;
use App\Models\Bill\BillItemDetail;
use App\Models\Bill\BillPaymentRecord;
use App\Models\Receive\Receive;
use App\Models\Currency\Currency;
use App\Models\Organization\Organization;
use App\Models\Warehouse;
use Illuminate\Support\Facades\File;

class PurchaseReportService extends BaseReportService
{
    /**
     * PurchaseReportService constructor.
     *
     * @param $sortBy
     * @param $orderBy
     * @param $view
     * @param $page
     * @param $date_range
     * @param $start
     * @param $end
     * @param $status
     * @param $contactId
     */
    public function __construct($sortBy, $orderBy, $view, $page, $date_range, $start, $end, $warehouseId, $status, $contactId)
    {
        parent::__construct($sortBy, $orderBy, $view, $page, $date_range, $start, $end, $warehouseId, $status, $contactId);
    }

    /**
     * Returns the purchase order report
     *
     * @return array
     */
    public function getPurchaseOrderReport()
    {
        $preference = with(new PreferenceService())->getPurchaseOrderPreference()->preferences;
        $purchaseOrders = PurchaseOrder::select('purchase_orders.*', 'contacts.display_name')
            ->leftjoin('contacts', 'purchase_orders.vendor_id', '=', 'contacts.id')
            ->where('purchase_orders.organization_id', '=', request()->get('_current_user')->current_organization_id)
            ->whereBetween('purchase_orders.order_date', [$this->startingDate, $this->endingDate]);


        $totalPurchaseAmount = PurchaseOrder::where('purchase_orders.organization_id', '=', request()->get('_current_user')->current_organization_id)
            ->whereBetween('purchase_orders.order_date', [$this->startingDate, $this->endingDate]);

        if ($this->warehouseId !== 'all') {
            $purchaseOrders = $purchaseOrders
                ->where('purchase_orders.warehouse_id', $this->warehouseId);
            $totalPurchaseAmount = $totalPurchaseAmount
                ->where('purchase_orders.warehouse_id', $this->warehouseId);
        }

        if ($this->status !== 'all') {
            switch ($this->status) {
                case 'draft':
                case 'cancelled':
                    $purchaseOrders = $purchaseOrders
                        ->where('purchase_orders.status', $this->status);
                    $totalPurchaseAmount = $totalPurchaseAmount
                        ->where('purchase_orders.status', $this->status);
                    break;
                case 'issued':
                    $purchaseOrders = $purchaseOrders->where('purchase_orders.status', 'issued');
                    if ($preference->bill && $preference->receive) {
                        $purchaseOrders = $purchaseOrders
                            ->where(function ($query) {
                                $query->whereRaw("IFNULL(purchase_orders.bill_status, '') <> 'billed'");
                                $query->orWhereRaw("IFNULL(purchase_orders.receive_status, '') <> 'received' AND IFNULL(purchase_orders.type, '') <> 'dropship'");
                            });
                        $totalPurchaseAmount = $totalPurchaseAmount
                            ->where(function ($query) {
                                $query->whereRaw("IFNULL(purchase_orders.bill_status, '') <> 'billed'");
                                $query->orWhereRaw("IFNULL(purchase_orders.receive_status, '') <> 'received' AND IFNULL(purchase_orders.type, '') <> 'dropship'");
                            });
                    }
                    if ($preference->bill && !$preference->receive) {
                        $purchaseOrders = $purchaseOrders->whereRaw("IFNULL(purchase_orders.bill_status, '') <> 'billed'");
                        $totalPurchaseAmount = $totalPurchaseAmount
                            ->whereRaw("IFNULL(purchase_orders.bill_status, '') <> 'billed'");
                    }
                    if ($preference->receive && !$preference->bill) {
                        $purchaseOrders = $purchaseOrders->whereRaw("IFNULL(purchase_orders.receive_status, '') <> 'received' AND IFNULL(purchase_orders.type, '') <> 'dropship'");
                        $totalPurchaseAmount = $totalPurchaseAmount
                            ->whereRaw("IFNULL(purchase_orders.bill_status, '') <> 'received' AND IFNULL(purchase_orders.type, '') <> 'dropship'");
                    }
                    break;
                case 'partially received':
                    $purchaseOrders = $purchaseOrders->where('purchase_orders.receive_status', 'partially received');
                    $totalPurchaseAmount = $totalPurchaseAmount->where('purchase_orders.receive_status', 'partially received');
                    break;
                case 'received':
                    $purchaseOrders = $purchaseOrders->where('purchase_orders.receive_status', 'received');
                    $totalPurchaseAmount = $totalPurchaseAmount->where('purchase_orders.receive_status', 'received');
                    break;
                case 'closed':
                    if ($preference->bill) {
                        $purchaseOrders = $purchaseOrders->where('bill_status', 'billed');
                        $totalPurchaseAmount = $totalPurchaseAmount->where('bill_status', 'billed');
                    }
                    if ($preference->receive) {
                        $purchaseOrders = $purchaseOrders->where(function ($query) {
                            $query->where('receive_status', 'received');
                            $query->orWhereRaw("IFNULL(purchase_orders.type, '') = 'dropship'");
                        });
                        $totalPurchaseAmount = $totalPurchaseAmount->where(function ($query) {
                            $query->where('receive_status', 'received');
                            $query->orWhereRaw("IFNULL(purchase_orders.type, '') = 'dropship'");
                        });
                    }
                    break;
            }
        }

        $purchaseOrders = $purchaseOrders->orderBy(
            $this->sortBy == 'display_name' ? 'contacts.display_name' : $this->sortBy,
            $this->orderBy
        );

        $totalPurchaseAmount = $totalPurchaseAmount->sum('total');

        $purchaseOrders = $this->view ? $purchaseOrders->paginate($this->view) : $purchaseOrders->get();
        $filter = $this->setFilterForPurchaseOrder($this->warehouseId, $this->status);
        return [
            'data' => $purchaseOrders,
            'total_purchase_amount' => number_format((float)$totalPurchaseAmount, 2, '.', ''),
            'warehouse_list' => Warehouse::where('organization_id', request()->get('_current_user')->current_organization_id)->get(),
            'organization' => Organization::where('id', request()->get('_current_user')->current_organization_id)->with(['baseCurrency'])->first(),
            'filter' => $filter
        ];
    }

    /**
     * Returns the purchase order report in pdf
     *
     * @return mixed
     */
    public function getPurchaseOrderReportPdf()
    {
        $this->view = 0;
        $organization = Organization::where('id', request()->get('_current_user')->current_organization_id)->first();
        $currency = Currency::where('organization_id', $organization->id)->where('id', $organization->base_currency_id)->first();
        $purchaseOrderReport = $this->getPurchaseOrderReport();
        return \PDF::loadView(
            'pdf.purchase-order-report-pdf',
            [
                'result' => [
                    $purchaseOrderReport['data'],
                    $purchaseOrderReport['total_purchase_amount'],
                    $organization,
                    $currency,
                    //convertTimeToUserZone($this->startingDate,  request()->get('_current_organization')->time_zone),
                    $this->startingDate,
                    //convertTimeToUserZone($this->endingDate,  request()->get('_current_organization')->time_zone),
                    $this->endingDate,
                    $purchaseOrderReport['filter']
                ]
            ]
        )->stream();
    }

    public function pdfMobilePurchaseOrderReport()
    {
        $this->view = 0;
        $organization = Organization::where('id', request()->get('_current_user')->current_organization_id)->first();
        $currency = Currency::where('organization_id', $organization->id)->where('id', $organization->base_currency_id)->first();
        $purchaseOrderReport = $this->getPurchaseOrderReport();
        $pdf = \PDF::loadView(
            'pdf.purchase-order-report-pdf',
            [
                'result' => [
                    $purchaseOrderReport['data'],
                    $purchaseOrderReport['total_purchase_amount'],
                    $organization,
                    $currency,
                    //convertTimeToUserZone($this->startingDate,  request()->get('_current_organization')->time_zone),
                    $this->startingDate,
                    //convertTimeToUserZone($this->endingDate,  request()->get('_current_organization')->time_zone),
                    $this->endingDate,
                    $purchaseOrderReport['filter']
                ]
            ]
        );
        $img_name = imagickConversion($pdf,'purchase-order-report-pdf');
        return $img_name;
    }
    /**
     * Imagic Jpg Folder Delete Function
     * @param string $folderdate
     * @return mixed
     */
    public function pdfMobilePurchaseOrderReportDelete($folderdate)
    {

        $user_id = request()->_current_user->id;
        $date = $folderdate;

        $printFolderName = 'purchase-order-report-pdf'.'_'.$user_id."_".$date;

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
     * Returns the purchase order receive report
     *
     * @return array
     */
    public function getReceiveReport()
    {
        $receives = Receive::select('receives.*', 'purchase_orders.purchase_order_no', 'purchase_orders.vendor_id',
            'receive_item_details.quantity as quantity',
            'receive_item_details.item_name as item_name',
            'contacts.display_name')
            ->leftjoin('purchase_orders', 'purchase_orders.id', '=', 'receives.purchase_order_id')
            ->leftjoin('receive_item_details', 'receive_item_details.receive_id', '=', 'receives.id')
            ->leftjoin('contacts', 'purchase_orders.vendor_id', '=', 'contacts.id')
            ->where('receives.organization_id', request()->get('_current_user')->current_organization_id)
            ->where('purchase_orders.organization_id', request()->get('_current_user')->current_organization_id)
            ->where('receives.deleted_at', NULL)
            ->where('receive_item_details.deleted_at', NULL)
            ->where('purchase_orders.deleted_at', NULL)
            ->whereBetween('receives.receive_date', [$this->startingDate, $this->endingDate]);

        if ($this->warehouseId !== 'all') {
            $receives = $receives->where('purchase_orders.warehouse_id', $this->warehouseId);
        }

        $receives = $receives->orderBy(
            $this->sortBy == 'created_at' ? 'receives.created_at' : $this->sortBy,
            $this->orderBy
        );

        $totalQuantityReceived = $receives->sum('quantity');

        $receives = $this->view ? $receives->paginate($this->view) : $receives->get();

        $filter = $this->setFilterForReceiveReport($this->warehouseId);
        return [
            'data' => $receives,
            'total_received_quantity' => $totalQuantityReceived,
            'warehouse_list' => Warehouse::where('organization_id', request()->get('_current_user')->current_organization_id)->get(),
            'organization' => Organization::where('id', request()->get('_current_user')->current_organization_id)->with(['baseCurrency'])->first(),
            'filter' => $filter
        ];
    }

    /**
     * Returns the purchase order receive report in pdf
     *
     * @return mixed
     */
    public function getReceiveReportPdf()
    {
        $this->view = 0;
        $organization = Organization::where('id', request()->get('_current_user')->current_organization_id)->first();
        $receiveReport = $this->getReceiveReport();
        return \PDF::loadView(
            'pdf.receive-report-pdf',
            [
                'result' => [
                    $receiveReport['data'],
                    $receiveReport['total_received_quantity'],
                    $organization,
                    //convertTimeToUserZone($this->startingDate,  request()->get('_current_organization')->time_zone),
                    $this->startingDate,
                    //convertTimeToUserZone($this->endingDate,  request()->get('_current_organization')->time_zone),
                    $this->endingDate,
                    $receiveReport['filter']
                ]
            ]
        )->stream();
    }
    public function pdfMobileReceiveReport()
    {
        $this->view = 0;
        $organization = Organization::where('id', request()->get('_current_user')->current_organization_id)->first();
        $receiveReport = $this->getReceiveReport();
        $pdf = \PDF::loadView(
            'pdf.receive-report-pdf',
            [
                'result' => [
                    $receiveReport['data'],
                    $receiveReport['total_received_quantity'],
                    $organization,
                    //convertTimeToUserZone($this->startingDate,  request()->get('_current_organization')->time_zone),
                    $this->startingDate,
                    //convertTimeToUserZone($this->endingDate,  request()->get('_current_organization')->time_zone),
                    $this->endingDate,
                    $receiveReport['filter']
                ]
            ]
        );
        $img_name = imagickConversion($pdf,'receive-report-pdf');
        return $img_name;
    }
    /**
     * Imagic Jpg Folder Delete Function
     * @param string $folderdate
     * @return mixed
     */
    public function pdfMobileReceiveReportDelete($folderdate)
    {

        $user_id = request()->_current_user->id;
        $date = $folderdate;

        $printFolderName = 'receive-report-pdf'.'_'.$user_id."_".$date;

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
     * Returns the purchase order bill report
     *
     * @return array
     */
    public function getBillReport()
    {
        $dateRange= [];
        $today = convertTimeToUserZone(
            date('Y-m-d H:i:s'),
            request()->get('_current_organization')->time_zone,
            'Y-m-d 00:00:00'
        );
        if ($this->date_range) {
            $dateRange = DateRangeFilter($this->date_range, $today, $this->start, $this->end);
        }

        $today = convertTimeToUserZone(date('Y-m-d H:i:s'), request()->get('_current_organization')->time_zone);
        $billHistory = Bill::select('bills.*', 'contacts.display_name')
            ->leftjoin('contacts', 'contacts.id', '=', 'bills.vendor_id')
            ->where('bills.organization_id', request()->get('_current_user')->current_organization_id);
        if ($dateRange['start'] === $dateRange['end']) {
            $billHistory->whereDate('bills.bill_date', $dateRange['start']);
        } else {
            $billHistory->whereBetween('bills.bill_date',[$dateRange['start'], $dateRange['end']]);
        }

        $totalBilledAndDueAmount = Bill::select(DB::raw('sum(bills.total) as total_billed_amount, sum(bills.balance_due) as total_balance_due'))
            ->where('bills.organization_id', request()->get('_current_user')->current_organization_id);
        if ($dateRange['start'] === $dateRange['end']) {
            $totalBilledAndDueAmount->whereDate('bills.bill_date', $dateRange['start']);
        } else {
            $totalBilledAndDueAmount->whereBetween('bills.bill_date',[$dateRange['start'], $dateRange['end']]);
        }
        if ($this->warehouseId !== 'all') {
            $warehouseFilteredBillIds = BillItemDetail::where('warehouse_id', $this->warehouseId)->pluck('bill_id');
            $billHistory = $billHistory
                ->whereIn('bills.id', $warehouseFilteredBillIds);
            $totalBilledAndDueAmount = $totalBilledAndDueAmount
                ->whereIn('bills.id', $warehouseFilteredBillIds);
        }

        if ($this->status !== 'all') {
            switch ($this->status) {
                case 'draft':
                case 'paid':
                case 'void':
                $billHistory = $billHistory
                    ->where('status', $this->status);
                $totalBilledAndDueAmount = $totalBilledAndDueAmount
                    ->where('status', $this->status);
                break;
                case 'partially paid':
                    $billHistory = $billHistory
                        ->where('due_date', '>', $today)
                        ->whereNotIn('status', ['open', 'draft', 'paid', 'void']);
                    $totalBilledAndDueAmount = $totalBilledAndDueAmount
                        ->where('due_date', '>', $today)
                        ->whereNotIn('status', ['open', 'draft', 'paid', 'void']);
                    break;
                case 'open':
                    $billHistory = $billHistory
                        ->where('due_date', '>', $today)
                        ->whereNotIn('status', ['partially paid', 'draft', 'paid', 'void']);
                    $totalBilledAndDueAmount = $totalBilledAndDueAmount
                        ->where('due_date', '>', $today)
                        ->whereNotIn('status', ['partially paid', 'draft', 'paid', 'void']);
                    break;
                case 'unpaid':
                    $billHistory = $billHistory
                        ->whereIn('status', ['open', 'partially paid']);
                    $totalBilledAndDueAmount = $totalBilledAndDueAmount
                        ->whereIn('status', ['open', 'partially paid']);
                    break;
                case 'overdue':
                    $billHistory = $billHistory
                        ->where('due_date', '<', $today)
                        ->whereNotIn('status', ['draft', 'paid', 'void']);
                    $totalBilledAndDueAmount = $totalBilledAndDueAmount
                        ->where('due_date', '<', $today)
                    ->whereNotIn('status', ['draft', 'paid', 'void']);
                    break;
            }
        }

        if($this->contactId != 'all'){
            $billHistory = $billHistory->where('vendor_id',  $this->contactId);
            $totalBilledAndDueAmount = $totalBilledAndDueAmount->where('vendor_id',  $this->contactId);
        }

        $billHistory = $billHistory->orderBy(
            $this->sortBy == 'created_at' ? 'bills.created_at' : $this->sortBy,
            $this->orderBy
        );

        $totalBilledAndDueAmount = $totalBilledAndDueAmount->first();

        $billHistory = $this->view ? $billHistory->paginate($this->view) : $billHistory->get();

        $filter = $this->setFilterForBillReport($this->warehouseId, $this->status);
        return [
            'data' => $billHistory,
            'total_billed_amount' => $totalBilledAndDueAmount->total_billed_amount == null ? 0 : formatNumber($totalBilledAndDueAmount->total_billed_amount, 'price'),
            'total_balance_due' => $totalBilledAndDueAmount->total_balance_due == null ? 0 : formatNumber($totalBilledAndDueAmount->total_balance_due, 'price'),
            'warehouse_list' => Warehouse::where('organization_id', request()->get('_current_user')->current_organization_id)->get(),
            'organization' => Organization::where('id', request()->get('_current_user')->current_organization_id)->with(['baseCurrency'])->first(),
            'filter' => $filter
        ];
    }

    /**
     * Returns the purchase order bill report in pdf
     *
     * @return mixed
     */
    public function getBillReportPdf()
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
        $this->view = 0;
        $organization = Organization::where('id', request()->get('_current_user')->current_organization_id)->first();
        $currency = Currency::where('organization_id', $organization->id)->where('id', $organization->base_currency_id)->first();
        $billReport = $this->getBillReport();
        return \PDF::loadView(
            'pdf.bill-report-pdf',
            [
                'result' => [
                    $billReport['data'],
                    $organization,
                    //convertTimeToUserZone($this->startingDate,  request()->get('_current_organization')->time_zone),
                    $startingDate,
                    //convertTimeToUserZone($this->endingDate,  request()->get('_current_organization')->time_zone),
                    $endingDate,
                    [
                        'total_billed_amount' => $billReport['total_billed_amount'],
                        'total_balance_due' => $billReport['total_balance_due']
                    ],
                    $currency,
                    $billReport['filter']
                ]
            ]
        )->stream();
    }
    public function pdfMobileBillReport()
    {
        $this->view = 0;
        $organization = Organization::where('id', request()->get('_current_user')->current_organization_id)->first();
        $currency = Currency::where('organization_id', $organization->id)->where('id', $organization->base_currency_id)->first();
        $billReport = $this->getBillReport();
        $pdf = \PDF::loadView(
            'pdf.bill-report-pdf',
            [
                'result' => [
                    $billReport['data'],
                    $organization,
                    //convertTimeToUserZone($this->startingDate,  request()->get('_current_organization')->time_zone),
                    $this->startingDate,
                    //convertTimeToUserZone($this->endingDate,  request()->get('_current_organization')->time_zone),
                    $this->endingDate,
                    [
                        'total_billed_amount' => $billReport['total_billed_amount'],
                        'total_balance_due' => $billReport['total_balance_due']
                    ],
                    $currency,
                    $billReport['filter']
                ]
            ]
        );
        $img_name = imagickConversion($pdf,'bill-report-pdf');
        return $img_name;
    }
    /**
     * Imagic Jpg Folder Delete Function
     * @param string $folderdate
     * @return mixed
     */
    public function pdfMobileBillReportDelete($folderdate)
    {

        $user_id = request()->_current_user->id;
        $date = $folderdate;

        $printFolderName = 'bill-report-pdf'.'_'.$user_id."_".$date;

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
     * Returns the purchase order bill payment report
     *
     * @return array
     */
    public function getPaymentReport()
    {

        $dateRange= [];
        $today = convertTimeToUserZone(
            date('Y-m-d H:i:s'),
            request()->get('_current_organization')->time_zone,
            'Y-m-d 00:00:00'
        );
        if ($this->date_range) {
            $dateRange = DateRangeFilter($this->date_range, $today, $this->start, $this->end);
        }
        $recordPaymentHistory = BillPaymentRecord::select('bill_payment_records.*', 'bills.bill_no', 'contacts.display_name')
            ->leftjoin('bills', 'bills.id', '=', 'bill_payment_records.bill_id')
            ->leftjoin('contacts', 'contacts.id', '=', 'bills.vendor_id')
            ->where('bill_payment_records.organization_id', request()->get('_current_user')->current_organization_id);
        if ($dateRange['start'] === $dateRange['end']) {
            $recordPaymentHistory->whereDate('bill_payment_records.payment_date', $dateRange['start']);
        } else {
            $recordPaymentHistory->whereBetween('bill_payment_records.payment_date',[$dateRange['start'], $dateRange['end']]);
        }

        if ($this->warehouseId !== 'all') {
          $warehouseFilteredBillIds = BillItemDetail::where('warehouse_id', $this->warehouseId)->pluck('bill_id');
          $recordPaymentHistory = $recordPaymentHistory
            ->whereIn('bills.id', $warehouseFilteredBillIds);
        }

        $recordPaymentHistory = $recordPaymentHistory->orderBy(
            $this->sortBy == 'created_at' ? 'bill_payment_records.created_at' : $this->sortBy,
            $this->orderBy
        );

        if($this->contactId != 'all'){
            $recordPaymentHistory = $recordPaymentHistory->where('bills.vendor_id',  $this->contactId);
        }

        $totalPaymentAmount = $recordPaymentHistory->sum('bill_payment_records.payment_made');

        $recordPaymentHistory = $this->view ? $recordPaymentHistory->paginate($this->view) : $recordPaymentHistory->get();

        $filter = $this->setFilterForBillReport($this->warehouseId, $this->status);

        return [
            'data' => $recordPaymentHistory,
            'total_payment_made' => formatNumber($totalPaymentAmount, 'price'),
            'warehouse_list' => Warehouse::where('organization_id', request()->get('_current_user')->current_organization_id)->get(),
            'organization' => Organization::where('id', request()->get('_current_user')->current_organization_id)->with(['baseCurrency'])->first(),
            'filter' => $filter
        ];
    }

    /**
     * Returns the purchase order bill payment report in pdf
     *
     * @return mixed
     */
    public function getPaymentReportPdf()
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
        $this->view = 0;
        $organization = Organization::where('id', request()->get('_current_user')->current_organization_id)->first();
        $currency = Currency::where('organization_id', $organization->id)->where('id', $organization->base_currency_id)->first();
        $paymentReport = $this->getPaymentReport();
        return \PDF::loadView(
            'pdf.bill-payment-report-pdf',
            [
                'result' => [
                    $paymentReport['data'],
                    $organization,
                    //convertTimeToUserZone($this->startingDate,  request()->get('_current_organization')->time_zone),
                    $startingDate,
                    //convertTimeToUserZone($this->endingDate,  request()->get('_current_organization')->time_zone),
                    $endingDate,
                    $paymentReport['total_payment_made'],
                    $currency
                ]
            ]
        )->stream();
    }

    public function pdfMobilePaymentReport()
    {
        $this->view = 0;
        $organization = Organization::where('id', request()->get('_current_user')->current_organization_id)->first();
        $currency = Currency::where('organization_id', $organization->id)->where('id', $organization->base_currency_id)->first();
        $paymentReport = $this->getPaymentReport();
        $pdf = \PDF::loadView(
            'pdf.bill-payment-report-pdf',
            [
                'result' => [
                    $paymentReport['data'],
                    $organization,
                    //convertTimeToUserZone($this->startingDate,  request()->get('_current_organization')->time_zone),
                    $this->startingDate,
                    //convertTimeToUserZone($this->endingDate,  request()->get('_current_organization')->time_zone),
                    $this->endingDate,
                    $paymentReport['total_payment_made'],
                    $currency
                ]
            ]
        );
        $img_name = imagickConversion($pdf,'bill-payment-report-pdf');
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

        $printFolderName = 'bill-payment-report-pdf'.'_'.$user_id."_".$date;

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
    public function setFilterForPurchaseOrder($warehouseId, $status)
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
    public function setFilterForReceiveReport($warehouseId)
    {
        if($warehouseId != 'all'){
            $warehouse = Warehouse::findOrFail($warehouseId);
        }else{
            $warehouse = 'All warehouse';
        }

        return [
            'warehouse'=>$warehouse,
        ];
    }

    /**
     * Returns the filter
     *
     * @return mixed
     */
    public function setFilterForBillReport($warehouseId, $status)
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
}
