<?php

namespace App\Services\Bill;

use App\Models\ActivityLog;
use App\Models\Attachment;
use App\Models\Bill\Bill;
use App\Models\Bill\BillItemDetail;
use App\Models\Bill\BillPaymentRecord;
use App\Models\Bill\BillReceive;
use App\Models\Contact\Contact;
use App\Models\Contact\ContactAddress;
use App\Models\Currency\Currency;
use App\Models\Invoice\InvoiceTerm;
use App\Models\Item\Item;
use App\Models\PurchaseOrder\PurchaseOrder;
use App\Models\PurchaseOrder\PurchaseOrderItemDetail;
use App\Models\Receive\Receive;
use App\Models\Receive\ReceiveItemDetail;
use App\Models\SalesOrder\SalesOrder;
use App\Models\Stock;
use App\Models\Tax;
use App\Models\Warehouse;
use App\Services\Account\AccountGroupService;
use App\Services\ActivityLogService;
use App\Services\Ecom\WoocomService;
use App\Services\Invoice\InvoiceTermService;
use App\Services\NumberPreferenceService;
use App\Services\OrganizationService;
use App\Services\PreferenceService;
use App\Services\PurchaseOrder\PurchaseOrderService;
use App\Services\Bill\BillService;
use App\Services\Stock\StockService;
use App\Services\Tax\TaxService;
use App\Traits\SearchContactTrait;
use App\Traits\SearchItemsTrait;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Seebiz\SummaryFieldsEnhancer\SummaryFieldsEnhancer as SummaryFields;

class RecurringBillService
{
    private $billDetails;
    private $receiveDetails;
    private $receiveItemDetails;
    private $purchaseOrderItem;
    private $activityLogService;
    private $purchaseOrderService;
    private $woocomService;
    private $billService;
    private $invoiceTermService;
    private $taxService;
    private $accountGroupService;

    use SearchContactTrait;
    use SearchItemsTrait;

