<?php

namespace App\Services\Bill;

use App\Mail\MailWithPdfAndFiles;
use App\Models\Account\Account;
use App\Models\Account\AccountCategory;
use App\Models\Account\AccountSubType;
use App\Models\Account\AccountType;
use App\Models\ActivityLog;
use App\Models\Attachment;
use App\Models\Bill\Bill;
use App\Models\Bill\BillItemDetail;
use App\Models\Bill\BillPaymentRecord;
use App\Models\Bill\BillReceive;
use App\Models\Contact\Contact;
use App\Models\Contact\ContactAddress;
use App\Models\Contact\ContactPerson;
use App\Models\Currency\Currency;
use App\Models\Item\Item;
use App\Models\Journal\Journal;
use App\Models\JournalExecution;
use App\Models\Organization\Organization;
use App\Models\PackagePlan\OrganizationPackagePlan;
use App\Models\PurchaseOrder\PurchaseOrder;
use App\Models\PurchaseOrder\PurchaseOrderItemDetail;
use App\Models\Receive\Receive;
use App\Models\Receive\ReceiveItemDetail;
use App\Models\SalesOrder\SalesOrder;
use App\Models\Stock;
use App\Models\Tax;
use App\Models\Warehouse;
use App\Services\Account\AccountService;
use App\Services\EmailCheckService;
use App\Services\Invoice\InvoiceTermService;
use App\Services\ActivityLogService;
use App\Services\Ecom\WoocomService;
use App\Services\NumberPreferenceService;
use App\Services\OrganizationService;
use App\Services\PreferenceService;
use App\Services\PurchaseOrder\PurchaseOrderService;
use App\Services\Role\RoleService;
use App\Services\Stock\StockService;
use App\Services\TableSetting\TableSettingService;
use App\Services\FilterPreferences\FilterPreferenceService;
use App\Services\Tax\TaxService;
use App\Traits\GetTaxAmountTrait;
use App\Traits\JournalTrait\BillJournalTrait;
use App\Traits\SearchContactTrait;
use App\Traits\SearchItemsTrait;
use App\Traits\TaxCalculations;
use App\Models\TaxGroup;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Seebiz\SummaryFieldsEnhancer\SummaryFieldsEnhancer as SummaryFields;

class BillService
{
    use TaxCalculations;
    use BillJournalTrait;
    use GetTaxAmountTrait;
    private $billDetails;
    private $receiveDetails;
    private $receiveItemDetails;
    private $purchaseOrderItem;
    private $activityLogService;
    private $purchaseOrderService;
    private $woocomService;
    private $invoiceTermService;
    private $checkEmailService;
    private $taxService;
    private $accountService;

    use SearchContactTrait;
    use SearchItemsTrait;

    /**
     * BillService constructor.
     */
    public function __construct()
    {
        $this->taxService = new TaxService();
        $this->accountService = new AccountService();
        $this->activityLogService = new ActivityLogService();
        $this->purchaseOrderService = new PurchaseOrderService();
        $this->invoiceTermService = new InvoiceTermService;
        $this->checkEmailService = new EmailCheckService();
        // $this->woocomService = new WoocomService();
    }

    /**
     * Returns the bill no for next bill
     *
     * @return string
     */
    private function getNextBillNo()
    {
        $orgId = (request()->get('_current_user')->current_organization_id) ? request()->get('_current_user')->current_organization_id : null;
        $nextBillNo = Bill::withTrashed();
        if($orgId) {
            $nextBillNo = $nextBillNo->where('organization_id', request()->get('_current_user')->current_organization_id);
        }
        $nextBillNo = $nextBillNo->count() + 1;
        $nextBillNo = str_pad($nextBillNo, 6, '0', STR_PAD_LEFT);
        $finalBillNo = with(new NumberPreferenceService())->getBillPreference()->preferences->blFormat.'-'.$nextBillNo;
        return $finalBillNo;
    }