    /**
     * BillService constructor.
     */
    public function __construct()
    {
        $this->taxService = new TaxService();
        $this->accountGroupService = new AccountGroupService();
        $this->activityLogService = new ActivityLogService();
        $this->purchaseOrderService = new PurchaseOrderService();
        $this->billService = new BillService();
        // $this->woocomService = new WoocomService();
        $this->invoiceTermService = new InvoiceTermService();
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
     * @param string $filter
     * @param null $view
     * @param null $search
     * @param null $start
     * @param null $end
     * @param null $contactId
     * @return Bill[]|\Illuminate\Contracts\Pagination\LengthAwarePaginator|\Illuminate\Database\Eloquent\Builder[]|\Illuminate\Database\Eloquent\Collection
     */
    public function list($sortBy = 'created_at', $orderBy = 'desc', $filter = false , $page =1, $view = null, $search = null, $start = null, $end = null, $contactId=null)
    {
        //$timeZoneOffset = request()->get('_current_organization')->time_zone_offset;
        $timeZoneOffset = "+00:01";
        
        $userId = request()->get('_current_user')->id;
        $org_id = request()->get('_current_user')->current_organization_id;
        $moduleName = 'recurring-bills';
        //check Module Permission
        $CheckModulesPermission = CheckModulesPermission( $userId , $org_id , $moduleName);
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
            ->where('bills.organization_id',$org_id)
            ->where('bills.recurring_bills',1);

        if( $CheckModulesPermission['data']->platform_type == config('app.platformtype_name')){
            $result = $result->WhereJsonContains('bills.platform_type',config('app.platformtype_name'));

        }
        elseif($CheckModulesPermission['data']->platform_type == 'ims,books'){
            $result = $result->where(function($query){
                $query->WhereJsonContains('bills.platform_type',config('app.ims'))
                    ->orWhereJsonContains('bills.platform_type',config('app.platformtype_name'));
            });
        }

        $today = convertTimeToUserZone(date('Y-m-d H:i:s'), request()->get('_current_organization')->time_zone);
        switch ($filter) {
            case 'draft':
            case 'paid':
            case 'void':
            //case 'open':
                $result->where('status', $filter);
                break;
            case 'open':
                if($start && $end){
                    $result->where(DB::raw("CONVERT_TZ(bill_date, '+00:00', '$timeZoneOffset')"), '>=',
                        date('Y-m-d 00:00:00', strtotime($start)))
                        ->where(DB::raw("CONVERT_TZ(bill_date, '+00:00', '$timeZoneOffset')"), '<=',
                            date('Y-m-d 23:59:59', strtotime($end)))
                    ->whereNotIn('status',['void', 'paid', 'draft']);
                }else{
                    $result->where('status', $filter);
                }
                break;
            case 'partially paid':
            case 'due':
            if($start && $end){
                $result->where('due_date', '>=', $today)->
                where(DB::raw("CONVERT_TZ(bill_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($start)))
                    ->where(DB::raw("CONVERT_TZ(bill_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($end)));
                    if($filter == 'partially paid'){
                        $result->whereNotIn('status', ['open', 'draft', 'void', 'paid']);
                    }else{
                        $result->whereNotIn('status', ['draft', 'void', 'paid']);
                    }
            }else{
                //$result->where('status', $filter);
                if($filter == 'partially paid'){
                    $result->whereNotIn('status', ['open', 'draft', 'void', 'paid']);
                }else{
                    $result->whereNotIn('status', ['draft', 'void', 'paid']);
                }
                $result->where('due_date', '>=', $today);
            }
            break;
            case 'overdue':
                if($start && $end){
                    $result->where(DB::raw("CONVERT_TZ(bill_date, '+00:00', '$timeZoneOffset')"), '>=',
                        date('Y-m-d 00:00:00', strtotime($start)))
                        ->where(DB::raw("CONVERT_TZ(bill_date, '+00:00', '$timeZoneOffset')"), '<=',
                            date('Y-m-d 23:59:59', strtotime($end)));
                }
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
                if($start && $end){
                    $result->where(DB::raw("CONVERT_TZ(bill_date, '+00:00', '$timeZoneOffset')"), '>=',
                        date('Y-m-d 00:00:00', strtotime($start)))
                        ->where(DB::raw("CONVERT_TZ(bill_date, '+00:00', '$timeZoneOffset')"), '<=',
                            date('Y-m-d 23:59:59', strtotime($end)))
                        ->whereNotIn('status', ['draft', 'void']);
                }
        }
        if ($search) {
            $result->whereIn('bills.id', Bill::searchIds($search));
        }
        if($contactId){
            $result->where('vendor_id', $contactId);
        }
        if ($sortBy !== 'status') {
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
            if($sortBy == 'display_name'){
                $result->orderByRaw("contacts.display_name REGEXP '^[^A-Za-z]' ".$orderBy.", contacts.display_name ".$orderBy);
            }else{
                $result->orderBy($sortBy, $orderBy);
            }

//            return $view ? $result->paginate($view) : $result->get();
            return ['recurring_bills' => $view ? $result->paginate($view) : $result->get()];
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
            return ['recurring_bills' => GetCustomPagination($data,$page,$view)];
        }else {
//            return $data;
            return ['recurring_bills' => $data];
        }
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
     * Returns create data for creating independent bills
     *
     * @return array
     */
    public function getCreateData($contactId=null)
    {
        $data = [];
        $data['bill_no'] = $this->getNextBillNo();
        $data['order_no'] = null;  
        $data['repeat_duration'] = $this->getrepeatDurationList();
        $data['vendors'] = ($contactId) ? $this->getVendorList($contactId) : [];
        $data['base_currency'] = Currency::getOrganizationBaseCurrency();
        $data['invoice_terms'] = $this->invoiceTermService->list();
        $data['taxes'] = $this->taxService->listByName();
        $data['account_groups'] = $this->accountGroupService->list('purchase');
        $data['billable_items'] = [];
        $data['warehouses'] = $this->getWarehouseList();
       $data['bill_preference'] = with(new PreferenceService())->getBillPreference();
       $data['stock_preference'] = with(new PreferenceService())->getStockPreference();
        return $data;
    }

    /**
     * Returns bill item details
     *
     * @param integer $billId
     * @return mixed
     */
    public function show($billId)
    {
        $data['bill_info'] = Bill::where('id', $billId)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->with([
                'billItemDetails',
                'billItemDetails.item' => function ($query) {
                    $query->select(['id', 'name', 'unit', 'sku', 'images', 'type','inventory_type','upc', 'mpn', 'ean', 'isbn']);
                    $query->setEagerLoads(['stocks' => function ($query) {
                        $query->setEagerLoads(['warehouse' => function ($query) {
                            $query->setEagerLoads([]);
                        }]);
                    }]);
                }, 'billItemDetails.tax' => function ($query) {
                    $query->select(['id', 'name', 'rate', 'authority']);
                },
                'billItemDetails.warehouses' => function ($query) {
                    $query->select(['id','name','organization_id']);
                },
                'vendor' => function ($query) {
                    $query->select(['id', 'company_name', 'display_name']);
                },
                'billCreatedBy' => function ($query) {
                    $query->select(['id', 'name', 'email']);
                }
            ])->first();
        if(!$data['bill_info']) {
            abort(422, "Bill not found.");
        }
        $data['base_currency'] = Currency::getOrganizationBaseCurrency();
        $uniquePurchaseOrderIds = array_unique(array_filter($data['bill_info']['billItemDetails']->pluck('purchase_order_id')->toArray()));
        $data['bill_info']['purchase_orders'] = PurchaseOrder::select('id', 'purchase_order_no', 'is_active', 'status', 'order_date')
            ->whereIn('id', $uniquePurchaseOrderIds)
            ->get();
        $data['warehouses'] = $this->getWarehouseList();

//        $orgPlatForm = GetPlatformTypeById(request()->_current_user->current_organization_id);
//        $invoiceTerm = InvoiceTerm::where(['name'=> $data['invoice_info']->invoice_term_name,
//            'value'=> $data['invoice_info']->invoice_term_value]);
//        if($orgPlatForm == 'books'){
//            $invoiceTerm = $invoiceTerm->whereNull('organization_id');
//        }else{
//            $invoiceTerm = $invoiceTerm->where('organization_id', request()->_current_user->current_organization_id);
//        }
//
//        $data['bill_info']['bill_terms'] = $invoiceTerm->first();

        return $data;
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
    $data['bill_no'] =  $this->getNextBillNo();
    $data['bill_date'] = $data['start_date'];
    $data['invoice_term_id'] = $data['bill_terms']['id'];
    $data['due_date'] =  GetPaymentTermsValueDateRange($data['start_date'], $data['invoice_term_id'],$organizationId);
    $billStore = $this->billService->billStoreUnreceived($data);
        return $billStore;
}

   /**
     * Returns data required for Recurring  bill edit
     *
     * @param integer $billId
     * @return array
     */
    public function getEditData($billId)
    {

        $data = [];
        $data['bill_details'] = $this->show($billId);
        $data['base_currency'] = Currency::getOrganizationBaseCurrency();
        $data['taxes'] = $this->taxService->listByName();
        $data['account_groups'] = $this->accountGroupService->list('purchase');
        $data['repeat_duration'] = $this->getrepeatDurationList();
        $data['vendors'] = Contact::select('*')
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->where('contact_type_id', 1) // for vendors
            ->where('is_active', 1)
            ->where('id', $data['bill_details']['bill_info']['vendor_id'])
            ->get();
        $data['billable_items'] = [];
        $data['warehouses'] = $this->getWarehouseList();
        $data['bill_preference'] = with(new PreferenceService())->getBillPreference();
        $data['stock_preference'] = with(new PreferenceService())->getStockPreference();
        $data['bill_details']['bill_info']->invoice_term_id = with(new InvoiceTermService())->getInvoiceTermByNameAndValue(
            $data['bill_details']['bill_info']->invoice_term_name,
            $data['bill_details']['bill_info']->invoice_term_value,
            $data['bill_details']['bill_info']->organization_id
        );
        $data['repeat_duration'] = $this->getrepeatDurationList();
        return $data;
    }



    /**
     * Bill update
     *
     * @param $data
     * @param integer $billId
     */
    public function update($data, $billId)
    {
        $billUpdate = $this->billService->update($data,$billId);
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
        $billUpdate->update($recurringBill);
        $this->logActivity(
            $billUpdate,
            'updated',
            'Recurring Bill updated '
        );
        return $billUpdate;
    }

    /**
     * Deletes bill
     *
     * @param integer $billId
     */
    public function destroy($billId)
    {
        $billDelete = $this->billService->destroy($billId);
        return $billDelete;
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
                ->first();

            if (
                ($this->billDetails->getOriginal('status') != 'paid' && $this->billDetails->total > 0) &&
                $this->billDetails->getOriginal('status') != 'partially paid'
            ) {
                $this->billDetails->delete();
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
        DB::commit();
        if ($count == 0) {
            abort(400, 'Cannot delete Bills that have payment records.');
        }
        if (count($ids) != $count) {
            return ['message' => 'Selected Bill(s) deleted successfully that have no payment records. Could not delete the rest.'];
        }
        return ['message' => 'Selected Bill(s) deleted successfully'];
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
        $title = "Recurring Bill " . $type;
        $subject_id = $bill->id;
        $subject = 'recurring_bill';
        $model_name = "Bill";
        $model_key = $bill->vendor_id;
        $this->activityLogService->store($title,$type,$subject_id,$subject,$description,$model_name, $model_key);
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
        return $this->getContacts($view,$search,$contactId,1,$orgId,$module);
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
     * Returns list of Repeat Duration
     *
     * @param null
     * @return mixed
     */
    // confirmation required from sir basit about its response either it is static or from DB;
    private function getrepeatDurationList()
    {
        return  config('calendrical');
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
     * salesorder mark as void
     *
     * @param integer $id
     * @return boolean
     */
    public function recurringBillStatus($id,$status)
    {
        $recurrBill = Bill::where('id', $id)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->where('is_active',1)
            ->first();
        if (!$recurrBill) {
            abort(422, "Recurring Bill not found.");
        }

        if ($recurrBill->recurring_status == $status && $recurrBill->recurring_status == 'active') {

            abort(422, "Recurring Bill Already Active.");
        } elseif($recurrBill->recurring_status == $status && $recurrBill->recurring_status == 'stopped'){

            abort(422, "Recurring Bill Already Stopped.");
//            return false;
        }else {
            DB::beginTransaction();
            Bill::find($id)->update([
                'recurring_status' => $status
            ]);
            DB::commit();
            return true;
        }
    }
}