    /**
     * Bills list
     *
     * @param string $sortBy
     * @param string $orderBy
     * @param integer $page
     * @param string $status
     * @param null $view
     * @param null $search
     * @param null $start
     * @param null $end
     * @param null $contactId
     * @param null $resolution
     * @param null $date_range
     * @return Bill[]|\Illuminate\Contracts\Pagination\LengthAwarePaginator|\Illuminate\Database\Eloquent\Builder[]|\Illuminate\Database\Eloquent\Collection
     */
    public function list($sortBy = 'created_at', $orderBy = 'desc', $status = false , $page =1, $view = null, $search = null, $start = null, $end = null, $contactId=null, $resolution, $date_range, $isApplied)
    {
        //$timeZoneOffset = request()->get('_current_organization')->time_zone_offset;
        $timeZoneOffset = "+00:01";

        $userId = request()->get('_current_user')->id;
        $org_id = request()->get('_current_user')->current_organization_id;
        $showOnboardScreen = Organization::getShowOnboardScreen($org_id, 'bill');
        $organization = Organization::where('id',$org_id)->first();
        $moduleName = 'bills';
        if ($isApplied == null) {
            $userFilterPref = UserFilterPreference($moduleName);
            $date_range = $userFilterPref['date_range'];
            $start = $userFilterPref['start'];
            $end = $userFilterPref['end'];
            $contactId = $userFilterPref['contact_id'];
            $status = $userFilterPref['status'];
        }
        $tableSetting = with(new TableSettingService())->list('bills', $resolution);
        $filterPreference = with(new FilterPreferenceService())->list('bills');
        //check Module Permission
        $CheckModulesPermission = CheckModulesPermission( $userId , $org_id , $moduleName);
        $baseCurrency = $organization->baseCurrency;
        if(isset($sortBy) && $sortBy == "bill_date"){
            $sortBy = "created_at";
        }
        $result = Bill::select('bills.*', 'contacts.display_name')
            ->with([
            'currency',
            'vendor' => function ($query) {
                $query->select(['id', 'display_name', 'first_name', 'last_name', 'salutation', 'email']);
            }
        ])
            ->leftJoin('contacts', 'bills.vendor_id', '=', 'contacts.id')
            ->where('bills.deleted_at', null)
            ->where('contacts.deleted_at', null)
            ->where('bills.organization_id', request()->get('_current_user')->current_organization_id);

        if( $CheckModulesPermission['data']->platform_type == config('app.platformtype_name')){
            $result = $result->WhereJsonContains('bills.platform_type',config('app.platformtype_name'));

        }
        elseif($CheckModulesPermission['data']->platform_type == 'ims,books'){
            $result = $result->where(function($query){
                $query->WhereJsonContains('bills.platform_type',config('app.ims'))
                    ->orWhereJsonContains('bills.platform_type',config('app.platformtype_name'));
            });
        }
        $date = date("Y-m-d");
        if ($date_range) {
            $dateRange = DateRangeFilter($date_range, $date, $start, $end);

            if ($dateRange['start'] === $dateRange['end']) {
                $result->whereDate('bill_date', $dateRange['start'])->get()->toArray();
            } else {
                $result->whereBetween('bill_date', [$dateRange['start'], $dateRange['end']])->get()->toArray();
            }
        }
        $today = convertTimeToUserZone(date('Y-m-d H:i:s'), request()->get('_current_organization')->time_zone);
        switch ($status) {
            case 'draft':
            case 'paid':
            case 'void':
            //case 'open':
                $result->where('status', $status);
                break;
            case 'open':
//                if($start && $end){
//                    $result->where(DB::raw("CONVERT_TZ(bill_date, '+00:00', '$timeZoneOffset')"), '>=',
//                        date('Y-m-d 00:00:00', strtotime($start)))
//                        ->where(DB::raw("CONVERT_TZ(bill_date, '+00:00', '$timeZoneOffset')"), '<=',
//                            date('Y-m-d 23:59:59', strtotime($end)))
//                    ->whereNotIn('status',['void', 'paid', 'draft']);
//                }else{
                    $result->where('status', $status)->where('due_date','>',$today);
//                }
                break;
            case 'partially paid':
            case 'due':
//            if($start && $end){
//                $result->where('due_date', '>=', $today)->
//                where(DB::raw("CONVERT_TZ(bill_date, '+00:00', '$timeZoneOffset')"), '>=',
//                    date('Y-m-d 00:00:00', strtotime($start)))
//                    ->where(DB::raw("CONVERT_TZ(bill_date, '+00:00', '$timeZoneOffset')"), '<=',
//                        date('Y-m-d 23:59:59', strtotime($end)));
//                    if($filter == 'partially paid'){
//                        $result->whereNotIn('status', ['open', 'draft', 'void', 'paid']);
//                    }else{
//                        $result->whereNotIn('status', ['draft', 'void', 'paid']);
//                    }
//            }else{
                //$result->where('status', $filter);
                if($status == 'partially paid'){
                    $result->whereNotIn('status', ['open', 'draft', 'void', 'paid']);
                }else{
                    $result->whereNotIn('status', ['draft', 'void', 'paid']);
                }
                $result->where('due_date', '>=', $today);
//            }
            break;
            case 'overdue':
//                if($start && $end){
//                    $result->where(DB::raw("CONVERT_TZ(bill_date, '+00:00', '$timeZoneOffset')"), '>=',
//                        date('Y-m-d 00:00:00', strtotime($start)))
//                        ->where(DB::raw("CONVERT_TZ(bill_date, '+00:00', '$timeZoneOffset')"), '<=',
//                            date('Y-m-d 23:59:59', strtotime($end)));
//                }
                $result->whereNotIn('status', ['draft', 'void', 'paid'])
                    ->where('due_date', '<', $today);
                break;
            case 'ims':
                $result->whereJsonContains('bills.platform_type', 'ims');
                break;
            case 'books':
                $result->whereJsonContains('bills.platform_type', config('app.platformtype_name'));
                break;
            case 'all':
//                if($start && $end){
//                    $result->where(DB::raw("CONVERT_TZ(bill_date, '+00:00', '$timeZoneOffset')"), '>=',
//                        date('Y-m-d 00:00:00', strtotime($start)))
//                        ->where(DB::raw("CONVERT_TZ(bill_date, '+00:00', '$timeZoneOffset')"), '<=',
//                            date('Y-m-d 23:59:59', strtotime($end)))
//                        ->whereNotIn('status', ['draft', 'void']);
//                }
        }
        $getBillsByTheirStatus = $this->getTotalStatusCount($org_id, $date_range, $start, $end,
            $today, $baseCurrency);
/*
        if ($search) {
            $result->whereIn('bills.id', Bill::searchIds($search));
        }*/
        if($contactId){
            $result->where('vendor_id', $contactId);
        }
        //dd($result->toSql());
        if ($sortBy !== 'status') {
            if ($search) {
                /*$result->orderByRaw('CASE
                    WHEN bills.bill_no LIKE "'.$search.'%" THEN 1
                    WHEN bills.bill_no LIKE "%'.$search.'%" THEN 2
                    WHEN bills.order_no LIKE "'.$search.'%" THEN 3
                    WHEN bills.order_no LIKE "%'.$search.'%" THEN 4
                    WHEN contacts.display_name LIKE "'.$search.'%" THEN 5
                    WHEN contacts.display_name LIKE "%'.$search.'%" THEN 6
                    ELSE 7
                    END');*/
                $searchStart = $search . '%';
                $searchContains = '%' . $search . '%';

                $result->where(function ($query) use ($searchStart, $searchContains) {
                    $query->where('bills.bill_no', 'like', $searchStart)
                        ->orWhere('bills.bill_no', 'like', $searchContains)
                        ->orWhere('bills.order_no', 'like', $searchStart)
                        ->orWhere('bills.order_no', 'like', $searchContains)
                        ->orWhere('contacts.display_name', 'like', $searchStart)
                        ->orWhere('contacts.display_name', 'like', $searchContains);
                });
            }
            if($sortBy == 'display_name'){
                $result->orderByRaw("contacts.display_name REGEXP '^[^A-Za-z]' ".$orderBy.", contacts.display_name ".$orderBy);
            }else{
                $result->orderBy($sortBy, $orderBy);
            }

//            return $view ? $result->paginate($view) : $result->get();
            return [
                'bills' => $view ? $result->paginate($view) : $result->get(),
                'table_setting' => $tableSetting,
                'total_paid_bills' => $getBillsByTheirStatus['total_paid'],
                'total_paid_bills_amount' => $getBillsByTheirStatus['total_paid_amount'],
                'total_open_bills' => $getBillsByTheirStatus['total_open'],
                'total_open_bills_amount' => $getBillsByTheirStatus['total_open_amount'],
                'total_over_due_bills' => $getBillsByTheirStatus['total_over_due'],
                'total_over_due_bills_amount' => $getBillsByTheirStatus['total_over_due_amount'],
                'filter_preference' => $filterPreference,
                "show_onboard_screen" => $showOnboardScreen
            ];
        }

        if ($search) {
          $result->orderByRaw('CASE
                      WHEN bills.bill_no LIKE "'.$search.'%" THEN 1
                      WHEN bills.bill_no LIKE "%'.$search.'%" THEN 2
                      WHEN bills.order_no LIKE "'.$search.'%" THEN 3
                      WHEN bills.order_no LIKE "%'.$search.'%" THEN 4
                      WHEN contacts.display_name LIKE "'.$search.'%" THEN 5
                      WHEN contacts.display_name LIKE "%'.$search.'%" THEN 6
                      ELSE 7
                      END');
        }
        $result->orderBy($sortBy, $orderBy);

        $bills = $result->get();
        /*foreach($bills as $key => $bill){
            $bills[$key]->display_name = $bill->vendor->display_name;
        }*/
        $data = $bills->toArray();
        $keys = array_column($data, $sortBy);
        ($orderBy == 'desc') ?
            array_multisort($keys, SORT_DESC, $data) :
            array_multisort($keys, SORT_ASC, $data);
        if ($view) {
//            return GetCustomPagination($data,$page,$view);
            return [
                'bills' => GetCustomPagination($data,$page,$view),
                'table_setting' => $tableSetting,
                'total_paid_bills' => $getBillsByTheirStatus['total_paid'],
                'total_paid_bills_amount' => $getBillsByTheirStatus['total_paid_amount'],
                'total_open_bills' => $getBillsByTheirStatus['total_open'],
                'total_open_bills_amount' => $getBillsByTheirStatus['total_open_amount'],
                'total_over_due_bills' => $getBillsByTheirStatus['total_over_due'],
                'total_over_due_bills_amount' => $getBillsByTheirStatus['total_over_due_amount'],
                'filter_preference' => $filterPreference,
                "show_onboard_screen" => $showOnboardScreen
                ];
        }else {
//            return $data;
            return [
                'bills' => $data,
                'table_setting' => $tableSetting,
                'total_paid_bills' => $getBillsByTheirStatus['total_paid'],
                'total_paid_bills_amount' => $getBillsByTheirStatus['total_paid_amount'],
                'total_open_bills' => $getBillsByTheirStatus['total_open'],
                'total_open_bills_amount' => $getBillsByTheirStatus['total_open_amount'],
                'total_over_due_bills' => $getBillsByTheirStatus['total_over_due'],
                'total_over_due_bills_amount' => $getBillsByTheirStatus['total_over_due_amount'],
                'filter_preference' => $filterPreference,
                "show_onboard_screen" => $showOnboardScreen
            ];
        }
    }

    /**
     * Returns purchase order bills
     *
     * @param integer $purchaseOrderId
     * @return mixed
     */
    public function getPurchaseOrderBills($purchaseOrderId)
    {
        if (!PurchaseOrder::where('id', $purchaseOrderId)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->exists()) {
            abort(422, "Invalid purchase order id.");
        }
        $purchaseOrderBillIds = BillItemDetail::where('purchase_order_id', $purchaseOrderId)
            ->get()
            ->pluck('bill_id')
            ->toArray();
        $bills =  Bill::whereIn('id', $purchaseOrderBillIds)
            ->with([
                'vendor' => function ($query) {
                    $query->select(['id', 'display_name', 'first_name', 'last_name', 'salutation', 'email']);
                },
                'currency'
            ])
            ->orderBy('created_at', 'DESC')
            ->get();
        if($bills){
           foreach($bills as $bill){
               $bill->display_name = ($bill->vendor) ? $bill->vendor->display_name : '';
           }
        }
        return $bills;
    }

    /**
     * Returns list of billable items
     *
     * @return mixed
     */
    private function getBillableItemList()
    {
        return Item::select('id', 'name', 'sku', 'unit', 'type', 'purchase_unit_price', 'images', 'is_active',
            'inventory_type', 'purchase_account_id', 'tax_id', 'organization_id', 'upc', 'mpn', 'ean', 'isbn')
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->where('is_active', 1)
            ->with(['tax', 'stocks' => function ($query) {
                $query->setEagerLoads(['warehouse' => function ($query) {
                    $query->setEagerLoads([]);
                }]);
            }])
            //->orderBy('name', 'asc')
            ->orderByRaw("CAST(name AS UNSIGNED), name asc")
            ->get();
    }

    /**
     * Return list of vendors needed for bill create
     *
     * @return mixed
     */
    private function getVendorList($vendorId = null)
    {
        if(!$vendorId) {
            return Contact::select('id', 'display_name', 'company_name', 'contact_type_id')
                ->where('organization_id', request()->get('_current_user')->current_organization_id)
                ->where('contact_type_id', 1) // for vendors
                ->where('is_active', 1)
                //->orderBy('display_name', 'asc')
                ->orderByRaw("CAST(display_name AS UNSIGNED), display_name ASC")
                ->get();
        }
        return Contact::select('id', 'display_name', 'company_name', 'contact_type_id')
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->where('id', $vendorId)
            //->orderBy('display_name', 'asc')
            ->orderByRaw("CAST(display_name AS UNSIGNED), display_name ASC")
            ->get();
    }

    /**
     * Returns list of organization warehouses
     *
     * @return mixed
     */
    private function getWarehouseList()
    {
        return Warehouse::select(DB::raw('(name) AS label'),'id', 'name', 'is_active')
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            //->orderBy('name', 'asc')
            ->orderByRaw("CAST(name AS UNSIGNED), name asc")
            ->get();
    }

    /**
     * Returns form data required for bill create
     *
     * @param $purchaseOrderId
     * @return array
     */
    public function getPurchaseOrderBillCreateData($purchaseOrderId)
    {
        $purchaseOrder = PurchaseOrder::where('id', $purchaseOrderId)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->first();
        if (!$purchaseOrder) {
            abort(404, 'Purchase order not found.');
        }
        if ($purchaseOrder->status == 'cancelled') {
            abort(422, 'Sorry you can not receive a purchase order which is cancelled.');
        }

        $data = [];
        $data['bill_no'] = $this->getNextBillNo();
        $data['order_no'] = $purchaseOrder->purchase_order_no;
        $data['order_date'] = $purchaseOrder->order_date;
        $data['purchase_order'] = $purchaseOrder;
        $data['vendor_id'] = $purchaseOrder->vendor_id;
        $data['vendors'] = $this->getVendorList($purchaseOrder->vendor_id);
        //$data['vendors'] = [];
        $data['base_currency'] = Currency::getOrganizationBaseCurrency();
        $data['taxes'] = $this->taxService->listByName();
        $data['expense_accounts'] = $this->accountService->getExpenseAccountForBill();
        $data['inventory_accounts'] = $this->accountService->getInventoryAccount();
        $data['warehouses'] = $this->getWarehouseList();
        $data['bill_details'] = array_values(PurchaseOrder::getPurchaseOrderItemListStat($purchaseOrderId)
            ->where('quantity_billable_without_received', '>', 0)->map(function ($item) {
                $item['stocks'] = Stock::where('item_id', $item['item_id'])
                    ->where('organization_id', request()->get('_current_user')->current_organization_id)
                    ->with(['warehouse' => function ($query) {
                        $query->setEagerLoads([]);
                    }])
                    ->get();
                return collect($item->toArray())
                    ->only([
                        'purchase_order_item_detail_id',
                        'item_id',
                        'item_name',
                        'item_sku',
                        'item_unit',
                        'item_images',
                        'item_type',
                        'item_upc',
                        'item_mpn',
                        'item_ean',
                        'item_isbn',
                        'item_inventory_type',
                        'purchase_order_item_unit_price',
                        'purchase_order_item_tax_id',
                        'purchase_order_item_account_id',
                        'purchase_order_item_warehouse_id',
                        'quantity_billable_without_received',
                        'stocks',
                        'extra_description',
                        'sort_order'
                    ])->all();
            })->toArray());
        $data['discount_type'] = $purchaseOrder->discount_type;
        $data['discount_transaction_level'] = $purchaseOrder->discount_transaction_level;
        $data['adjustment'] = $purchaseOrder->adjustment;
        //$data['billable_items'] = $this->getBillableItemList();
        $data['billable_items'] = [];
        if(!count($data['bill_details'])) {
            abort(422, "Nothing to bill, Check received items to billed");
        }
       $data['bill_preference'] = with(new PreferenceService())->getBillPreference();
       $data['stock_preference'] = with(new PreferenceService())->getStockPreference();
        return $data;
    }

    /**
     * Returns create data for creating independent bills
     *
     * @return array
     */
    public function getCreateData($contactId=null)
    {
        $data = [];
        $data['bill_no'] = Bill::getNextBillNo(request()->get('_current_user')->current_organization_id);
        $data['order_no'] = null;
        //$data['vendors'] = [];
        $data['vendors'] = ($contactId) ? $this->getVendorList($contactId) : [];
        //$data['billable_items'] = $this->getBillableItemList();
        $data['billable_items'] = [];
        return array_merge(
            $data,
            $this->getFromData()
        );
    }

    /**
     * Returns list of billable issued purchase orders for the specified vendor_id
     *
     * @param $vendorId
     * @return mixed
     */
    public function getBillableIssuedPurchaseOrders($vendorId)
    {
        if (!Contact::where('organization_id', request()->get('_current_user')->current_organization_id)
            ->where('id', $vendorId)
            ->where('contact_type_id', 1)
            ->exists()) {
            abort(422, 'Invalid vendor id.');
        }
        $currencySymbol = request()->get('_current_organization')->baseCurrency->symbol;
        $purchaseOrderItemList = PurchaseOrder::getBillAbleIssuedPurchaseOrdersItemListStat($vendorId)
            ->where('quantity_billable_without_received', '>', 0);
        $purchaseOrderIds = $purchaseOrderItemList->pluck('purchase_order_id');
        $purchaseOrders = PurchaseOrder::whereIn('id', $purchaseOrderIds)->orderBy('created_at', 'desc')->get();
        $purchaseOrderItemList = $purchaseOrderItemList->map(function ($item) {
            $item['stocks'] = Stock::where('item_id', $item['item_id'])
                ->where('organization_id', request()->get('_current_user')->current_organization_id)
                ->with(['warehouse' => function ($query) {
                    $query->setEagerLoads([]);
                }])
                ->get();
                return collect($item->toArray())
                    ->only([
                        'purchase_order_id',
                        'purchase_order_item_detail_id',
                        'item_id',
                        'item_name',
                        'item_sku',
                        'item_unit',
                        'item_images',
                        'item_type',
                        'item_inventory_type',
                        'purchase_order_item_unit_price',
                        'tax_id',
                        'account_id',
                        'purchase_order_item_warehouse_id',
                        'quantity_billable_without_received',
                        'stocks',
                        'tax',
                        'account',
                        'extra_description',
                        'sort_order'
                    ])->all();
            })->groupBy('purchase_order_id');
        foreach($purchaseOrders as $purchaseOrder) {
            $purchaseOrder['currency_symbol'] = $currencySymbol;
            $purchaseOrder['purchase_order_item_details'] = isset($purchaseOrderItemList[$purchaseOrder->id]) ?
                 $purchaseOrderItemList[$purchaseOrder->id] : [];
        }
        return $purchaseOrders;
    }

    /**
     * Returns bill item details
     *
     * @param integer $billId
     * @param $type
     * @return mixed
     */
    public function show($billId,$type = null)
    {
        $data['bill_info'] = Bill::where('id', $billId)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->with([
                'billItemDetails',
                'billItemDetails.item' => function ($query) {
                    $query->select(['id', 'name', 'unit', 'sku', 'images', 'type','inventory_type','upc', 'mpn', 'ean', 'isbn'
                        ,'tax_per_measurement', 'pack_quantity', 'volume_per_piece']);
                    $query->setEagerLoads(['stocks' => function ($query) {
                        $query->setEagerLoads(['warehouse' => function ($query) {
                            $query->setEagerLoads([]);
                        }]);
                    }]);
                }, 'billItemDetails.tax' => function ($query) {
                    $query->select(['id', 'name', 'rate', 'authority','type']);
                },
                'billItemDetails.warehouses' => function ($query) {
                    $query->select(['id','name','organization_id']);
                },
                'billItemDetails.account' => function ($query) {
                    $query->select(['id','title','organization_id']);
                },
                'vendor',
                'billCreatedBy' => function ($query) {
                    $query->select(['id', 'name', 'email']);
                }
            ])->first();
        if(!$data['bill_info']) {
            abort(422, "Bill not found.");
        }
        $data['bill_info']['vendor']->pending_bills = Bill::where('organization_id', request()->get('_current_user')->current_organization_id)
            ->where('vendor_id', $data['bill_info']['vendor']->id)
            ->whereNotIn('status', ['draft', 'void', 'paid'])
            ->count();
        $data['base_currency'] = Currency::getOrganizationBaseCurrency();
        $uniquePurchaseOrderIds = array_unique(array_filter($data['bill_info']['billItemDetails']->pluck('purchase_order_id')->toArray()));
        $data['bill_info']['purchase_orders'] = PurchaseOrder::select('id', 'purchase_order_no', 'is_active', 'status', 'order_date')
            ->whereIn('id', $uniquePurchaseOrderIds)
            ->get();
//        for books only
//        $data['bill_info']['attachments'] = Attachment::where([ 'model' => 'bill', 'subject_id' => $billId])->get();
        $data['warehouses'] = $this->getWarehouseList();
        //this check is applied to prevent getting attachments while cloning an item after instruction by PM
        if($type == 'clone'){
            $data['bill_info']['attachments'] = [];
        }else{
            $data['bill_info']['attachments'] = Attachment::getAttachments( request()->get('_current_user')->current_organization_id,$billId,'bill');
        }

        return $data;
    }

    /**
     * Pre processes the bill items and calculates total for bill store
     *
     * @param $data
     * @return array
     */
    private function preProcessFormData($data)
    {
        $purchaseOrderItemDetailUniqueIds = array_unique(array_filter(collect($data['items'])->pluck('purchase_order_item_detail_id')->toArray()));
        $purchaseOrderItemDetailListGroupedByPurchaseOrderItemDetailId =
            PurchaseOrderItemDetail::whereIn('id', $purchaseOrderItemDetailUniqueIds)->get()->groupBy('id')->toArray();
        $itemUniqueIds = array_unique(array_filter(collect($data['items'])->pluck('id')->toArray()));
        $itemListGroupedByItemId = Item::whereIn('id', $itemUniqueIds)->get()->groupBy('id')->toArray();
        $itemUniqueTaxIds = array_unique(array_filter(collect($data['items'])->pluck('tax_id')->toArray()));
        $taxListGroupedByTaxId = Tax::whereIn('id', $itemUniqueTaxIds)->get()->groupBy('id')->toArray();
        $taxGroupListGroupedByTaxId = TaxGroup::whereIn('id', $itemUniqueTaxIds)->get()->groupBy('id')->toArray();

        $billItems = [];
        $billSubtotal = 0;
        $billSubtotalWithTax = 0;

        foreach ($data['items'] as $billItem) {
            $temp = [];
            $temp['item_id'] = $billItem['id'];
            $temp['bill_item_detail_id'] = isset($billItem['bill_item_detail_id']) ? $billItem['bill_item_detail_id'] : null;
            $temp['purchase_order_id'] = isset($billItem['purchase_order_item_detail_id']) ?
                $purchaseOrderItemDetailListGroupedByPurchaseOrderItemDetailId[$billItem['purchase_order_item_detail_id']][0]['purchase_order_id'] : null;
            $temp['purchase_order_item_detail_id'] = isset($billItem['purchase_order_item_detail_id']) ?
                $billItem['purchase_order_item_detail_id'] : null;
            $temp['name'] = $itemListGroupedByItemId[$billItem['id']][0]['name'];
            $temp['account_id'] = $billItem['account_id'];
            // $temp['warehouse_id'] = Item::find($billItem['id'])->inventory_type == 'inventory' ? $billItem['warehouse_id'] : null;
            $temp['warehouse_id'] = $billItem['warehouse_id'];
            $temp['quantity'] = $billItem['quantity'];
            $temp['rate'] = $billItem['rate'];
            $temp['extra_description'] = isset($billItem['extra_description']) ? $billItem['extra_description'] : null;
            $temp['sort_order'] = isset($billItem['sort_order']) ? $billItem['sort_order'] : 0;
            $temp['tax_type'] = $billItem['tax_type'] ?? null;
            if(isset($billItem['tax_type']) && $billItem['tax_type'] == 'group'){
                $taxGroup = $this->taxGroup($billItem['tax_id'] , $billItem['quantity'] , $billItem['rate']);
                $temp['tax_id'] = isset($billItem['tax_id']) ? $billItem['tax_id'] : null;
                $temp['tax_name'] = isset($billItem['tax_id']) ? $taxGroupListGroupedByTaxId[$billItem['tax_id']][0]['name'] : null;
                $temp['tax_rate'] = isset($taxGroup['rate']) ? $taxGroup['rate'] :null;
                $temp['current_tax_type'] = isset($billItem['tax_id']) ? $taxListGroupedByTaxId[$billItem['tax_id']][0]['type'] : 'percentage';

                $getTaxAmount = isset($billItem['tax_id']) ? $this->getTaxAmount($temp['rate'],1,$temp['current_tax_type'],$temp['tax_rate'],
                    $itemListGroupedByItemId[$billItem['id']][0], $temp['quantity'],$billItem['tax_id'],1) : null;
                $temp['tax_amount'] = isset($billItem['tax_id']) ? $getTaxAmount['tax_amount'] : null;
            //  $temp['tax_amount'] = isset($billItem['tax_id']) ? ($billItem['rate'] * $billItem['quantity'] * $temp['tax_rate']) / 100 : null;
            }else{
                $temp['tax_id'] = isset($billItem['tax_id']) ? $billItem['tax_id'] : null;
                $temp['tax_name'] = isset($billItem['tax_id']) ? $taxListGroupedByTaxId[$billItem['tax_id']][0]['name'] : null;
                $temp['tax_rate'] = isset($billItem['tax_id']) ? $taxListGroupedByTaxId[$billItem['tax_id']][0]['rate'] : null;
                $temp['current_tax_type'] = isset($billItem['tax_id']) ? $taxListGroupedByTaxId[$billItem['tax_id']][0]['type'] : 'percentage';
                $getTaxAmount = isset($billItem['tax_id']) ? $this->getTaxAmount($temp['rate'],1,$temp['current_tax_type'],$temp['tax_rate'],
                    $itemListGroupedByItemId[$billItem['id']][0], $temp['quantity'],$billItem['tax_id'],1) : null;
                $temp['tax_amount'] = isset($billItem['tax_id']) ? $getTaxAmount['tax_amount'] : null;
            }
            $temp['amount_without_tax'] = $billItem['rate'] * $billItem['quantity'];
            $temp['amount'] = $temp['amount_without_tax'] + $temp['tax_amount'];

            $billItems[] = $temp;

            $billSubtotal += $temp['amount_without_tax'];
            $billSubtotalWithTax += $temp['amount'];
        }

        $discountType = isset($data['discount_type']) ? $data['discount_type'] : null;
        $discount = 0;

        switch ($discountType) {
            case 'amount':
                $discount = isset($data['discount_transaction_level']) ? $data['discount_transaction_level'] : 0;
                break;
            case 'percent':
                $discount = isset($data['discount_transaction_level']) ?
                    ($billSubtotal * $data['discount_transaction_level']) / 100 : 0;
                break;
        }

        $adjustment = isset($data['adjustment']) ? $data['adjustment'] : 0;
        $total = $billSubtotalWithTax - $discount + $adjustment;
        if ($total < 0) {
            abort(422, 'Total can not be negative');
        }

        return [
            'billItems' => $billItems,
            'total' => $total
        ];
    }

    /**
     * Bill store unreceived
     *
     * @param $data
     * @return mixed
     */
    public function billStoreUnreceived($data)
    {
        $organizationId = request()->_current_user->current_organization_id;
        $preProcessedData = $this->preProcessFormData($data);
        $billItems = $preProcessedData['billItems'];
        $billingAddress = ContactAddress::where('address_type', 'billing')->where('contact_id', $data['vendor_id'])->first();
        $total = $preProcessedData['total'];
        if(isset($data['total']) && formatNumber($data['total'],'price') != formatNumber($total,"price")){
            abort(403, "Total not equal");
        }
        $billItemDetails = [];
        $billNo = $data['bill_no'];
        if($billNo){
            $count = Bill::where(["bill_no" => $billNo, "organization_id" => $organizationId])->exists();
            if($count){
                // remove this rule, reason mentioned in https://seebizz.atlassian.net/browse/SIQ-5223
                $billNo = Bill::getNextBillNo($organizationId);
                //abort(422, 'Blocked due to some Illegal Operation');
            }
        }
        checkInventoryDate($organizationId, date('Y-m-d H:i:s', strtotime($data['bill_date'])), 'Bill' );
        $contact = null;
        if(isset($data['vendor_id']) && $data['vendor_id']) {
            $contact = Contact::where('id', $data['vendor_id'])
                ->where('is_active', 1)
                ->first();
        }
        if(!$contact){
            abort(422,'Cannot create a bill with an inactive supplier');
        }
        DB::beginTransaction();

        $this->billDetails = Bill::create([
            'bill_no' => $billNo,
            'order_no' => isset($data['order_no']) ? $data['order_no'] : null,
            'status' => isset($data['status']) ? $data['status'] : 'draft',
            'bill_date' => isset($data['bill_date']) ? $data['bill_date'] : "",
            'due_date' => isset($data['due_date']) ? $data['due_date'] : "",
            'adjustment' => (isset($data['adjustment'])) ? $data['adjustment'] : 0,
            'balance_due' => $total,
            'total' => $total,
            'discount_type' => isset($data['discount_type']) ? $data['discount_type'] : null,
            'discount_transaction_level' => isset($data['discount_transaction_level']) ? $data['discount_transaction_level'] : 0,
            'note' => isset($data['note']) ? $data['note'] : null,
            'terms_and_condition' => isset($data['terms_and_condition']) ? $data['terms_and_condition'] : null,
            'reference' => isset($data['reference']) ? $data['reference'] : null,
            'billing_address_id' => $billingAddress ? $billingAddress->id : null,
            'billing_address' => $billingAddress ? json_encode($billingAddress->toArray()) : null,
            'vendor_id' => $data['vendor_id'],
            'currency_id' => request()->get('_current_organization')->base_currency_id,
            'invoice_term_name' => isset($data['bill_terms']['name']) ? $data['bill_terms']['name'] : null,
            'invoice_term_value' => isset($data['bill_terms']['value']) ? $data['bill_terms']['value'] : null,
            'is_billed_from_receive' => 0,
            'is_active' => isset($data['is_active'])?$data['is_active'] : 1,
            // 'is_active' => 1,
            'created_by' => request()->get('_current_user')->id,
            'organization_id' => request()->get('_current_user')->current_organization_id,
            'platform_type' => config('app.platform_type'),
        ]);
        if($this->billDetails){
            $count = Bill::where(["bill_no" => $this->billDetails->bill_no, "organization_id" => $this->billDetails->organization_id])->count();
            if($count > 1){
                // remove this rule, reason mentioned in https://seebizz.atlassian.net/browse/SIQ-5223
                $this->billDetails->update(['bill_no' => Bill::getNextBillNo(request()->get('_current_user')->current_organization_id)]);
                //abort(422, 'Blocked due to some Illegal Operation');
            }
        }
        foreach ($billItems as $item) {
            $billItem = Item::where('id',$item['item_id'])->where('is_active',1)->first();
            if(!$billItem){
                abort(422,'Cannot create bill against an inactive product');
            }

            $this->checkItemTypeAndAccount($item['item_id'], $item['account_id'], request()->get('_current_user')->current_organization_id);
            $billItemDetails[] = BillItemDetail::create([
                'bill_id' => $this->billDetails->id,
                'purchase_order_id' => $item['purchase_order_id'],
                'purchase_order_item_detail_id' => $item['purchase_order_item_detail_id'],
                'item_id' => $item['item_id'],
                'item_name' => $item['name'],
                'quantity' => $item['quantity'],
                'rate' => $item['rate'],
                'amount' => $item['amount'],
                'tax_group_id' => $item['tax_type'] == 'group' ? $item['tax_id'] : null,
                'tax_id' => $item['tax_type'] != 'group' ? $item['tax_id'] : null,
                'tax_name' => $item['tax_name'],
                'tax_rate' => $item['tax_rate'],
                'account_id' => $item['account_id'],
                'warehouse_id' => $item['warehouse_id'],
                'extra_description' => $item['extra_description'],
                'sort_order' => isset($item['sort_order']) ? $item['sort_order']: 0,
                'is_active' => isset($item['is_active']) ? $item['is_active'] : 1,
                'created_by' => request()->get('_current_user')->id,
                'platform_type' => config('app.platform_type'),
                'organization_id' => request()->get('_current_user')->current_organization_id
            ]);
        }

        // $this->handleBillCreated($this->billDetails);
        //check bill is cloned and have attachments then store those attachments
        if(isset($data['is_cloned']) && $data['is_cloned'] == true) {
            if(!isset($data['cloned_id']) && $data['cloned_id'] == null){
                abort(403, "cloned id is required");
            }
            //this code is applied to prevent getting attachments while cloning an item after instruction by PM
            //storeClonedAttachments( $data['cloned_id'], $this->billDetails->id, 'bill', $organizationId, request()->get('_current_user')->id);
        }

        $purchaseOrderUniqueIds = array_unique(array_filter(collect($billItems)->pluck('purchase_order_id')->toArray()));
            //For Books Only
        foreach ($purchaseOrderUniqueIds as $purchaseOrderId) {
            BillReceive::create([
                'purchase_order_id' => $purchaseOrderId,
                'bill_id' => $this->billDetails->id,
                'receive_id' => null,
                'created_by' => request()->get('_current_user')->id,
                'organization_id' => request()->get('_current_user')->current_organization_id,
                'is_active' => 1,
                'platform_type' => config('app.platform_type'),

            ]);

        $this->purchaseOrderService->handlePurchaseOrderBillAndReceiveStatus($purchaseOrderId);
        }

        if(isset($data['profile_name']) && $data['profile_name'] != null){
            $nextRecurringBillDate = $this->nextRecurringBillDate($data['start_date'],$data['end_date'],$data['repeat_duration'])? : null;
            $recurringBill = [
                'profile_name' => isset($data['profile_name']) ? $data['profile_name'] : null,
                'repeat_duration' => isset($data['repeat_duration']) ? $data['repeat_duration'] : null,
                'start_date' => isset($data['start_date']) ? $data['start_date'] : null,
                'end_date' => isset($data['end_date']) ? $data['end_date'] : null,
                'recurring_bills' => isset($data['recurring_bills']) ? $data['recurring_bills'] : 1,
                'original_bills_id' => isset($data['original_bills_id']) ? $data['original_bills_id'] : null,
                'next_recurring_bills_date' => $nextRecurringBillDate,
                'recurring_status' => $nextRecurringBillDate != null ? 'active':'expired',
            ];
            $this->billDetails->update($recurringBill);
            $this->recurringlogActivity(
                $this->billDetails,
                'created',
                'Recurring Bill created for ' . Currency::find($this->billDetails->currency_id)->symbol .
                $this->billDetails->total . '.'
            );
        }
        if (!$purchaseOrderUniqueIds) {
            $this->logActivity(
                $this->billDetails,
                'created',
                'Bill created for ' . Currency::find($this->billDetails->currency_id)->symbol .
                $this->billDetails->total . '.'
            );
        }
        else{
            $purchaseOrderNumbersMappedWithBill = PurchaseOrder::whereIn('id', $purchaseOrderUniqueIds)
                ->orderBy('created_at', 'asc')
                ->pluck('purchase_order_no')
                ->toArray();

            $this->logActivity(
                $this->billDetails,
                'created',
                'Bill created for Purchase Order(s) ' . implode(', ', $purchaseOrderNumbersMappedWithBill) . '.'
            );
        }
        $this->handleJournalEntry($this->billDetails->id, $organizationId,$this->billDetails,
            $this->billDetails->vendor_id, request()->get('_current_user')->id,'store',$data['status']);
        DB::commit();
        return $this->billDetails;
    }

    /**
     * Returns data required to convert a receive to bill
     *
     * @param integer $receiveId
     * @return array
     */
    public function convertReceiveToBillCreateData($receiveId)
    {
        $data = [];
        $data['bill_no'] = Bill::getNextBillNo(request()->get('_current_user')->current_organization_id);
        $this->receiveDetails = Receive::where('id', $receiveId)
            ->with(['purchaseOrder'])
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->first();
        if (!$this->receiveDetails) {
            abort(404, "There are no receives registered by this id.");
        }
        $isReceiveAlreadyBilled = BillReceive::where('receive_id', $receiveId)
            ->whereNotNull('bill_id')
            ->exists();
        if ($isReceiveAlreadyBilled) {
            abort(422, "This receive has already been converted to bill");
        }
        $data['order_no'] = $this->receiveDetails->purchaseOrder->purchase_order_no;
        $data['purchase_order'] = $this->receiveDetails->purchaseOrder;
        $data['receive_date'] = $this->receiveDetails->receive_date;
        $data['purchase_order_details'] = PurchaseOrderItemDetail::where(['purchase_order_id'=>$this->receiveDetails->purchaseOrder->id])->orderBy('sort_order','asc')->get();
        $data['receive_items'] = ReceiveItemDetail::where('receive_item_details.receive_id', $receiveId)
            ->with(['purchase_order_item_detail', 'item'])->get();
        $warehouse = Warehouse::select('id', 'name', 'is_active')
            ->where(['organization_id' => request()->get('_current_user')->current_organization_id,
                'id' => $this->receiveDetails->purchaseOrder->warehouse_id])
            ->first();
        foreach($data['receive_items'] as $receive_item){
            $receive_item->purchase_order_item_warehouse_id = $this->receiveDetails->purchaseOrder->warehouse_id;
            $receive_item->warehouse = $warehouse;
        }

        $total = 0;
        $tax_amount = 0;
        foreach ($data['receive_items'] as $item){
            if($item->quantity > 0){
                $price = 0;
                $ind_tax = 0;
                //dd($data['purchase_order_details'],$data['receive_items']);
                foreach($data['purchase_order_details'] as $detail){
                    //var_dump($detail->item_id."--->".$item->item_id);
                    if($detail->item_id == $item->item_id && $detail->id == $item->purchase_order_item_detail_id){
                        $price = (float)($item->quantity * $detail->rate);
                        $ind_tax = (float)(($detail->tax_amount / $detail->quantity)*$item->quantity);
                    }
                }
                $total = (float) $total + $price;
                $tax_amount = (float) $tax_amount + $ind_tax;
            }
        }
        $data['total'] = $total;
        $data['tax_amount'] = $tax_amount;
        $data['adjustment'] = $this->receiveDetails->purchaseOrder->adjustment;
        $data['transactionDiscountType'] = $this->receiveDetails->purchaseOrder->discount_type;
        $data['transactionDiscount'] = $this->receiveDetails->purchaseOrder->discount_transaction_level;
       $data['bill_preference'] = with(new PreferenceService())->getBillPreference();
       $data['stock_preference'] = with(new PreferenceService())->getStockPreference();
        $baseCurrency = with(new OrganizationService())->getBaseCurrency(request()->get('_current_user')->current_organization_id);
        $data['currency'] = [
            'id' => $baseCurrency->id,
            'name' => $baseCurrency->name,
            'currency_code' => $baseCurrency->currency_code,
            'symbol' => $baseCurrency->symbol
        ];
        return $data;
    }

    /**
     * Convert purchase order receive to bill
     *
     * @param $data
     * @param integer $receiveId
     * @return mixed
     */
    public function purchaseOrderBillStoreReceived($data, $receiveId)
    {
        $receiveDetails = Receive::where('id', $receiveId)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->first();
        if (!$receiveDetails) {
            abort(404, "There are no receives registered by this id.");
        }
        $isReceiveAlreadyBilled = BillReceive::where('receive_id', $receiveId)
            ->whereNotNull('bill_id')
            ->exists();
        if ($isReceiveAlreadyBilled) {
            abort(422, "This receive has already been converted to bill");
        }
        $receiveItemDetails = ReceiveItemDetail::where('receive_id', $receiveId)->get();

        $purchaseOrder = PurchaseOrder::where('id', $receiveDetails->purchase_order_id)->first();

        $data['vendor_id'] = $purchaseOrder->vendor_id;

        foreach ($receiveItemDetails as $index => $receiveItem) {
            $purchaseOrderItem = PurchaseOrderItemDetail::where('id', $receiveItem->purchase_order_item_detail_id)->first();

            $data['items'][$index]['id'] = $receiveItem->item_id;
            $data['items'][$index]['purchase_order_id'] = $receiveItem->purchase_order_id;
            $data['items'][$index]['purchase_order_item_detail_id'] = $receiveItem->purchase_order_item_detail_id;
            $data['items'][$index]['account_id'] = $purchaseOrderItem->account_id;
            $data['items'][$index]['warehouse_id'] = $receiveDetails->warehouse_id;
            $data['items'][$index]['quantity'] = $receiveItem->quantity;
            $data['items'][$index]['rate'] = $purchaseOrderItem->rate;
            $data['items'][$index]['tax_id'] = $purchaseOrderItem->tax_id;
        }

        $preProcessedData = $this->preProcessFormData($data);
        $billItems = $preProcessedData['billItems'];
        $billingAddress = ContactAddress::where('address_type', 'billing')->where('contact_id', $purchaseOrder->vendor_id)->first();
        $total = $preProcessedData['total'];

        DB::beginTransaction();
        $this->billDetails = Bill::create([
            'bill_no' => $data['bill_no'],
            'order_no' => isset($data['order_no']) ? $data['order_no'] : null,
            'status' => 'draft',
            'bill_date' => $data['bill_date'],
            'due_date' => $data['due_date'],
            //'adjustment' => ($addAdjustmentAllowed) ? $data['adjustment'] : 0,
            'adjustment' => (isset($data['adjustment'])) ? $data['adjustment'] : 0,
            'balance_due' => $total,
            'total' => $total,
            'discount_type' => isset($data['discount_type']) ? $data['discount_type'] : null,
            'discount_transaction_level' => isset($data['discount_transaction_level']) ? $data['discount_transaction_level'] : 0,
            'note' => isset($data['note']) ? $data['note'] : null,
            'terms_and_condition' => isset($data['terms_and_condition']) ? $data['terms_and_condition'] : null,
            'reference' => isset($data['reference']) ? $data['reference'] : null,
            'billing_address_id' => $billingAddress ? $billingAddress->id : null,
            'billing_address' => $billingAddress ? json_encode($billingAddress->toArray()) : null,
            'vendor_id' => $purchaseOrder->vendor_id,
            'currency_id' => request()->get('_current_organization')->base_currency_id,
            'is_billed_from_receive' => 1,
            'is_active' => isset($data['is_active']) ? $data['is_active'] : 1,
            'created_by' => request()->get('_current_user')->id,
            'organization_id' => request()->get('_current_user')->current_organization_id,
            'platform_type' => config('app.platform_type'),
        ]);
        if($this->billDetails){
            $count = Bill::where(["bill_no" => $this->billDetails->bill_no, "organization_id" => $this->billDetails->organization_id])->count();
            if($count > 1){
                // remove this rule, reason mentioned in https://seebizz.atlassian.net/browse/SIQ-5223
                $this->billDetails->update(['bill_no' => Bill::getNextBillNo(request()->get('_current_user')->current_organization_id)]);
                //abort(422, 'Blocked due to some Illegal Operation');
            }
        }
        foreach ($billItems as $item) {
            BillItemDetail::create([
                'bill_id' => $this->billDetails->id,
                'purchase_order_id' => $item['purchase_order_id'],
                'purchase_order_item_detail_id' => $item['purchase_order_item_detail_id'],
                'item_id' => $item['item_id'],
                'item_name' => $item['name'],
                'quantity' => $item['quantity'],
                'rate' => $item['rate'],
                'amount' => $item['amount'],
                'tax_group_id' => $item['tax_type'] == 'group' ? $item['tax_id'] : null,
                'tax_id' => $item['tax_type'] != 'group' ? $item['tax_id'] : null,
                'tax_name' => $item['tax_name'],
                'tax_rate' => $item['tax_rate'],
                'account_id' => $item['account_id'],
                'warehouse_id' => $item['warehouse_id'],
                'extra_description' => $item['extra_description'],
                'sort_order' => isset($item['sort_order']) ? $item['sort_order']: 0,
                'is_active' => isset($item['is_active']) ? $item['is_active'] : 1,
                'created_by' => request()->get('_current_user')->id,
                'organization_id' => request()->get('_current_user')->current_organization_id
            ]);
        }

        BillReceive::where('receive_id', $receiveId)->update([
            'bill_id' => $this->billDetails->id
        ]);

        $this->logActivity(
            $this->billDetails,
            'created',
            'Bill created for ' . Currency::find($this->billDetails->currency_id)->symbol . $this->billDetails->total . '.'
        );

        DB::commit();

        return $this->billDetails;
    }

    /**
     * Returns data required for bill edit
     *
     * @param integer $billId
     * @return array
     */
    public function getEditData($billId)
    {

        $data = [];
        $data['bill_details'] = $this->show($billId);
        if($data['bill_details']['bill_info']->status != 'draft'){
            abort(422, 'Bills with '.$data['bill_details']['bill_info']->status .' status cannot be updated');
        }
        $data['base_currency'] = Currency::getOrganizationBaseCurrency();
        $data['taxes'] = $this->taxService->listByName();
        $data['expense_accounts'] = $this->accountService->getExpenseAccountForBill();
        $data['inventory_accounts'] = $this->accountService->getInventoryAccount();
//        $data['vendors'] = $this->getVendorList();
        $data['vendors'] = Contact::select('*')
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->where('contact_type_id', 1) // for vendors
            ->where('is_active', 1)
            ->where('id', $data['bill_details']['bill_info']['vendor_id'])
            ->get();
        $data['vendors'] = Contact::getPendingBills(  $data['vendors'], request()->get('_current_user')->current_organization_id);
        //$data['billable_items'] = $this->getBillableItemList();
        $data['billable_items'] = [];
        $data['billable_issued_purchase_orders'] =
            $this->getBillableIssuedPurchaseOrders($data['bill_details']['bill_info']['vendor']['id']);

       if($data['bill_details']['bill_info']->invoice_term_value != null){
           $data['bill_details']['bill_info']->invoice_term_id = with(new InvoiceTermService())->getInvoiceTermByNameAndValue(
            $data['bill_details']['bill_info']->invoice_term_name,
            $data['bill_details']['bill_info']->invoice_term_value,
            $data['bill_details']['bill_info']->organization_id
           );
       }else{
        $data['bill_details']['bill_info']->invoice_term_id = null;
       }
        return array_merge(
            $data,
            $this->getFromData()
        );
    }

    /**
     * Bill update
     *
     * @param $data
     * @param integer $billId
     */
    public function update($data, $billId)
    {
        $this->billDetails = Bill::where('id', $billId)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->first();
        if (!$this->billDetails) {
            abort(404, "There are no bills registered by this id.");
        }
        if($this->billDetails->status != 'draft'){
            abort(422, 'Only draft bills can be editable');
        }
        if (($this->billDetails->getOriginal('status') == 'paid' && $this->billDetails->total != 0) ||
            $this->billDetails->getOriginal('status') == 'partially paid') {
            abort(422, 'Bills with recorded payments can not be edited.');
        }
        if ($this->billDetails->getOriginal('status') == 'void') {
            abort(422, "You can not edit void bills.");
        }
        if ($this->billDetails->is_billed_from_receive) {
            abort(422, "You can not update a bill converted from receive.");
        }
        // if (BillReceive::where('bill_id', $billId)->whereNotNull('receive_id')->exists()) {
        //     abort(422, 'You can not edit a bill that has already been received.');
        // }
        $billTotalbeforeUpdate = $this->billDetails->total;
        $preProcessedData = $this->preProcessFormData($data);
        $billItems = $preProcessedData['billItems'];
        $billingAddress = ContactAddress::where('address_type', 'billing')->where('contact_id', $data['vendor_id'])->first();
        $total = $preProcessedData['total'];
        if(isset($data['total']) && $total != $data['total']){
            abort(403, "Total not equal");
        }

        $newBillStatus = 'draft';
        if (isset($data['status']) && $data['status'] == 'open' && $total == 0) {
            $newBillStatus = 'paid';
        }elseif(isset($data['status']) && $data['status'] == 'open'){
            $newBillStatus = 'open';
        }
        if ($this->billDetails->status == 'paid' && $total != 0) {
            $newBillStatus = 'open';
        }

//        $newBillStatus = $this->billDetails->getOriginal('status');
//        if ($this->billDetails->getOriginal('status') == 'open' && $total == 0) {
//            $newBillStatus = 'paid';
//        }
//        if ($this->billDetails->getOriginal('status') == 'paid' && $total != 0) {
//            $newBillStatus = 'open';
//        }
        checkInventoryDate( request()->get('_current_user')->current_organization_id, date('Y-m-d H:i:s', strtotime($data['bill_date'])), 'Bill' );
        DB::beginTransaction();
        $this->billDetails->update([
            'bill_no' => isset($data['bill_no']) ? $data['bill_no'] : "",
            'status' => $newBillStatus,
            'order_no' => isset($data['order_no']) ? $data['order_no'] : null,
            'bill_date' => isset($data['bill_date']) ? $data['bill_date'] : "",
            'due_date' => isset($data['due_date']) ? $data['due_date'] : "",
            //'adjustment' => ($addAdjustmentAllowed) ? $data['adjustment'] : 0,
            'adjustment' => (isset($data['adjustment'])) ? $data['adjustment'] : 0,
            'balance_due' => $total,
            'total' => $total,
            'discount_type' => isset($data['discount_type']) ? $data['discount_type'] : null,
            'discount_transaction_level' => isset($data['discount_transaction_level']) ? $data['discount_transaction_level'] : 0,
            'note' => isset($data['note']) ? $data['note'] : null,
            'terms_and_condition' => isset($data['terms_and_condition']) ? $data['terms_and_condition'] : null,
            'reference' => isset($data['reference']) ? $data['reference'] : null,
            'billing_address_id' => $billingAddress ? $billingAddress->id : null,
            'billing_address' => $billingAddress ? json_encode($billingAddress->toArray()) : null,
            'vendor_id' => $data['vendor_id'],
            'invoice_term_name' => isset($data['bill_terms']['name']) ? $data['bill_terms']['name'] : null,
            'invoice_term_value' => isset($data['bill_terms']['value']) ? $data['bill_terms']['value'] : null,
            'currency_id' => request()->get('_current_organization')->base_currency_id
        ]);
        $currentBillItemDetailId = array_unique(array_filter(collect($billItems)->pluck('bill_item_detail_id')->toArray()));
        $previousBillItemDetails = BillItemDetail::where('bill_id', $this->billDetails->id)->get()->pluck('id')->toArray();
        $billItemDetailIdsToBeDeleted = array_diff($previousBillItemDetails, $currentBillItemDetailId);
        foreach ($billItems as $item) {
            $this->checkItemTypeAndAccount($item['item_id'], $item['account_id'], request()->get('_current_user')->current_organization_id);
            if (isset($item['bill_item_detail_id'])) {
                BillItemDetail::find($item['bill_item_detail_id'])->update([
                    'bill_id' => $billId,
                    'purchase_order_id' => $item['purchase_order_id'],
                    'purchase_order_item_detail_id' => $item['purchase_order_item_detail_id'],
                    'item_id' => $item['item_id'],
                    'item_name' => $item['name'],
                    'quantity' => $item['quantity'],
                    'rate' => $item['rate'],
                    'amount' => $item['amount'],
                    'tax_group_id' => $item['tax_type'] == 'group' ? $item['tax_id'] : null,
                    'tax_id' => $item['tax_type'] != 'group' ? $item['tax_id'] : null,
                    'tax_name' => $item['tax_name'],
                    'tax_rate' => $item['tax_rate'],
                    'account_id' => $item['account_id'],
                    'warehouse_id' => $item['warehouse_id'],
                    'extra_description' => $item['extra_description'],
                    // 'sort_order' => isset($item['sort_order']) ? $item['sort_order'] : 0,
                    'is_active' => isset($item['is_active']) ? $item['is_active'] : 1,
                    'created_by' => request()->get('_current_user')->id,
                    'organization_id' => request()->get('_current_user')->current_organization_id
                ]);
                continue;
            }
            BillItemDetail::create([
                'bill_id' => $billId,
                'purchase_order_id' => $item['purchase_order_id'],
                'purchase_order_item_detail_id' => $item['purchase_order_item_detail_id'],
                'item_id' => $item['item_id'],
                'item_name' => $item['name'],
                'quantity' => $item['quantity'],
                'rate' => $item['rate'],
                'amount' => $item['amount'],
                'tax_group_id' => $item['tax_type'] == 'group' ? $item['tax_id'] : null,
                'tax_id' => $item['tax_type'] != 'group' ? $item['tax_id'] : null,
                'tax_name' => $item['tax_name'],
                'tax_rate' => $item['tax_rate'],
                'account_id' => $item['account_id'],
                'warehouse_id' => $item['warehouse_id'],
                'extra_description' => $item['extra_description'],
                // 'sort_order' => isset($item['sort_order']) ? $item['sort_order'] : 0,
                'is_active' => isset($item['is_active']) ? $item['is_active'] : 1,
                'created_by' => request()->get('_current_user')->id,
                'organization_id' => request()->get('_current_user')->current_organization_id
            ]);
        }
        $purchaseOrdersToBeUpdated = [];
        BillItemDetail::whereIn('id', $billItemDetailIdsToBeDeleted)->get()->each(function ($billItem) use (&$purchaseOrdersToBeUpdated) {
            $purchaseOrdersToBeUpdated[] = $billItem->purchase_order_id;
            $billItem->delete();
        });

        $purchaseOrdersToBeUpdated = array_unique(array_filter($purchaseOrdersToBeUpdated));

        foreach ($purchaseOrdersToBeUpdated as $purchaseOrderId) {
            $this->purchaseOrderService->handlePurchaseOrderBillAndReceiveStatus($purchaseOrderId);
        }
        foreach($billItems as $billItem){
            $purchaseOrdersToBeUpdated[] = $billItem['purchase_order_id'];
        }

        $previousPOIDS = collect($previousBillItemDetails)->pluck('purchase_order_id')->toArray();
        foreach ($previousPOIDS as $poId){
            if(!in_array($poId,$previousPOIDS)){
                $purchaseOrdersToBeUpdated[] = $poId;
            }
        }
 /*       $purchaseOrdersToBeUpdated = array_unique(array_filter(array_diff(collect($billItems)->pluck('purchase_order_id')->toArray(),
            $previousBillItemDetails->pluck('purchase_order_id')->toArray())));
         order was not convert into fully billed if one item had mor quantities and bill those full quantities.
         if bill is created from purchase order
         SIQ-5145
         foreach ($purchaseOrdersToBeUpdated as $purchaseOrderId) {
             $billReceive = BillReceive::where(['purchase_order_id' => $purchaseOrderId,
                 'bill_id' => $this->billDetails->id])->first();
             if(!$billReceive && $purchaseOrderId){
                 BillReceive::create([
                     'purchase_order_id' => $purchaseOrderId,
                     'bill_id' => $this->billDetails->id,
                     'receive_id' => null,
                     'created_by' => request()->get('_current_user')->id,
                     'organization_id' => request()->get('_current_user')->current_organization_id,
                     'is_active' => 1
                 ]);
             }
             if($purchaseOrderId){
                 $this->purchaseOrderService->handlePurchaseOrderBillAndReceiveStatus($purchaseOrderId);
             }
         }*/

        $this->handleJournalEntry($billId, request()->get('_current_user')->current_organization_id,
            $this->billDetails, $this->billDetails->vendor_id, request()->get('_current_user')->id,'update',$newBillStatus);


        if (empty($purchaseOrdersToBeUpdated) && $this->billDetails->recurring_bill == 0) {

            if ($billTotalbeforeUpdate == $this->billDetails->total) {
                $this->logActivity(
                    $this->billDetails,
                    'updated',
                    'Bill updated.'
                );
                DB::commit();
                return $this->billDetails;
            }
            $this->logActivity(
                $this->billDetails,
                'updated',
                'Bill updated from ' . Currency::find($this->billDetails->currency_id)->symbol .
                $billTotalbeforeUpdate .
                ' to ' .
                Currency::find($this->billDetails->currency_id)->symbol . $this->billDetails->total . '.'
            );
            DB::commit();
            return $this->billDetails;
        }
        $purchaseOrderIdsToBeMappedWithBill = array_unique(array_filter(collect($billItems)->pluck('purchase_order_id')->toArray()));
        $purchaseOrderNumbersMappedWithBill = PurchaseOrder::whereIn('id', $purchaseOrderIdsToBeMappedWithBill)
            ->orderBy('created_at', 'asc')
            ->pluck('purchase_order_no')
            ->toArray();
        if(!isset($data['profile_name']) || $data['profile_name'] == null){
            $this->logActivity(
                $this->billDetails,
                'updated',
                'Bill is mapped with Purchase Order(s) ' . implode(', ', $purchaseOrderNumbersMappedWithBill) . '.'
            );
        }
        DB::commit();
        return $this->billDetails;
    }

    /**
     * Deletes bill
     *
     * @param integer $billId
     */
    public function destroy($billId)
    {
        $this->billDetails = Bill::where('id', $billId)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->first();
        if (!$this->billDetails) {
            abort(404, "Bill not found");
        }
        if(config('constants.IMS_DATA_EDIT') == false) {
            if ($this->billDetails->platform_type == 'ims') {
                abort(403, "you cannot Delete IMS Bills");
            }
        }
        if ($this->billDetails->status != 'draft' ){
            abort(422, 'Only draft bills can be deleted');
        }
        if (($this->billDetails->getOriginal('status') == 'paid' && $this->billDetails->total != 0) ||
            $this->billDetails->getOriginal('status') == 'partially paid') {
            abort(422, 'Bills with recorded payments can not be deleted');
        }

        DB::beginTransaction();
        $this->handleJournalEntry($billId,request()->get('_current_user')->current_organization_id,null,null,null,'delete',null);
        $this->billDetails->delete();
        $billItemDetails = BillItemDetail::where('bill_id', $billId)->get();
        $billItemDetails->each(function ($billItem) {
            $billItem->delete();
        });
        $billReceiveInfos = BillReceive::where('bill_id', $billId)->get();
        foreach ($billReceiveInfos as $billReceiveInfo) {
            if ($billReceiveInfo->receive_id) {
                $billReceiveInfo->update([
                    'bill_id' => null
                ]);
                $receive = Receive::where('id', $billReceiveInfo->receive_id)->first();
                if ($receive->is_received_from_bill) {
                    if (!BillReceive::where('receive_id', $receive->id)->whereNotNull('bill_id')->exists()) {
                        $receive->update([
                            'is_received_from_bill' => 0
                        ]);
                    }
                }
            }
            if ($billReceiveInfo->receive_id == null) {
                $billReceiveInfo->delete();
            }
        }
        $purchaseOrderUniqueIds = array_unique(array_filter(collect($billItemDetails)->pluck('purchase_order_id')->toArray()));
        foreach ($purchaseOrderUniqueIds as $purchaseOrderId) {
            $this->purchaseOrderService->handlePurchaseOrderBillAndReceiveStatus($purchaseOrderId);
        }

        DB::commit();
    }

    /**
     * Bill bulk delete
     *
     * @param array $ids
     * @return array
     */
    public function bulkDestroy($ids)
    {
        DB::beginTransaction();
        $count = 0;
        foreach ($ids as $id) {
            $this->billDetails = Bill::where('id', $id)
                ->where('organization_id', request()->get('_current_user')->current_organization_id)
                ->WhereJsonContains('platform_type',config('app.platformtype_name'))
                ->first();

            if(!$this->billDetails){
                continue;
            }else{
                if($this->billDetails->status != 'draft'){
                    continue;
                }
                if (
                    // commented because in books we can save bill with 0 amount 22-january-2024
//                    ($this->billDetails->getOriginal('status') != 'paid' && $this->billDetails->total > 0) &&
                    ($this->billDetails->getOriginal('status') != 'paid' && $this->billDetails->total > 0) &&
                    $this->billDetails->getOriginal('status') != 'partially paid'
                ) {
                    $this->billDetails->delete();
                    $this->handleJournalEntry($id,request()->get('_current_user')->current_organization_id,null,null,null,'delete',null);
                    $billItemDetails = BillItemDetail::where('bill_id', $id)->get();
                    $billItemDetails->each(function ($billItem) {
                        $billItem->delete();
                    });
                    $billReceiveInfos = BillReceive::where('bill_id', $id)->get();
                    foreach ($billReceiveInfos as $billReceiveInfo) {
                        if ($billReceiveInfo->receive_id) {
                            $billReceiveInfo->update([
                                'bill_id' => null
                            ]);
                            $receive = Receive::where('id', $billReceiveInfo->receive_id)->first();
                            if ($receive->is_received_from_bill) {
                                if (!BillReceive::where('receive_id', $receive->id)->whereNotNull('bill_id')->exists()) {
                                    $receive->update([
                                        'is_received_from_bill' => 0
                                    ]);
                                }
                            }
                        }
                        if ($billReceiveInfo->receive_id == null) {
                            $billReceiveInfo->delete();
                        }
                    }
                    $purchaseOrderUniqueIds = array_unique(array_filter(collect($billItemDetails)->pluck('purchase_order_id')->toArray()));
                    foreach ($purchaseOrderUniqueIds as $purchaseOrderId) {
                        $this->purchaseOrderService->handlePurchaseOrderBillAndReceiveStatus($purchaseOrderId);
                    }
                    $count++;
                }
            }
        }
        DB::commit();
        if ($count == 0) {
            abort(400, 'Cannot delete Bills that have payment records.');
        }
        if (count($ids) != $count) {
            return ['message' => 'Selected Bill(s) deleted successfully that have no payment records. Could not delete the rest. IMS bills cannot be deleted'];
        }
        return ['message' => 'Selected Bill(s) deleted successfully'];
    }

    /**
     * Returns bill details
     *
     * @param integer $billId
     * @param string $type
     * @return mixed
     */
    public function pdf($billId, $type)
    {
        $bill = Bill::where('id', $billId)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->with([
                'vendor' => function ($query) {
                    $query->select('id', 'company_name','display_name', 'work_phone', 'work_phone_secondary', 'mobile', 'mobile_secondary')
                        ->setEagerLoads([
                            'contactAddresses' => function ($query) {
                                $query->where('address_type', 'billing')->orWhere('address_type', 'shipping');
                            }
                        ]);
                },
                'billItemDetails',
                'billItemDetails.item' => function ($query) {
                    $query->select(['id', 'name', 'unit', 'sku', 'images', 'type','inventory_type']);
                    $query->setEagerLoads(['stocks' => function ($query) {
                        $query->setEagerLoads(['warehouse' => function ($query) {
                            $query->setEagerLoads([]);
                        }]);
                    }]);
                }, 'billItemDetails.tax' => function ($query) {
                    $query->select(['id', 'name', 'rate', 'authority']);
                },
                'organization',
                'billCreatedBy' => function ($query) {
                    $query->select(['id', 'name', 'email']);
                }
            ])
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();
        if (!$bill) {
            abort(404, 'Bill ID not found');
        };

        $transactionDiscount = 0;

        if($bill->discount_type !== null){
            foreach($bill->billItemDetails as $detail){
                $itemDiscount = 0;
                switch($bill->discount_type){
                    case 'amount':
                        $itemDiscount = isset($bill->discount_transaction_level) ? $bill->discount_transaction_level : 0;
                        break;
                    case 'percent':
                        $itemDiscount = isset($bill->discount_transaction_level) ? (($detail->quantity * $detail->rate * $bill->discount_transaction_level) / 100) : 0;
                        break;
                }
                $transactionDiscount += $itemDiscount;
            }
        }
        $bill->symbol = $bill->organization->getCurrency->symbol;
        foreach($bill->billItemDetails as $detail){
            if($detail->warehouse_id){
                foreach($detail->item->stocks as $stock){
                    if($detail->warehouse_id == $stock->warehouse_id){
                        $detail->warehouse_name = $stock->warehouse->name;
                    }
                }
                if(!isset($detail->warehouse_name)){
                  $warehouse = Warehouse::where('warehouses.id', $detail->warehouse_id)->first();
                  $detail->warehouse_name = $warehouse->name;
                }
            } else {
                $detail->warehouse_name = 'No warehouse';
            }
        }

        if($type == 'pdf'){
            return \PDF::loadView('new-pdf.bill-pdf', [
                'bill' => $bill->toArray(),
                'discount' => $transactionDiscount
            ])->download('Bill-Pdf');
        }else {
            return [
                'body' => view('new-pdf.bill-pdf')
                    ->with(['bill' => $bill->toArray(), 'discount' => $transactionDiscount])->render()
            ];
        }
    }

    public function pdfMobile($billId)
    {
        $bill = Bill::where('id', $billId)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->with([
                'vendor' => function ($query) {
                    $query->select('id', 'company_name','display_name', 'work_phone', 'work_phone_secondary', 'mobile', 'mobile_secondary')
                        ->setEagerLoads([
                            'contactAddresses' => function ($query) {
                                $query->where('address_type', 'billing')->orWhere('address_type', 'shipping');
                            }
                        ]);
                },
                'billItemDetails',
                'billItemDetails.item' => function ($query) {
                    $query->select(['id', 'name', 'unit', 'sku', 'images', 'type','inventory_type']);
                    $query->setEagerLoads(['stocks' => function ($query) {
                        $query->setEagerLoads(['warehouse' => function ($query) {
                            $query->setEagerLoads([]);
                        }]);
                    }]);
                }, 'billItemDetails.tax' => function ($query) {
                    $query->select(['id', 'name', 'rate', 'authority']);
                },
                'organization',
                'billCreatedBy' => function ($query) {
                    $query->select(['id', 'name', 'email']);
                }
            ])
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();
        if (!$bill) {
            abort(404, 'Bill ID not found');
        };

        $transactionDiscount = 0;

        if($bill->discount_type !== null){
            foreach($bill->billItemDetails as $detail){
                $itemDiscount = 0;
                switch($bill->discount_type){
                    case 'amount':
                        $itemDiscount = isset($bill->discount_transaction_level) ? $bill->discount_transaction_level : 0;
                        break;
                    case 'percent':
                        $itemDiscount = isset($bill->discount_transaction_level) ? (($detail->quantity * $detail->rate * $bill->discount_transaction_level) / 100) : 0;
                        break;
                }
                $transactionDiscount += $itemDiscount;
            }
        }
        $bill->symbol = $bill->organization->getCurrency->symbol;
        foreach($bill->billItemDetails as $detail){
            if($detail->warehouse_id){
                foreach($detail->item->stocks as $stock){
                    if($detail->warehouse_id == $stock->warehouse_id){
                        $detail->warehouse_name = $stock->warehouse->name;
                    }
                }
                if(!isset($detail->warehouse_name)){
                    $warehouse = Warehouse::where('warehouses.id', $detail->warehouse_id)->first();
                    $detail->warehouse_name = $warehouse->name;
                }
            } else {
                $detail->warehouse_name = 'No warehouse';
            }
        }

            $pdf = \PDF::loadView('new-pdf.bill-pdf', [
                'bill' => $bill->toArray(),
                'discount' => $transactionDiscount
            ]);


        $img_name = imagickConversion($pdf,$bill['bill_no']);
        return $img_name;
    }
    /**
     * Imagic Jpg Folder Delete Function
     *
     * @param integer $id
     * @param string $folderdate
     * @return mixed
     */
    public function pdfMobileDelete($id, $folderdate)
    {
        $bill = Bill::where('id', $id)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->with([
                'vendor' => function ($query) {
                    $query->select('id', 'company_name','display_name', 'work_phone', 'work_phone_secondary', 'mobile', 'mobile_secondary')
                        ->setEagerLoads([
                            'contactAddresses' => function ($query) {
                                $query->where('address_type', 'billing')->orWhere('address_type', 'shipping');
                            }
                        ]);
                },
                'billItemDetails',
                'billItemDetails.item' => function ($query) {
                    $query->select(['id', 'name', 'unit', 'sku', 'images', 'type','inventory_type']);
                    $query->setEagerLoads(['stocks' => function ($query) {
                        $query->setEagerLoads(['warehouse' => function ($query) {
                            $query->setEagerLoads([]);
                        }]);
                    }]);
                }, 'billItemDetails.tax' => function ($query) {
                    $query->select(['id', 'name', 'rate', 'authority']);
                },
                'organization',
                'billCreatedBy' => function ($query) {
                    $query->select(['id', 'name', 'email']);
                }
            ])
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();
        if (!$bill) {
            abort(404, 'Bill ID not found');
        };

        $user_id = request()->_current_user->id;
        $date = $folderdate;

        $printFolderName = $bill['bill_no'].'_'.$user_id."_".$date;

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
     * Changes bill status to open and makes necessary stock adjustments
     *
     * @param $billId
     */
    public function markAsOpen($billId)
    {
        $billItems = [];
        DB::beginTransaction();
        $bill = Bill::where('id', $billId)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->first();

        $billStatus = ($bill->total == 0) ? 'paid' : 'open';
        if (!$bill) {
            abort(404, "Bill not found.");
        }
        if ($bill->getOriginal('status') != 'draft') {
            abort(422, "Only draft bills can be marked as open.");
        }
        $bill->update([
            'status' => $bill->total == 0 ? 'paid' : 'open'
        ]);
      /*$bill->update([
        'status' => 'open'
      ]);*/

      $billItemDetails = BillItemDetail::where('bill_id', $billId)
          ->with(['item', 'purchaseOrderItemDetail'])
          ->where('organization_id', request()->get('_current_user')->current_organization_id)
          ->get();

      foreach ($billItemDetails as $billItem) {
          $billItems[] = $billItem ;
          if ($billItem->item->inventory_type != 'inventory') {
              continue;
          }
          if (isset($billItem->purchaseOrderItemDetail->purchaseOrder->type) &&
              $billItem->purchaseOrderItemDetail->purchaseOrder->type == 'dropship') {
              continue;
          }
          if (!StockService::doesStockExist($billItem->item_id, $billItem->warehouse_id)) {
              StockService::createEmptyStock($billItem->item_id, $billItem->warehouse_id);
          }
          StockService::updateStockQuantity(
              $billItem->item_id,
              $billItem->warehouse_id,
              'increment',
              'accounting',
              $billItem->quantity
          );
          if (!$billItem->purchase_order_item_detail_id) {
              StockService::updateStockQuantity(
                  $billItem->item_id,
                  $billItem->warehouse_id,
                  'increment',
                  'physical',
                  $billItem->quantity
              );
          }
      }

      $this->logActivity(
          $bill,
          'updated',
          'Bill marked as open.'
      );

        $this->handleJournalEntry($billId, request()->get('_current_user')->current_organization_id,$bill,
            $bill->vendor_id, request()->get('_current_user')->id,'store',$billStatus);
      DB::commit();
  }

  /**
   * Changes bill status to void and makes necessary stock adjustments
   *
   * @param $billId
   */
    public function markAsVoid($billId)
    {
        DB::beginTransaction();
        $bill = Bill::where('id', $billId)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->first();

        if (!$bill) {
            abort(404, "Bill not found.");
        }
        if ($bill->getOriginal('status') == 'void') {
            abort(422, "The bill has already been marked as void.");
        }
        if ($bill->getOriginal('status') == 'paid' || $bill->getOriginal('status') == 'partially paid') {
            abort(422, "Cannot mark paid or partially paid bills as void.");
        }
        if ($bill->getOriginal('status') == 'draft') {
            $bill->update([
                'status' => 'void'
            ]);
        }
        if ($bill->getOriginal('status') == 'open') {
            $bill->update([
                'status' => 'void'
            ]);

            $billItemDetails = BillItemDetail::where('bill_id', $billId)
                ->with(['item', 'purchaseOrderItemDetail'])
                ->where('organization_id', request()->get('_current_user')->current_organization_id)
                ->get();

            foreach ($billItemDetails as $billItem) {
                if ($billItem->item->inventory_type != 'inventory') {
                    continue;
                }
                if (isset($billItem->purchaseOrderItemDetail->purchaseOrder->type) &&
                    $billItem->purchaseOrderItemDetail->purchaseOrder->type == 'dropship') {
                    continue;
                }
                StockService::updateStockQuantity(
                    $billItem->item_id,
                    $billItem->warehouse_id,
                    'decrement',
                    'accounting',
                    $billItem->quantity
                );
                if (!$billItem->purchase_order_item_detail_id) {
                    StockService::updateStockQuantity(
                        $billItem->item_id,
                        $billItem->warehouse_id,
                        'decrement',
                        'physical',
                        $billItem->quantity
                    );
                    // decrement stock on other platforms from here in case of direct bill and bill is void state
                }
            }
        }
        $this->logActivity(
            $bill,
            'updated',
            'Bill marked as void.'
        );

        DB::commit();
    }

    /**
     * Converts void bill to draft
     *
     * @param $billId
     */
    public function convertToDraft($billId)
    {
        $bill = Bill::where('id', $billId)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->first();
        if (!$bill) {
            abort(404, "Bill not found.");
        }
        if ($bill->getOriginal('status') != 'void') {
            abort(422, "Only void bills can be converted to draft.");
        }
        $bill->update([
            'status' => 'draft'
        ]);
        $this->logActivity(
            $bill,
            'updated',
            'Bill converted to draft.'
        );
    }

    /**
     * Logs the activity of bill
     *
     * @param Bill $bill
     * @param $type
     * @param $description
     */
    public function logActivity(Bill $bill, $type, $description)
    {
        $title = "Bill " . $type;
        $subject_id = $bill->id;
        $subject = 'bill';
        $model_name = "Bill";
        $model_key = $bill->vendor_id;
        $this->activityLogService->store($title,$type,$subject_id,$subject,$description,$model_name, $model_key);
    }

     /**
     * Logs the activity of recurring bill
     *
     * @param Bill $bill
     * @param $type
     * @param $description
     */
    public function recurringlogActivity(Bill $bill, $type, $description)
    {
        $title = "Recurring Bill " . $type;
        $subject_id = $bill->id;
        $subject = 'recurring_bill';
        $model_name = "Bill";
        $model_key = $bill->vendor_id;
        $this->activityLogService->store($title,$type,$subject_id,$subject,$description,$model_name, $model_key);
    }
    /**
     * Handles bill create event
     *
     * @param $bill
     */
    public function handleBillCreated(Bill $bill)
    {
        PurchaseOrder::whereIn('id', array_filter(BillItemDetail::where('bill_id', $bill->id)->pluck('purchase_order_id')->toArray()))
            ->get()->each(function ($purchaseOrder) {
                $purchaseOrder->update([
                    'status' => 'issued'
                ]);
            });
    }

    /**
     * Handles bill item detail created event
     *
     * @param $billItemDetail
     */
    public function handleBillItemDetailCreated(BillItemDetail $billItemDetail)
    {
        if ($billItemDetail->purchase_order_item_detail_id) {
            $purchaseOrderItemDetail = PurchaseOrderItemDetail::where('id', $billItemDetail->purchase_order_item_detail_id)
                ->where('organization_id', request()->get('_current_user')->current_organization_id)
                ->first();
            $purchaseOrderItemDetail->update([
                'billed_quantity' => $purchaseOrderItemDetail->billed_quantity + $billItemDetail->quantity
            ]);
        }
        if ($billItemDetail->item->inventory_type != 'inventory') {
            return;
        }
        $bill = Bill::where('id', $billItemDetail->bill_id)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->first();
        if ($bill->getOriginal('status') == 'open'|| ($bill->getOriginal('status') == 'paid' && $bill->total == 0)) {
            if (!StockService::doesStockExist($billItemDetail->item_id, $billItemDetail->warehouse_id)) {
                StockService::createEmptyStock($billItemDetail->item_id, $billItemDetail->warehouse_id);
            }
            StockService::updateStockQuantity(
                $billItemDetail->item_id,
                $billItemDetail->warehouse_id,
                'increment',
                'accounting',
                $billItemDetail->quantity
            );
            if (!isset($billItemDetail->purchase_order_item_detail_id)) {
                StockService::updateStockQuantity(
                    $billItemDetail->item_id,
                    $billItemDetail->warehouse_id,
                    'increment',
                    'physical',
                    $billItemDetail->quantity
                );
            }
        }
    }

    /**
     * Handles the bill item detail updating event
     *
     * @param $billItemDetail
     */
    public function handleBillItemDetailUpdating(BillItemDetail $billItemDetail)
    {
        $previousBillItemDetail = BillItemDetail::where('id', $billItemDetail->id)->first();
        if ($billItemDetail->purchase_order_item_detail_id) {
            $purchaseOrderItemDetail = PurchaseOrderItemDetail::where('id', $billItemDetail->purchase_order_item_detail_id)
                ->where('organization_id', request()->get('_current_user')->current_organization_id)
                ->first();
            if (($billItemDetail->quantity - $previousBillItemDetail->quantity) != 0) {
                $purchaseOrderItemDetail->update([
                    'billed_quantity' => $purchaseOrderItemDetail->billed_quantity + ($billItemDetail->quantity - $previousBillItemDetail->quantity)
                ]);
            }
        }
        if (isset($billItemDetail->item->inventory_type) && $billItemDetail->item->inventory_type != 'inventory') {
            return;
        }
        $bill = Bill::where('id', $billItemDetail->bill_id)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->first();
        if ($bill->getOriginal('status') == 'open' || ($bill->getOriginal('status') == 'paid' && $bill->total == 0)) {
            if (!StockService::doesStockExist($billItemDetail->item_id, $billItemDetail->warehouse_id)) {
                StockService::createEmptyStock($billItemDetail->item_id, $billItemDetail->warehouse_id);
            }
            StockService::updateStockQuantity(
                $billItemDetail->item_id,
                $billItemDetail->warehouse_id,
                'increment',
                'accounting',
                ($billItemDetail->quantity - $previousBillItemDetail->quantity)
            );
            if (!$billItemDetail->purchase_order_item_detail_id) {
                StockService::updateStockQuantity(
                    $billItemDetail->item_id,
                    $billItemDetail->warehouse_id,
                    'increment',
                    'physical',
                    ($billItemDetail->quantity - $previousBillItemDetail->quantity)
                );
            }
        }
    }

    /**
     * Handles bill item detail deleted event
     *
     * @param $billItemDetail
     */
    public function handleBillItemDetailDeleted(BillItemDetail $billItemDetail)
    {
        if ($billItemDetail->purchase_order_item_detail_id) {
            $purchaseOrderItemDetail = PurchaseOrderItemDetail::where('id', $billItemDetail->purchase_order_item_detail_id)
                ->where('organization_id', request()->get('_current_user')->current_organization_id)
                ->first();
            $purchaseOrderItemDetail->update([
                'billed_quantity' => $purchaseOrderItemDetail->billed_quantity - $billItemDetail->quantity
            ]);
        }
        if ($billItemDetail->item->inventory_type != 'inventory') {
            return;
        }
        if (isset($billItemDetail->purchaseOrderItemDetail->purchaseOrder->type) &&
            $billItemDetail->purchaseOrderItemDetail->purchaseOrder->type == 'dropship') {
            return;
        }
        $bill = Bill::withTrashed()
            ->where('id', $billItemDetail->bill_id)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->first();
        if ($bill->getOriginal('status') == 'open' || ($bill->getOriginal('status') == 'paid' && $bill->total == 0)) {
            if (!StockService::doesStockExist($billItemDetail->item_id, $billItemDetail->warehouse_id)) {
                StockService::createEmptyStock($billItemDetail->item_id, $billItemDetail->warehouse_id);
            }
            StockService::updateStockQuantity(
                $billItemDetail->item_id,
                $billItemDetail->warehouse_id,
                'decrement',
                'accounting',
                $billItemDetail->quantity
            );
            if (!isset($billItemDetail->purchase_order_item_detail_id)) {
                StockService::updateStockQuantity(
                    $billItemDetail->item_id,
                    $billItemDetail->warehouse_id,
                    'decrement',
                    'physical',
                    $billItemDetail->quantity
                );
            }
        }
    }

    /**
     * Activity log for bill
     *
     * @param $billId
     * @param $sortBy
     * @param $orderBy
     * @return array
     */
    public function billActivityLogById($billId, $sortBy,$orderBy)
    {
        if (!Bill::find($billId)) {
            abort(422, 'Bill not found.');
        }
        $orgId = request()->get('_current_organization')->id;
        $timeZoneOffset = request()->get('_current_organization')->time_zone_offset;
        $billActivities = ActivityLog::select('activity_logs.*')
            ->selectRaw("STR_TO_DATE(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'), '%Y-%m-%d') as date")
            ->selectRaw("DATE_FORMAT(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'),'%h:%i %p') as time")
            ->where('subject_id', $billId)
            ->where('organization_id', $orgId)
            ->where('subject', 'bill')->get();
        $paymentRecordIdsForBill = BillPaymentRecord::withTrashed()
            ->where('bill_id', $billId)
            ->where('organization_id', $orgId)
            ->pluck('id')
            ->toArray();
        $billPaymentActivities = ActivityLog::select('activity_logs.*')
            ->selectRaw("STR_TO_DATE(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'), '%Y-%m-%d') as date")
            ->selectRaw("DATE_FORMAT(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'),'%h:%i %p') as time")
            ->where('subject', 'bill payment record')
            ->where('organization_id', $orgId)
            ->whereIn('subject_id', $paymentRecordIdsForBill)
            ->get();
        $billActivitiesWithBillPaymentActivities = $billActivities->merge($billPaymentActivities);
        foreach($billActivitiesWithBillPaymentActivities as $key => $index){
            $user = with(new RoleService())->currentUserRoles($index->creator_id);
            $roleName = isset($user->name)?$user->name : null;
            $billActivitiesWithBillPaymentActivities[$key]['creator_role'] = ($roleName && $roleName == 'Super Admin') ? 'Admin' : $roleName;
        }
        return

            ($orderBy == 'desc') ? array_values($billActivitiesWithBillPaymentActivities->sortByDesc($sortBy)->all())
                : array_values($billActivitiesWithBillPaymentActivities->sortBy($sortBy)->all());

    }

    /**
     * Get contacts for drop-down
     *
     * @param string $module
     * @param integer $view
     * @param integer $page
     * @param integer $search
     * @param integer $contactId
     * @return mixed
     */
    public function getDropDownContacts($module,$view,$page,$search,$contactId){
        $orgId = request()->_current_user->current_organization_id;
        $contacts = $this->getContacts($view,$search,$contactId,1,$orgId,$module);
        $contacts = Contact::getPendingBills($contacts, $orgId);
        return $contacts;
    }

    /**
     * Get items for drop-down
     *
     * @param integer $view
     * @param integer $page
     * @param integer $search
     * @param string $itemIds
     * @return mixed
     */
    public function getDropDownItems($view,$page,$search,$itemId){
        $orgId = request()->_current_user->current_organization_id;
        return $this->getItems($view,$page,$search,$itemId,$orgId);
    }

     /**
     * Returns Next Recurring Bills Date
     *
     * @param null
     * @return mixed
     */
    private function nextRecurringBillDate($start_date,$end_date,$repeat_duration)
    {

        $date = strtotime($start_date);
        $date = strtotime('+'.$repeat_duration, $date);
        $next_date =  date('Y-m-d', $date);
        $strEnd_date = strtotime($end_date);
        $strNext_date = strtotime($next_date);
        if($strNext_date > $strEnd_date){
            return null;
        }else{
            return $next_date;
        }

    }

    /**
     * update invoice note
     *
     * @param $data
     * @param $id
     */
    public function updateBillNote($data, $id)
    {
        $bill = Bill::where('id', $id)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)->first();
        if (!$bill) {
            abort(404, "There are no Bill registered by this id.");
        }
        if(isset($data['notes'])){
            $bill->update(['note' => $data['notes']]);
        }
    }

    /**
     * Get vendor unpaid bills
     *
     * @param integer $id
     * @return mixed
     */
    public function getVendorUnpaidBills($id){
        $customer = Contact::where([
            'id'=>$id,
            'organization_id' => request()->_current_user->current_organization_id,
            'contact_type_id'=>1
        ])->first();
        if (!$customer) {
            abort(422, 'Vendor does not exist');
        }
        $bills = Bill::select('id','vendor_id','bill_no','status','bill_date','due_date','total', 'balance_due','organization_id','order_no')
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->where('vendor_id', $customer->id)
            ->whereNotIn('status', ['draft', 'void', 'paid'])
            ->orderBy('bill_date','asc')
            ->get();
        return [
            'bill' => $bills,
            'supplier'=>$customer
        ];
    }
    public function getTotalStatusCount($organizationId, $date_range, $start, $end,
                                        $today, $baseCurrency)
    {

        $bills = Bill::where('organization_id','=',$organizationId);

        $date = date("Y-m-d");
        if ($date_range) {
            $dateRange = DateRangeFilter($date_range, $date, $start, $end);

            if ($dateRange['start'] === $dateRange['end']) {
                $bills->whereDate('bill_date', $dateRange['start'])->get()->toArray();
            } else {
                $bills->whereBetween('bill_date', [$dateRange['start'], $dateRange['end']])->get()->toArray();
            }
        }

        $open = (clone $bills)->where('status','=','open')->where('due_date','>',$today)->pluck('total')->toArray();
        $totalOpenBillsAmount = $baseCurrency->symbol.number_format(array_sum($open),2);
        $totalOpenBills = count($open);

        $paid = (clone $bills)->where('status','paid')->pluck('total')->toArray();
        $totalPaidBillsAmount = $baseCurrency->symbol.number_format(array_sum($paid),2);
        $totalPaidBills = count($paid);

        $overDue = (clone $bills)->where('due_date', '<', $today)
            ->whereIn('status', ['open', 'partially paid'])->pluck('total')->toArray();
        $totalOverDueBillsAmount = $baseCurrency->symbol.number_format(array_sum($overDue),2);
        $totalOverDueBills = count($overDue);

        return [
            'total_open' =>  $totalOpenBills,
            'total_open_amount' => $totalOpenBillsAmount,
            'total_paid' =>  $totalPaidBills,
            'total_paid_amount' => $totalPaidBillsAmount,
            'total_over_due' =>  $totalOverDueBills,
            'total_over_due_amount' => $totalOverDueBillsAmount,

        ];
    }

    /**
     * Ready mail
     *
     * @param integer $billId
     * @return mixed
     * @throws \Throwable
     */
    public function readyMail($billId)
    {
        $bill = Bill::select('id', 'bill_no', 'bill_date', 'due_date', 'total', 'organization_id', 'vendor_id', 'currency_id')
            ->with([
                'organization' => function ($query) {
                    $query->select('id', 'name', 'base_currency_id', 'time_zone')
                        ->setEagerLoads([
                            'getCurrency' => function ($query) {
                                $query->select('id', 'symbol');
                            }
                        ]);
                }
            ])
            ->where('id', $billId)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();

        if (!$bill) {
            abort(422, "Bill ID not found.");
        }
        $bill->vendor = Contact::find($bill->vendor_id);
        $bill->currency_symbol = Currency::find($bill->currency_id)->symbol;
        $contactPersons = ContactPerson::select('id', 'salutation', 'first_name', 'last_name', 'email')->whereNotNull('email')
            ->where('email','!=','')->where('contact_id', $bill->vendor->id)->get();
        $contactPersons = $contactPersons->toArray();
        $keys = array_column($contactPersons, 'id');
        array_multisort($keys, SORT_ASC, $contactPersons);
        if($bill->vendor->email){
            $contactPersons[] = ['id'=>0,'email'=>$bill->vendor->email];
        }
        return [
            'email' => $bill->vendor->email,
            'subject' => 'Bill ' . $bill->bill_no . ' from ' . $bill->organization->name,
            'body' => view('emails.billEmailTemplate')
                ->with(['bill' => $bill])->render(),
            'defaultFileName' => 'Bill - ' . $bill->bill_no,
            'contact_persons' => $contactPersons
        ];
    }

    /**
     * Send mail
     *
     * @param integer $billId
     * @param string $emails
     * @param null|string $subject
     * @param null|string $body
     * @param null|array $cc
     * @param null|array $files
     * @param $defaultFileStatus
     * @return string
     */
    public function sendMail($billId, $emails, $subject = null, $body = null, $cc = null, $files = null, $defaultFileStatus)
    {
        $bill = Bill::where('id', $billId)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();
        if ($bill->status == 'draft') {
            $this->markAsOpen($billId);
        }
        $organization = Organization::where('id', request()->_current_user->current_organization_id)->first();
        // show powered by only in bill and free plan
        $plan = OrganizationPackagePlan::where(['organization_id' => request()->_current_user->current_organization_id])->first();
        $showPoweredBy = ($plan->slug == 'free-package') ? true : false;
        $pdfFile = null;
        $pdfFileName = null;
        if($defaultFileStatus) {
            $pdfFile = $this->pdf($billId, 'pdf');
            $pdfFileName='Bill - ' . $bill->bill_no;
        }
        $allEmails = explode(",",$emails);

        $from = $organization->name;
        $replyTo['address'] = ($organization->primary_contact_email) ? $organization->primary_contact_email : request()->_current_user->email;
        $replyTo['name'] = $organization->name;

        foreach ($allEmails as $email) {
            $emailStatus = $this->checkEmailService->checkEmail($email);
            if($emailStatus['status']) {
                Mail::to($email)->send(new MailWithPdfAndFiles(
                    $subject,
                    $cc ?: [],
                    str_replace(array('\r\n', '\r', '\n', '\t'), '', $body),
                    $pdfFile,
                    $pdfFileName,
                    $files,
                    $organization,
                    $showPoweredBy,
                    $replyTo,
                    $from
                ));
            }
            $this->logActivity(
                $bill,
                'emailed',
                'Bill emailed to ' . $email . '.'
            );
        }

        return 'Sent';
    }

    /**
     * get Bill clone data
     *
     * @param integer $id
     * @return mixed
     */
    public function clone($id)
    {
        $data = [];
        $data['bill_details'] = $this->show($id,'clone');
        if (!$data) {
            abort(422, 'Bill not found');
        }
        $finalBillNo = Bill::getNextBillNo(request()->get('_current_user')->current_organization_id);
        $data['bill_details']['bill_info']->bill_no = $finalBillNo;
//        $data['vendors'] = $this->getVendorList();
        $data['vendors'] = Contact::select('*')
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->where('contact_type_id', 1) // for vendors
            ->where('is_active', 1)
            ->where('id', $data['bill_details']['bill_info']['vendor_id'])
            ->get();
        $data['vendors'] = Contact::getPendingBills(  $data['vendors'], request()->get('_current_user')->current_organization_id);
        //$data['billable_items'] = $this->getBillableItemList();
        $data['billable_items'] = [];
        $data['billable_issued_purchase_orders'] =
            $this->getBillableIssuedPurchaseOrders($data['bill_details']['bill_info']['vendor']['id']);
        if($data['bill_details']['bill_info']->invoice_term_value != null){
            $data['bill_details']['bill_info']->invoice_term_id = with(new InvoiceTermService())->getInvoiceTermByNameAndValue(
                $data['bill_details']['bill_info']->invoice_term_name,
                $data['bill_details']['bill_info']->invoice_term_value,
                $data['bill_details']['bill_info']->organization_id
            );
        }else{
            $data['bill_details']['bill_info']->invoice_term_id = null;
        }
        return array_merge(
            $data,
            $this->getFromData()
        );
    }

    public function handleJournalEntry($billId, $organizationId, $bill, $supplierId, $createdBy,$action,$status)
    {
        if(!config('constants.SHOW_OLD_ACCOUNTS')) {
            $accountsModulePermission = CheckChartsOfAccountsmodulePermission($organizationId, 'accounts');
            $time_zone = request()->get('_current_organization')->time_zone;
            if ($accountsModulePermission == true) {
                $billItemDetails = BillItemDetail::where('bill_id', $billId)
                    ->where('organization_id', request()->get('_current_user')->current_organization_id)->get();
                if ($action == 'store') {
                    if ($status != 'draft') {
                        if(count($billItemDetails) > config('constants.JournalEntryItemsCount')){
                            $bill->update(['journal_exec' => 0]);
                        }else {
                            $billJournal = $this->BillStoreJournal($billId, $organizationId, $bill, $billItemDetails, $supplierId, $createdBy, $time_zone);
                            if ($billJournal['status'] == false) {
                                abort(422, $billJournal['message']);
                            }
                        }
                    }
                } elseif ($action == 'update') {
                    if ($status !== 'draft') {
                        if(count($billItemDetails) > config('constants.JournalEntryItemsCount')){
                            $bill->update(['journal_exec' => 0]);
                        }else {
                            $billJournal = $this->BillUpdateJournal($billId, $organizationId, $bill, $billItemDetails, $supplierId, $createdBy, $time_zone);
                            if ($billJournal['status'] == false) {
                                abort(422, $billJournal['message']);
                            }
                        }
                    }
                } elseif ($action == 'delete') {
                    $this->BillDeletejournal($billId, 'bills', $organizationId);
                }
            }
        }
    }

    public function handleCronJournalEntry($billId, $organizationId, $bill, $billItemDetails, $supplierId, $createdBy, $time_zone){
        $billJournal = $this->BillUpdateJournal($billId, $organizationId, $bill, $billItemDetails, $supplierId, $createdBy, $time_zone);
        if ($billJournal['status'] == false) {
            return ['status' => false, 'message' => $billJournal['message']];
        }else{
            return ['status' => true, 'message' => 'journal created successfully.'];
        }
    }

    public function checkItemTypeAndAccount($itemId, $accountId, $organizationId)
    {
        if(!config('constants.SHOW_OLD_ACCOUNTS')) {
            $item = Item::where('id', $itemId)->where('organization_id', $organizationId)->first();
            if (!$item) {
                abort(404, 'Item not found');
            }
            if ($item->inventory_type === 'inventory') {
                $category = AccountCategory::where('name', 'Assets')->first();
                $type = AccountType::where(['name' => 'Other Current Assets', 'account_category_id' => $category->id])->first();
                $sub_type = AccountSubType::where(['name' => 'Inventory', 'account_type_id' => $type->id])->first();
                $account = Account::where(['account_category_id' => $category->id, 'account_type_id' => $type->id,
                    'account_subtype_id' => $sub_type->id, 'is_active' => 1, 'id' => $accountId,
                    'organization_id' => request()->get('_current_user')->current_organization_id])->exists();
                if (!$account) {
                    abort(422, 'Item type is inventory you need to select an inventory account');
                }
            } else {
                $category = AccountCategory::where('name', 'Expenses')->first();
                $type = AccountType::where(['name' => 'Cost of Goods Sold', 'account_category_id' => $category->id])->first();
                $sub_type = AccountSubType::where(['name' => 'Supplies & Materials - COGS', 'account_type_id' => $type->id])->first();
                $account = Account::where(['account_category_id' => $category->id, 'account_type_id' => $type->id,
                    'account_subtype_id' => $sub_type->id, 'is_active' => 1, 'id' => $accountId,
                    'organization_id' => request()->get('_current_user')->current_organization_id])->exists();
                if (!$account) {
                    abort(422, 'Item type is non-inventory you need to select an Expense account');
                }
            }
        }
    }

    public function getFromData()
    {
        return [
            'expense_accounts' => $this->accountService->getExpenseAccountForBill(),
            'inventory_accounts' => $this->accountService->getInventoryAccount(),
            'base_currency' => Currency::getOrganizationBaseCurrency(),
            'taxes' => $this->taxService->listByName(),
            'warehouses' => $this->getWarehouseList(),
            'bill_preference' => with(new PreferenceService())->getBillPreference(),
            'stock_preference' => with(new PreferenceService())->getStockPreference(),
            'invoice_terms' => $this->invoiceTermService->list(),
        ];
    }
}
