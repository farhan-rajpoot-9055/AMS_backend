<?php

namespace App\Services\SalesReturn;

use App\Mail\MailTemplate;
use App\Mail\MailWithPdfAndFiles;
use App\Models\Attachment;
use App\Models\Currency\Currency;
use App\Models\JournalExecution;
use App\Services\Invoice\InvoiceService;
use App\Services\NumberPreferenceService;
use App\Services\TableSetting\TableSettingService;
use App\Services\FilterPreferences\FilterPreferenceService;
use App\Traits\JournalTrait\CreditNoteJournalTrait;
use App\Traits\SearchContactTrait;
use Illuminate\Support\Facades\File;
use App\Models\Contact\ContactPerson;
use App\Models\Invoice\InvoiceItemDetail;
use App\Models\Organization\Organization;
use App\Models\SalesOrder\SalesOrder;
use App\Models\SalesOrder\SalesOrderItemDetail;
use App\Models\SalesReturn\CreditUtilize;
use App\Services\ActivityLogService;
use App\Services\EmailCheckService;
use Illuminate\Support\Facades\DB;
use App\Services\Tax\TaxService;
use App\Services\PreferenceService;
use App\Services\WarehouseService;
use App\Services\ContactService;
use App\Models\DeliveryMethod;
use App\Models\Organization\OrganizationUser;
use App\Models\Role;
use App\Models\Tax;
use App\Models\ActivityLog;
use App\Services\Item\ItemService;
use App\Models\Item\Item;
use App\Models\BackorderDropship;
use App\Models\Stock;
use App\Services\OrganizationService;
use App\Models\Contact\Contact;
use Illuminate\Support\Facades\Mail;
use App\Models\Invoice\Invoice;
use App\Models\Package\Package;
use phpDocumentor\Reflection\Types\Integer;
use App\Models\Contact\ContactAddress;
use App\Models\Warehouse;

use App\Models\SalesReturn\SaleReturn;
use App\Models\SalesReturn\SalesReturnDetails;

use App\Models\SalesReturn\ReturnReceives;
use App\Models\SalesReturn\ReturnReceiveDetails;

use App\Models\SalesReturn\CreditNotes;
use App\Models\SalesReturn\CreditNoteDetails;

class CreditNotesService
{
    use CreditNoteJournalTrait;
    use SearchContactTrait;
    private $activityLogService;
    private $taxService;
    private $preferenceService;
    private $warehouseService;
    private $contactService;
    private $itemService;
    private $checkEmailService;
    /**
     * CreditNotesService constractor
     */
    public function __construct()
    {
        $this->taxService = new TaxService;
        $this->preferenceService = new PreferenceService;
        $this->warehouseService = new WarehouseService;
        $this->contactService = new ContactService;
        $this->itemService = new ItemService;
        $this->activityLogService = new ActivityLogService();
        $this->checkEmailService = new EmailCheckService();
    }

    /**
     * logs the activity of return receives
     *
     * @param CreditNotes $creditNote
     * @param string $type
     * @param string $description
     */
    public function logActivity(CreditNotes $creditNote, $type, $description)
    {
        $title = 'Credit Notes ' . $type;
        $subject_id = $creditNote->id;
        $subject = 'credit_notes';
        $model_name = 'CreditNotes';
        $model_key = $creditNote->customer_id;
        $this->activityLogService->store($title,$type,$subject_id,$subject,$description,$model_name,$model_key);
    }

    /**
     * Sales Order List
     *
     * @param $status
     * @param $sortBy
     * @param $orderBy
     * @param $view
     * @param $search
     * @param $start
     * @param $end
     * @param $contactId
     * @param $resolution
     * @param $date_range
     * @return mixed
     */
    public function list($status, $sortBy, $orderBy, $view, $page, $resolution, $search = null, $start = null, $end = null, $contactId=null,$date_range, $isApplied,$fromDashboard=false)
    {
        $organizationId = request()->_current_user->current_organization_id;
        $organization = Organization::where('id',$organizationId)->first();
        $today = convertTimeToUserZone(date('Y-m-d H:i:s'), request()->get('_current_organization')->time_zone);
        $tableSetting = with(new TableSettingService())->list('credit-notes', $resolution);
        $filterPreference = with(new FilterPreferenceService())->list('credit_notes');
        $userId = request()->get('_current_user')->id;
        $moduleName = 'credit_notes';
        if ($isApplied == null) {
            $userFilterPref = UserFilterPreference($moduleName);
            $date_range = $userFilterPref['date_range'];
            $start = $userFilterPref['start'];
            $end = $userFilterPref['end'];
            $contactId = $userFilterPref['contact_id'];
            $status = $userFilterPref['status'];
        }
        if(isset($sortBy) && $sortBy == "credit_note_date"){
            $sortBy = "created_at";
        }
        $baseCurrency =$organization->baseCurrency;
        $timeZoneOffset = "+00:01";
        $credit_notes = CreditNotes::select('credit_notes.*', 'contacts.display_name as display_name', 'invoices.invoice_no as invoice_no')
            ->leftJoin('contacts', 'credit_notes.customer_id', '=', 'contacts.id')
            ->leftJoin('invoices', 'credit_notes.invoice_id', '=', 'invoices.id')
            ->where('credit_notes.organization_id', $organizationId)
            ->whereNull('credit_notes.deleted_at')
            ->with('invoice')
            ->with('saleOrder')
            ->distinct();

        if($fromDashboard == true ){
            $credit_notes->whereNotIn('credit_notes.status',['draft','void']);
        }
        $date = date("Y-m-d");
        if ($date_range) {
            $dateRange = DateRangeFilter($date_range, $date, $start, $end);

            if ($dateRange['start'] === $dateRange['end']) {
                $credit_notes->whereDate('credit_note_date', $dateRange['start'])->get()->toArray();
            } else {
                $credit_notes->whereBetween('credit_note_date', [$dateRange['start'], $dateRange['end']])->get()->toArray();
            }
        }
        switch ($status) {
            case 'all':
//                if($start && $end){
//                    $credit_notes->where(DB::raw("CONVERT_TZ(credit_notes.credit_note_date, '+00:00', '$timeZoneOffset')"), '>=',
//                        date('Y-m-d 00:00:00', strtotime($start)))
//                        ->where(DB::raw("CONVERT_TZ(credit_notes.credit_note_date, '+00:00', '$timeZoneOffset')"), '<=',
//                            date('Y-m-d 23:59:59', strtotime($end)))
//                        ->whereNotIn('credit_notes.status',['draft','void']);
//                }
                break;
            case 'open':
                $credit_notes->where('credit_notes.status', 'open');
                break;
            case 'closed':
                $credit_notes->where('credit_notes.status', 'closed');
                break;
            default:
                $credit_notes->where('credit_notes.status', $status);
                break;
        }
        if($sortBy == 'contacts.display_name') {
            $sort = 'display_name';
        } else if($sortBy == 'invoice_no') {
            $sort = 'invoice_no';
        } else {
            $sort = "credit_notes.".$sortBy;
        }

        if($search && $sort == "credit_notes.created_at") {
            $searchStart = $search . '%';
            $searchContains = '%' . $search . '%';

            $credit_notes->where(function ($query) use ($searchStart, $searchContains) {
                $query->where('credit_notes.credit_note_no', 'like', $searchStart)
                    ->orWhere('credit_notes.credit_note_no', 'like', $searchContains)
                    ->orWhere('contacts.display_name', 'like', $searchStart)
                    ->orWhere('contacts.display_name', 'like', $searchContains)
                    ->orWhere('invoices.invoice_no', 'like', $searchStart)
                    ->orWhere('invoices.invoice_no', 'like', $searchContains);
            });


            //$credit_notes->whereIn('credit_notes.id', CreditNotes::searchIds($search));
           /* $credit_notes->orderByRaw('CASE
                        WHEN credit_notes.credit_note_no LIKE "'.$search.'%" THEN 1 
                        WHEN credit_notes.credit_note_no LIKE "%'.$search.'%" THEN 2                                             
                        WHEN contacts.display_name LIKE "'.$search.'%" THEN 3
                        WHEN contacts.display_name LIKE "%'.$search.'%" THEN 4
                        WHEN invoices.invoice_no LIKE "'.$search.'%" THEN 5 
                        WHEN invoices.invoice_no LIKE "%'.$search.'%" THEN 6                        
                        ELSE 7 
                        END');*/
        }
        /*else if($search){
            $credit_notes->whereIn('credit_notes.id', CreditNotes::searchIds($search));
        }*/
        $orgCurrency = Organization::where('id', request()->get('_current_user')->current_organization_id)->with(['baseCurrency'])->first();
        $getCreditNotesByTheirStatus = $this->getTotalStatusCount($organizationId, $date_range, $start, $end,
            $today, $baseCurrency);

        if($contactId){
            $credit_notes->where('credit_notes.customer_id', $contactId);
        }

        if($sortBy != 'balance'){
        $credit_notes->orderBy($sort, $orderBy);
            $creditNotes = $credit_notes->paginate($view);
        }else{
            $credit_notes = $credit_notes->get()->toArray();
            $keys = array_column($credit_notes, $sortBy);
            ($orderBy == 'desc') ?
                array_multisort($keys, SORT_DESC, $credit_notes) :
                array_multisort($keys, SORT_ASC, $credit_notes);
                $creditNotes = GetCustomPagination($credit_notes,$page,$view);
        }
        $showOnboardScreen = Organization::getShowOnboardScreen($organizationId, 'credit_note');
        if ($view) {
            return [
                'currency' =>$orgCurrency->baseCurrency->symbol,
                'credit_notes' => $creditNotes,
                'table_setting' => $tableSetting,
                'total_open_amount' => $getCreditNotesByTheirStatus['total_open_amount'],
                'total_open_credit_notes' => $getCreditNotesByTheirStatus['total_open'],
                'total_consumed_amount' => $getCreditNotesByTheirStatus['total_consumed_amount'],
                'total_consumed_credit_notes' => $getCreditNotesByTheirStatus['total_consumed'],
                'total_partially_applied_amount' => $getCreditNotesByTheirStatus['total_partially_applied_amount'],
                'total_partially_applied_credit_notes' => $getCreditNotesByTheirStatus['total_partially_applied'],
                'filter_preference' => $filterPreference,
                "show_onboard_screen" => $showOnboardScreen
            ];
        }
        return $credit_notes->get();
    }

    /**
     * create Credit Notes
     *
     * @param array $data
     * @return mixed
     */
    public function store($data)
    {
        $organizationId = request()->get('_current_user')->current_organization_id;
        $creditNotesUnique = CreditNotes::where(['organization_id'=>$organizationId, 'credit_note_no'=>$data['credit_note_no']])->first();
//        if($creditNotesUnique){
//            abort(422, "Credit Note no already exists");
//        }
        $cnNo = $data['credit_note_no'];
        if($cnNo){
            $count = CreditNotes::where(["credit_note_no" => $cnNo, "organization_id" => $organizationId])->exists();
            if($count){
                // remove this rule, reason mentioned in https://seebizz.atlassian.net/browse/SIQ-5223
                $cnNo = CreditNotes::getNextCreditNo($organizationId);
                //abort(422, 'Blocked due to some Illegal Operation');
            }
        }
        $createNewCn = CreditNotes::where(['invoice_id'=>$data['invoice_id'],'status' => 'draft'])->exists();
        if($createNewCn){
            abort(422, 'Please change the "Draft" credit note to "Open", before proceeding.');
        }

        $invoice = Invoice::where(['id'=>$data['invoice_id'],'organization_id'=>$organizationId])->first();
        $invoiceCustomerId  = $invoice->customer_id;
        if($invoiceCustomerId !== $data['customer_id']){
            abort(403,'Selected customer never belongs to this invoice');
        }
        // get items ids of payload .
        checkInventoryDate($organizationId, date('Y-m-d H:i:s', strtotime($data['credit_note_date'])), 'Credit Note' );
        foreach ($data['items'] as $key=>$item){
            //  get invoice items against invoice id ,organization_id and item id
            $invoiceItem = InvoiceItemDetail::where(['id'=>$item['invoice_item_detail_id'],'invoice_id'=>$data['invoice_id'],
                'item_id'=> $item['item_id'], 'organization_id'=>$organizationId])->first();

            $CNItemDetailsQuantity = CreditNoteDetails::where(['invoice_item_details_id'=>$item['invoice_item_detail_id'],'invoice_id'=>$data['invoice_id'],
                'item_id'=> $item['item_id'], 'organization_id'=>$organizationId])->sum('quantity_processed');
            $totalProcessedQuantity = (int)$invoiceItem->quantity - (int)$CNItemDetailsQuantity;
            //check if invoice item id and payload item id match or not ,if not matched then abort it here .
            if(!$invoiceItem){
                abort(403, 'Some items may not be matched with invoice items.');
            }
            //check if CN item quantity is greater than invoice item quantity
            if($item['quantity_processed'] > $totalProcessedQuantity){
                abort(403, 'Credit note item quantity cannot be greater than invoice item quantity.');
            }
        }
        DB::beginTransaction();
        $creditNote = CreditNotes::create([
            'invoice_id' => $data['invoice_id'],
            'credit_note_no' => $cnNo,
            'sale_order_id' => isset($data['sale_order_id']) ? $data['sale_order_id'] : null,
            'reference' => isset($data['reference']) ? $data['reference'] : null,
            'customer_note' => isset($data['customer_note']) ? $data['customer_note'] : null,
            'terms_and_condition' => isset($data['terms_and_condition']) ? $data['terms_and_condition'] : null,
            'customer_id' => $data['customer_id'],
            'created_by' => request()->get('_current_user')->id,
            'organization_id' => $organizationId,
            'deduction_status' => isset($data['_current_organization_preferences']['salereturnpolicy']['preferences']->status) ? $data['_current_organization_preferences']['salereturnpolicy']['preferences']->status : $data['deduction_status'],
            'status' => isset($data['status']) && $data['status'] == 'open' ? 'open' : "draft",
            'credit_note_date' => $data['credit_note_date'],
            'deductions' => formatNumber($data['deductions'],'price'),
            'issued_credits' => formatNumber($data['issued_credits'],'price'),
            'directly_sold' => (($data['directly_sold'] === true) ? 1 : 0),
            'platform_type' => config('app.platform_type')
        ]);

        if(count($data['items']) > 0) {
            $addedItems = array();

            $addedCreditNotes = CreditNoteDetails::where(['invoice_id' => $creditNote->invoice_id, 'organization_id' => $creditNote->organization_id])->get();
            foreach ($addedCreditNotes as $addedCreditNote){
                $invoiceDetailsId = InvoiceItemDetail::where(['invoice_id' => $creditNote->invoice_id, 'item_id' => $addedCreditNote->item_id, /*'warehouse_id' => $addedCreditNote->warehouse_id*/])->whereNotIn('id', $addedItems)->first();
                if(isset($addedCreditNote->id) && $addedCreditNote->quantity_processed === $invoiceDetailsId->quantity){
                    if(!in_array($addedCreditNote->invoice_item_details_id, $addedItems)){
                        $addedItems[] = $addedCreditNote->invoice_item_details_id;
                    }
                }
            }

            foreach ($data['items'] as $value) {
                $addedCreditNotes = CreditNoteDetails::where(['invoice_id' => $creditNote->invoice_id, 'item_id' => $value['item_id'], 'warehouse_id' => $value['warehouse_id'], 'organization_id' => $creditNote->organization_id])->get();
                foreach ($addedCreditNotes as $addedCreditNote){
                    if(isset($addedCreditNote->id) && $addedCreditNote->quantity_processed === $value['quantity_processed']){
                        if(!in_array($addedCreditNote->invoice_item_details_id, $addedItems)){
                            $addedItems[] = $addedCreditNote->invoice_item_details_id;
                        }
                    }
                }
//                dump($value['invoice_item_detail_id']);
                $invoiceDetailsId = InvoiceItemDetail::where(['invoice_id' => $creditNote->invoice_id, 'item_id' => $value['item_id']])->whereNotIn('id', $addedItems)->first();
                $creditNoteDetails = CreditNoteDetails::create([
                    'invoice_id' => $creditNote->invoice_id,
                    'credit_note_id' => $creditNote->id,
                    'credit_note_date' => $creditNote->credit_note_date,
                    'sale_order_id' => $creditNote->sale_order_id,
                    'sale_return_id' => isset($value['sale_return_id']) ? $value['sale_return_id'] : null,
                    'return_receive_id' => isset($value['return_receive_id']) ? $value['return_receive_id'] : null,
                    'return_type' => isset($value['return_type']) ? $value['return_type'] : null,
                    'organization_id' => $creditNote->organization_id,
                    'item_id' => $value['item_id'],
                    'warehouse_id' => $value['warehouse_id'],
                    'status' => 1,
                    'extra_description' => isset($value['extra_description']) ? $value['extra_description'] : null,
                    'sort_order' => isset($value['sort_order']) ? $value['sort_order'] : 0,
                    'adjustment_amount' => $value['adjustment_amount'],
                    'adjustment' => $value['adjustment'] ? $value['adjustment'] : 0,
                    'adjustement_criteria' => $value['adjustement_criteria'],
                    'quantity_processed' => $value['quantity_processed'],
                    'invoice_item_details_id' => ($value['invoice_item_detail_id']) ? $value['invoice_item_detail_id'] : null,
                    'platform_type' => config('app.platform_type'),
                ]);
                if(isset($data['status']) && $data['status'] !== 'draft' && $data['status'] !==  'void'){
                    AddItemSoldQuantity($organizationId,$value['item_id'],$value['quantity_processed'],'decrement');
                }
                if(isset($data['status']) && $data['status'] == 'open' ) {
                    $this->updateStockQuantity(
                        $creditNote->organization_id,
                        $value['warehouse_id'],
                        'increment',
                        $value['item_id'],
                        $value['quantity_processed']
                    );
                    $this->updatePhysicalStockQuantity(
                        $creditNote->organization_id,
                        $value['warehouse_id'],
                        'increment',
                        $value['item_id'],
                        $value['quantity_processed']
                    );
                }
            }
        }
        $organization = Organization::where('id', request()->_current_user->current_organization_id)->with('baseCurrency')->first();
        $this->logActivity(
            $creditNote,
            'created',
            'Credit Note created for ' . $organization->baseCurrency->symbol . $creditNote->issued_credits . '.'
        );
        if(isset($data['status']) && $data['status'] == 'open' ){
            $this->handleJournalEntry($creditNote->id, request()->get('_current_user')->current_organization_id, $creditNote,
                $creditNote->customer_id, request()->get('_current_user')->id,'store',$creditNote->status);
        }
        DB::commit();
        return $creditNote;
    }

    /**
     * Updates stock quantity
     *
     * @param $itemId
     * @param $warehouseId
     * @param $adjustmentType
     * @param $quantityType
     * @param $adjustedQuantity
     */
    public static function updateStockQuantity($org_id, $warehouseId, $adjustmentType,  $itemId, $adjustedQuantity)
    {
        $stock = Stock::where('item_id', $itemId)
            ->where('warehouse_id', $warehouseId)
            ->where('organization_id', $org_id)
            ->first();
        if($stock != null){
            if ($adjustmentType == 'increment') {
                $stock->update([
                    //'physical_quantity' =>  $stock->physical_quantity + $adjustedQuantity,
                    'accounting_quantity' => $stock->accounting_quantity + $adjustedQuantity
                ]);
            }else if ($adjustmentType == 'decrement') {
                $stock->update([
                    //'physical_quantity' => $stock->physical_quantity - $adjustedQuantity ,
                    'accounting_quantity' => $stock->accounting_quantity - $adjustedQuantity
                ]);
            }
        }
    }

    public static function updatePhysicalStockQuantity($org_id,$warehouseId,$adjustmentType,$itemId,$adjustedQuantity,$purpose=' credit-note mark as open')
    {
        $stock = Stock::where('item_id', $itemId)
            ->where('warehouse_id', $warehouseId)
            ->where('organization_id', $org_id)
            ->first();
        if($stock != null){
            Item::updateItemAvailableForSaleStock($itemId,$adjustedQuantity,$adjustmentType);
            if ($adjustmentType == 'increment') {
                $stock->update([
                    'physical_quantity' =>  $stock->physical_quantity + $adjustedQuantity,
                    //'accounting_quantity' => $stock->accounting_quantity + $adjustedQuantity
                ]);
            }else if ($adjustmentType == 'decrement') {
                $stock->update([
                    'physical_quantity' => $stock->physical_quantity - $adjustedQuantity ,
                    //'accounting_quantity' => $stock->accounting_quantity - $adjustedQuantity
                ]);
            }
        }
        /*$checkStore = Store::checkOrganizationStores(request()->get('_current_user')->current_organization_id);
        if($checkStore['wocom']) {
            with(new EcomService())->updateItemStockOnMarketPlaceFromItemAdjustmentOrCreditNote(
                $itemId,
                $org_id,
                request()->get('_current_user')->id,
                'woo-commerce',
                $purpose);
        }
        if($checkStore['shopify']) {
            with(new EcomService())->updateItemStockOnMarketPlaceFromItemAdjustmentOrCreditNote(
                $itemId,
                $org_id,
                request()->get('_current_user')->id,
                'shopify',
                $purpose);
        }*/
    }

    /**
     * get return receives create data
     *
     * @return mixed
     */
    public function getCreateData()
    {
        $orgid = request()->_current_user->current_organization_id;
        $date_range = isset(request()->date_range) ? request()->date_range : 'today';
        $start = request()->start;
        $end = request()->end;
        $organization = Organization::where('id',$orgid)->first();
        $createNewCn = CreditNotes::where(['invoice_id'=>request()->invoice_id,'status' => 'draft'])->exists();
        if($createNewCn){
            abort(422, 'Please change the "Draft" credit note to "Open", before proceeding.');
        }
        // for create credit note for a specific invoice (create new credit note with invoice_id)
        if (request()->invoice_id && request()->first_time == 'false') {
            $invoice = Invoice::where(['organization_id' => $orgid, 'id' => request()->invoice_id])
                //->whereNotIn('status', ['draft', 'void'])
                ->with(["customer",
                    "invoiceDetails" => function ($query) {
                        $query->setEagerLoads([
                            'item' =>
                                function ($query) {
                                    $query->setEagerLoads([]);
                                },
                            'tax' => function ($query) {
                                $query->setEagerLoads([]);
                            },
                            'warehouses' => function ($query) {
                                $query->setEagerLoads([]);
                            },
                            'salesOrderItemDetail' => function ($query) {
                                $query->setEagerLoads([]);
                            }
                        ]);
                    }])
                ->first();
            if (!$invoice) {
                abort(422, "Invoice not found.");
            }
            if ($invoice->status == 'draft' || $invoice->status == 'void') {
                abort(422, "Credit Notes can not be add against draft/void Invoice.");
            }
            if($invoice){
                $SONumbers = array();
                foreach($invoice->invoiceDetails as $invDetail){
                    if(in_array($invDetail->sales_order_id, $SONumbers) === false){
                        $SONumbers[] = $invDetail->sales_order_id;
                    }
                }
                $invoice->saleOrder = $invoice->saleOrders($SONumbers);
            }
            $legal = false;
            if(count($invoice->saleOrder) > 0) {
                foreach ($invoice->saleOrder as $key => $detail) {
                    $saleReturns = $detail->saleReturnHavingReceived($detail->id);

                    if($saleReturns){
                        $detail->saleReturn = $saleReturns;
                    }else{
                        $detail->saleReturn = [];
                    }
                    if (count($detail->saleReturn) > 0) {
                        foreach($detail->saleReturn as $rkey => $rdetail) {
                            if(count($rdetail->returnReceives) > 0){
                                $recTrue = false;
                                foreach($rdetail->returnReceives as $reckey => $recdetail){
                                    foreach($recdetail->returnReceivesDetails as $detkey => $detdetail){
                                        $wareHouseId = ($detdetail->target_warehouse_id != null) ? $detdetail->target_warehouse_id : $detdetail->warehouse_id;
                                        $rec = $invoice->allOrganCreditNotes($invoice->id, $detail->id, $rdetail->id, $recdetail->id, $detdetail->item_id, $wareHouseId);
                                        if(count($rec) > 0){
                                            $recdetail->returnReceivesDetails->forget($detkey);
                                        }else {
                                            //Check sale return and return receive is compensated with credit note
                                            $checkSaleReturnCompensated = $invoice->allOrganCreditNotesCompensated($detail->id, $rdetail->id, $recdetail->id, $detdetail->item_id, $wareHouseId);
                                            if(count($checkSaleReturnCompensated) > 0){
                                                if($rdetail["sales_return_status"] == "closed" && $checkSaleReturnCompensated[0]['quantity_processed'] === $rdetail["return_quantity"]){
                                                    $recdetail->returnReceivesDetails->forget($detkey);
                                                    continue;
                                                }
                                            }

                                            $selInvoiceDetail = InvoiceItemDetail::where(['invoice_id'=>$invoice->id, 'item_id' => $detdetail->item_id, 'sales_order_id' => $detail->id, 'sales_order_item_detail_id' => $detdetail->sales_order_item_detail_id])->first();
                                            if($selInvoiceDetail){
                                                $itemExist = $invoice->itemInInvoiceCreditNote($invoice->id, $detdetail->item_id);
                                            }else{
                                                $itemExist = $invoice->itemInInvoiceCreditNote($invoice->id, $detdetail->item_id);
                                            }

                                            if ($itemExist == "not exist") {
                                                $recdetail->returnReceivesDetails->forget($detkey);
                                            } else if ($itemExist == "exist"){
                                                $recTrue = true;
                                            }
                                        }
                                    }
                                    $forChangeReceiveDet = array();
                                    for($p=0; count($forChangeReceiveDet) < count($recdetail->returnReceivesDetails); $p++){
                                        if(isset($recdetail->returnReceivesDetails[$p])) {
                                            $forChangeReceiveDet[] = $recdetail->returnReceivesDetails[$p];
                                        }
                                    }
                                    $finalReceiveDet = array_values($forChangeReceiveDet);

                                    unset($recdetail->returnReceivesDetails);
                                    unset($recdetail->return_receives_details);
                                    $recdetail->setAttribute("returnReceivesDetails", $finalReceiveDet);
                                    $recdetail->setAttribute("return_receives_details", $finalReceiveDet);

                                    if(count($recdetail->returnReceivesDetails) > 0){
                                        continue;
                                    }else{
                                        $rdetail->returnReceives->forget($reckey);
                                    }
                                }
                                $forChangeReceive = array();
                                for($k=0; count($forChangeReceive) < count($rdetail->returnReceives); $k++){
                                    if(isset($rdetail->returnReceives[$k])) {
                                        $forChangeReceive[] = $rdetail->returnReceives[$k];
                                    }
                                }
                                $finalReceive = array_values($forChangeReceive);

                                unset($rdetail->returnReceives);
                                unset($rdetail->return_receives);
                                $rdetail->setAttribute("returnReceives", $finalReceive);
                                $rdetail->setAttribute("return_receives", $finalReceive);

                                if($recTrue == true && $legal == false && count($rdetail->return_receives) > 0){
                                    $legal = true;
                                    continue;
                                }
                            }else if($legal == true){
                                $forChangeReceive = array();
                                for($k=0; count($forChangeReceive) < count($rdetail->returnReceives); $k++){
                                    if(isset($rdetail->returnReceives[$k])) {
                                        $forChangeReceive[] = $rdetail->returnReceives[$k];
                                    }
                                }
                                $finalReceive = array_values($forChangeReceive);

                                unset($rdetail->returnReceives);
                                unset($rdetail->return_receives);
                                $rdetail->setAttribute("returnReceives", $finalReceive);
                                $rdetail->setAttribute("return_receives", $finalReceive);
                                continue;
                            }

                            if(count($rdetail->returnReceives) > 0){
                                continue;
                            }else{
                                $detail->saleReturn->forget($rkey);
                            }
                        }

                        $forChangeSaleRet = array();
                        for($n=0; count($forChangeSaleRet) < count($detail->saleReturn); $n++){
                            if(isset($detail->saleReturn[$n])) {
                                $forChangeSaleRet[] = $detail->saleReturn[$n];
                            }
                        }
                        $finalSaleRet = array_values($forChangeSaleRet);

                        unset($detail->saleReturn);
                        unset($detail->sale_return);
                        $detail->setAttribute("saleReturn", $finalSaleRet);
                        $detail->setAttribute("sale_return", $finalSaleRet);

                        if(count($detail->saleReturn) > 0){
                            continue;
                        }else{
                            $invoice->saleOrder->forget($key);
                        }
                    }else{
                        $invoice->saleOrder->forget($key);
                    }
                    if($legal == false){
                        $invoice->saleOrder->forget($key);
                    }
                }
                $forChangeSaleOrder = array();
                for($j=0; count($forChangeSaleOrder) < count($invoice->saleOrder); $j++){
                    if(isset($invoice->saleOrder[$j])) {
                        $forChangeSaleOrder[] = $invoice->saleOrder[$j];
                    }
                }
                $finalSaleOrder = array_values($forChangeSaleOrder);
                unset($invoice->saleOrder);
                $invoice->setAttribute("saleOrder", $finalSaleOrder);
            }
            if(count($invoice->saleOrder) === 0){
                $recTrue = false;
                $recQuantity = array();
                foreach($invoice->invoiceDetails as $reckey => $detail){
                    if($detail->sales_order_id !== null){
                        $invoice->invoiceDetails->forget($reckey);
                        continue;
                    }
                    $rec = $invoice->allOrganCreditNotesWithoutSO($invoice->id, $detail->item_id, $detail->warehouse_id, $detail->id);

                    if(count($rec) > 0){
                        foreach($rec as $recAlone){
                            if(isset($recQuantity[$detail->id])){
                                $recQuantity[$detail->id] = $recQuantity[$detail->id] + $recAlone->quantity_processed;
                            }else{
                                $recQuantity[$detail->id] = $recAlone->quantity_processed;
                            }
                        }

                        if($recQuantity[$detail->id] == $detail->quantity){
                            $invoice->invoiceDetails->forget($reckey);
                        }else if($recQuantity[$detail->id] < $detail->quantity){
                            $detail->quantity = $detail->quantity - $recQuantity[$detail->id];
                        }
                    }
                    else{
                        $recTrue = true;
                    }
                }
                $forChangeDec = array();
                for($m=0; count($forChangeDec) < count($invoice->invoiceDetails); $m++){
                    if(isset($invoice->invoiceDetails[$m])) {
                        $forChangeDec[] = $invoice->invoiceDetails[$m];
                    }
                }
                $finalDec = array_values($forChangeDec);
                unset($invoice->invoiceDetails);
                unset($invoice->invoice_details);
                $invoice->setAttribute("invoiceDetails", $finalDec);
                $invoice->setAttribute("invoice_details", $finalDec);
                if($recTrue == true && $legal == false && count($invoice->invoiceDetails) > 0){
                    $legal = true;
                }
            }
            $totalIssueAbleCredits = CreditNotes::where(['invoice_id'=>request()->invoice_id, 'organization_id'=>$orgid])->sum('issued_credits');
            $invoice->total_issue_able_credits =  formatNumber(($invoice->total - $totalIssueAbleCredits),'price');
            $invoice->total_payments = formatNumber(($invoice->total - $invoice->payment_due),'price');
            $remaining_credits = formatNumber(($invoice->total - $totalIssueAbleCredits),'price');
            if($remaining_credits <= 0){
                abort(422, "Oops, Some problem there. This invoice is not valid for creating a credit note.");
            }
            $invoice->billing_address = json_decode($invoice->billing_address);
            $invoice->shipping_address = json_decode($invoice->shipping_address);
            return [
                'credit_note_no' => CreditNotes::getNextCreditNo($orgid),
                'invoice' => $invoice,
                'warehouse_list' => $this->warehouseService->listByName(),
                'preferences' => $this->preferenceService->getSalesReturnPolicyPreference()->preferences,
                //'currency' => with(new OrganizationService())->getBaseCurrency(request()->get('_current_user')->current_organization_id),
                'currency' => Currency::getCurrency($invoice->currency_id,$orgid)
            ];
        }
        // check all invoices which are available for credit notes (create new credit note without invoice_id)
        else if (request()->invoice_id && request()->first_time == 'true') {
            return $this->invoicesList(request()->invoice_id,'invoice');
        }
        // get invoices against selected customer
        else if(request()->customer_id){
            return $this->invoicesList(request()->customer_id,'customer', $date_range ,$start, $end);
        }
        else{
            return [
                // credit_notes_no is converted to credit_note_no on demand ko FE developer Ahmad hassan
                'credit_note_no' => CreditNotes::getNextCreditNo($orgid),
                'warehouse_list' => $this->warehouseService->listByName(),
                'preferences' => $this->preferenceService->getSalesReturnPolicyPreference()->preferences,
                'currency' => $organization->baseCurrency
            ];
        }
    }

    /**
     * return invoices list for Credit Notes
     * @param $id
     * @param $type
     * @param $date_range
     * @param $start
     * @param $end
     * @return array
     */
    public function invoicesList($id,$type,$date_range = 'today', $start = null, $end = null)
    {
        $salesReturnPreference = $this->preferenceService->getSalesReturnPolicyPreference()->preferences;
        $invoices = Invoice::where('organization_id', request()->_current_user->current_organization_id)
            ->whereNull('deleted_at')
            ->whereNotIn('status', ['draft', 'void'])
            ->with("invoiceDetails");
        switch ($type){
            case 'invoice':
                $invoices = $invoices->where('id',$id)->with("customer");
                break;
            case 'customer':
                $invoices = $invoices->where('customer_id',$id);
                break;
        }
        if(isset($date_range) && $date_range != null){
            $date = date("Y-m-d");
            $dateRange = DateRangeFilter($date_range, $date, $start, $end);
            if ($dateRange['start'] === $dateRange['end']) {
                $invoices->whereDate('invoice_date', $dateRange['start'])->get()->toArray();
            } else {
                $invoices->whereBetween('invoice_date', [$dateRange['start'], $dateRange['end']])->get()->toArray();
            }
        }
        $invoices = $invoices->distinct()->get();

        foreach ($invoices as $invoice){
            $SONumbers = array();
            foreach($invoice->invoiceDetails as $invDetail){
                if(in_array($invDetail->sales_order_id, $SONumbers) === false){
                    $SONumbers[] = $invDetail->sales_order_id;
                }
            }
            $invoice->saleOrder = $invoice->saleOrders($SONumbers);
            unset($SONumbers);
        }


        foreach ($invoices as $ikey => $invoice){
            $legal = false;
            if(count($invoice->saleOrder) > 0) {
                foreach ($invoice->saleOrder as $key => $detail) {
                    $saleReturns = $detail->saleReturnHavingReceived($detail->id);

                    if($saleReturns){
                        //$invoice->saleOrder[$key]->sale_return = $saleReturns;
                        $detail->saleReturn = $saleReturns;
                    }else{
                        //$invoice->saleOrder[$key]->sale_return = [];
                        $detail->saleReturn = [];
                    }
                    if (count($detail->saleReturn) > 0) {
                        foreach($detail->saleReturn as $rkey=>$rdetail) {
                            if(count($rdetail->returnReceives) > 0){
                                $recTrue = false;
                                foreach($rdetail->returnReceives as $reckey => $recdetail){
                                    foreach($recdetail->returnReceivesDetails as $detkey => $detdetail){
                                        $rec = $invoice->allOrganCreditNotes($invoice->id, $detail->id, $rdetail->id, $recdetail->id, $detdetail->item_id, $detdetail->warehouse_id);
                                        if(count($rec) > 0){
                                            $recdetail->returnReceivesDetails->forget($detkey);
                                        }else {
                                            $itemExist = $invoice->itemInInvoiceCreditNote($invoice->id, $detdetail->item_id);
                                            if ($itemExist == "not exist") {
                                                $recdetail->returnReceivesDetails->forget($detkey);
                                            } else if ($itemExist == "exist"){
                                                $recTrue = true;
                                            }
                                        }
                                    }

                                    $forChangeReceiveDet = array();
                                    for($p=0; count($forChangeReceiveDet) < count($recdetail->returnReceivesDetails); $p++){
                                        if(isset($recdetail->returnReceivesDetails[$p])) {
                                            $forChangeReceiveDet[] = $recdetail->returnReceivesDetails[$p];
                                        }
                                    }
                                    $finalReceiveDet = array_values($forChangeReceiveDet);
                                    //$recdetail->returnReceivesDetails = $finalReceiveDet;

                                    unset($recdetail->returnReceivesDetails);
                                    unset($recdetail->return_receives_details);
                                    $recdetail->setAttribute("returnReceivesDetails", $finalReceiveDet);
                                    $recdetail->setAttribute("return_receives_details", $finalReceiveDet);

                                    if(count($recdetail->returnReceivesDetails) > 0){
                                        continue;
                                    }else{
                                        $rdetail->returnReceives->forget($reckey);
                                    }
                                }
                                $forChangeReceive = array();
                                for($k=0; count($forChangeReceive) < count($rdetail->returnReceives); $k++){
                                    if(isset($rdetail->returnReceives[$k])) {
                                        $forChangeReceive[] = $rdetail->returnReceives[$k];
                                    }
                                }
                                $finalReceive = array_values($forChangeReceive);
                                //$rdetail->return_receives = $finalReceive;

                                unset($rdetail->returnReceives);
                                unset($rdetail->return_receives);
                                $rdetail->setAttribute("returnReceives", $finalReceive);
                                $rdetail->setAttribute("return_receives", $finalReceive);

                                if($recTrue == true && $legal == false && count($rdetail->return_receives) > 0){
                                    $legal = true;
                                    continue;
                                }
                            }else if($legal == true){
                                $forChangeReceive = array();
                                for($k=0; count($forChangeReceive) < count($rdetail->returnReceives); $k++){
                                    if(isset($rdetail->returnReceives[$k])) {
                                        $forChangeReceive[] = $rdetail->returnReceives[$k];
                                    }
                                }
                                $finalReceive = array_values($forChangeReceive);
                                //$rdetail->return_receives = $finalReceive;

                                unset($rdetail->returnReceives);
                                unset($rdetail->return_receives);
                                $rdetail->setAttribute("returnReceives", $finalReceive);
                                $rdetail->setAttribute("return_receives", $finalReceive);
                                continue;
                            }

                            if(count($rdetail->returnReceives) > 0){
                                continue;
                            }else{
                                $detail->saleReturn->forget($rkey);
                            }
                        }

                        $forChangeSaleRet = array();
                        for($n=0; count($forChangeSaleRet) < count($detail->saleReturn); $n++){
                            if(isset($detail->saleReturn[$n])) {
                                $forChangeSaleRet[] = $detail->saleReturn[$n];
                            }
                        }
                        $finalSaleRet = array_values($forChangeSaleRet);
                        //$detail->saleReturn = $finalSaleRet;

                        unset($detail->saleReturn);
                        unset($detail->sale_return);
                        $detail->setAttribute("saleReturn", $finalSaleRet);
                        $detail->setAttribute("sale_return", $finalSaleRet);

                        if(count($detail->saleReturn) > 0){
                            continue;
                        }else{
                            $invoice->saleOrder->forget($key);
                        }
                    }else{
                        $invoice->saleOrder->forget($key);
                    }

                    if($legal == false){
                        $invoice->saleOrder->forget($key);
                    }
                }

                $forChangeSaleOrder = array();
                for($j=0; count($forChangeSaleOrder) < count($invoice->saleOrder); $j++){
                    if(isset($invoice->saleOrder[$j])) {
                        $forChangeSaleOrder[] = $invoice->saleOrder[$j];
                    }
                }
                $finalSaleOrder = array_values($forChangeSaleOrder);
                //$invoice->saleOrder = $finalSaleOrder;

                unset($invoice->saleOrder);
                $invoice->setAttribute("saleOrder", $finalSaleOrder);
            }else{
                $recTrue = false;
                $recQuantity = array();
                foreach($invoice->invoiceDetails as $reckey => $detail){
                    if($detail->sales_order_id !== null){
                        $invoice->invoiceDetails->forget($reckey);
                        continue;
                    }
                    $rec = $invoice->allOrganCreditNotesWithoutSO($invoice->id, $detail->item_id, $detail->warehouse_id, $detail->id);

                    if(count($rec) > 0){
                        foreach($rec as $recAlone){
                            if(isset($recQuantity[$detail->id])){
                                $recQuantity[$detail->id] = $recQuantity[$detail->id] + $recAlone->quantity_processed;
                            }else{
                                $recQuantity[$detail->id] = $recAlone->quantity_processed;
                            }
                        }

                        if($recQuantity[$detail->id] == $detail->quantity){
                            $invoice->invoiceDetails->forget($reckey);
                        }else if($recQuantity[$detail->id] < $detail->quantity){
                            $detail->quantity = $detail->quantity - $recQuantity[$detail->id];
                        }
                    }
                    else{
                        $recTrue = true;
                    }
                }

                $forChangeDec = array();
                for($m=0; count($forChangeDec) < count($invoice->invoiceDetails); $m++){
                    if(isset($invoice->invoiceDetails[$m])) {
                        $forChangeDec[] = $invoice->invoiceDetails[$m];
                    }
                }
                $finalDec = array_values($forChangeDec);
                $invoice->invoice_details = $finalDec;
                //$invoice->invoiceDetails = $finalDec;

                unset($invoice->invoiceDetails);
                unset($invoice->invoice_details);
                $invoice->setAttribute("invoiceDetails", $finalDec);
                $invoice->setAttribute("invoice_details", $finalDec);

                if($recTrue == true && $legal == false && count($invoice->invoice_details) > 0){
                    //if($recTrue == true && $legal == false && count($invoice->invoiceDetails) > 0){
                    $legal = true;
                    continue;
                }
            }
            if($legal === false){
                //unset($invoice);
                //$invoices->forget($ikey);
                $invoices[$ikey]->setAttribute("invoiceDetails", null);
                //$invoices[$ikey]->setAttribute("invoice_details", null);

                //$invoices[$ikey]->invoiceDetails->forget($ikey);
                //$invoices[$ikey]->invoice_details->forget($ikey);

            }
        }
        //exit();

        $forChange = array();
        for($i=0; count($forChange) < count($invoices); $i++){
            if(isset($invoices[$i])) {
                $forChange[] = $invoices[$i];
            }
        }
        $final = array_values($forChange);
        $invoices = $final;

        $contacts = Invoice::select('contacts.id', 'contacts.display_name')
            ->leftJoin('contacts', 'invoices.customer_id', '=', 'contacts.id')
            ->where('contacts.contact_type_id', '=', 2)
            ->where('contacts.organization_id', request()->_current_user->current_organization_id)
            ->whereNull('contacts.deleted_at')
            ->whereNotIn('invoices.status', ['draft'])
            ->where('invoices.organization_id', request()->_current_user->current_organization_id)
            ->whereNull('invoices.deleted_at')
            ->distinct()
            ->get();

        foreach($contacts as $contact){
            $sel_invoices = array();
            foreach($invoices as $sl){
                if($sl->customer_id == $contact->id){
                    $sel_invoices[] = $sl;
                }
            }
            $contact->setAttribute('invoice_list', $sel_invoices);
        }

        $contact_final = array();
        foreach($contacts as $contact){
            if(count($contact->invoice_list) > 0){
                $contact_final[] = $contact;
            }
        }
        $finalInvoices = [];
        // for decoding billing address and shipping address of invoices
        foreach ($invoices as $key=>$inv){
            $inv->billing_address = json_decode($inv->billing_address);
            $inv->shipping_address = json_decode($inv->shipping_address);
            $totalIssueAbleCredits = CreditNotes::where(['invoice_id'=>$inv->id, 'organization_id'=>request()->_current_user->current_organization_id])->sum('issued_credits');
            $inv->total_issue_able_credits =  formatNumber(($inv->total - $totalIssueAbleCredits),'price');
            $inv->total_payments = formatNumber(($inv->total - $inv->payment_due),'price');
            $remaining_credits = formatNumber(($inv->total - $totalIssueAbleCredits),'price');

            //for checking if inoice is already used in Credit note
            $showInvoice = with(new InvoiceService())->InvoiceCreditNotesList($inv->id);
            if($showInvoice['show_add_button'] === true){
                $finalInvoices[] = $inv;
            }

        }
        if($type == 'customer'){
            return [
                // credit_notes_no is converted to credit_note_no on demand ko FE developer Ahmad hassan
                'credit_note_no' => CreditNotes::getNextCreditNo(request()->_current_user->current_organization_id),
                'invoice_list' => $finalInvoices,
                'preferences' => $salesReturnPreference,
                'currency' => with(new OrganizationService())->getBaseCurrency(request()->get('_current_user')->current_organization_id)
            ];
        }elseif ($type == 'invoice'){
            return [
                // credit_notes_no is converted to credit_note_no on demand ko FE developer Ahmad hassan
                'credit_note_no' => CreditNotes::getNextCreditNo(request()->_current_user->current_organization_id),
                'invoice_list' => $finalInvoices,
                'contacts' => $contact_final,
                'preferences' => $salesReturnPreference,
                'currency' => with(new OrganizationService())->getBaseCurrency(request()->get('_current_user')->current_organization_id)
            ];
        }
    }

    /**
     * get credit note details
     *
     * @param integer $id
     * @return mixed
     */
    public function show($id)
    {
        $organizationId = request()->_current_user->current_organization_id;
        //$salesReturnPreference = $this->preferenceService->getSalesReturnPolicyPreference()->preferences;

        $creditNote = CreditNotes::where([
            'organization_id'=>request()->_current_user->current_organization_id,
            'deleted_at'=>null
        ])
            ->where('id', $id)
            //->whereIn('status', ['draft', 'open', 'void'])
            ->with(['saleOrder', 'creditNoteDetails'  => function ($query) {
                $query->setEagerLoads([
                    'invoice_item_detail' =>
                        function ($query) {
                            $query->select('id','rate','quantity','item_id', 'extra_description','amount');
                        },
                    'items' =>
                        function ($query) {
                            $query->select('id','name','unit','images', 'sku');
                        },

                ]);
            }])
            ->first();

        if (!$creditNote) {
            abort(422, "Credit Note not found.");
        }
        $creditNote->attachments = Attachment::getAttachments($organizationId,$id,'credit-notes');

        /*if ($creditNote->status == "void") {
            abort(422, "Credit Note with void status can not be viewable.");
        }*/

        $invoice = null;

        if($creditNote){
            $invoice = Invoice::where([
                'organization_id'=>request()->_current_user->current_organization_id,
                'id'=>$creditNote->invoice_id,
                'deleted_at'=>null
            ])
                ->whereNotIn('status', ['draft', 'void'])
                ->with(["customer",
                    "invoiceDetails" => function ($query) {
                        $query->setEagerLoads([
                            'item' =>
                                function ($query) {
                                    $query->setEagerLoads([]);
                                },
                            'tax' => function ($query) {
                                $query->setEagerLoads([]);
                            },
                            'warehouses' => function ($query) {
                                $query->setEagerLoads([]);
                            },
                            'salesOrderItemDetail' => function ($query) {
                                $query->setEagerLoads([]);
                            }
                        ]);
                    }])
                ->distinct()
                ->first();
            $invoice['billing_address'] =  json_decode($invoice['billing_address'] ,true);
            $invoice['shipping_address'] =  json_decode($invoice['shipping_address'], true );
            if (!$invoice) {
                abort(422, "Credit Notes can not be update against void Invoice.");
            }

            if($invoice){
                $SONumbers = array();
                foreach($invoice->invoiceDetails as $invDetail){
                    if(in_array($invDetail->sales_order_id, $SONumbers) === false){
                        $SONumbers[] = $invDetail->sales_order_id;
                    }
                }
                $invoice->saleOrder = $invoice->saleOrders($SONumbers);
            }

            $saleReturn = [];
            foreach($creditNote->creditNoteDetails as $key => $det){
                $saleReturn[] = $det->sale_return_id;
            }

            if($creditNote->saleOrder){
                if(count($creditNote->saleOrder->saleReturn) > 0){
                    foreach($creditNote->saleOrder->saleReturn as $SRKey => $SR){
                        if(in_array($SR->id, $saleReturn) === false){
                            $creditNote->saleOrder->saleReturn->forget($SRKey);
                        }else if(count($SR->returnReceives) > 0){
                            foreach($SR->returnReceives as $RRKey => $RR){

                                foreach($RR->returnReceivesDetails as $RRDKey => $detdetail){
                                    $wareHouseId = ($detdetail->target_warehouse_id != null) ? $detdetail->target_warehouse_id : $detdetail->warehouse_id;
                                    $rec = $invoice->allOrganCreditNotes($invoice->id, $creditNote->saleOrder->id, $SR->id, $RR->id, $detdetail->item_id, $wareHouseId);
                                    if(count($rec) > 0){
                                        $selInvoiceDetail = InvoiceItemDetail::where(['invoice_id'=>$invoice->id, 'item_id' => $detdetail->item_id, 'sales_order_id' => $creditNote->saleOrder->id, 'sales_order_item_detail_id' => $detdetail->sales_order_item_detail_id])->first();
                                        if($selInvoiceDetail){
                                            $itemExist = $invoice->itemInInvoiceCreditNote($invoice->id, $detdetail->item_id);
                                        }else{
                                            $itemExist = $invoice->itemInInvoiceCreditNote($invoice->id, $detdetail->item_id);
                                        }

                                        if ($itemExist == "not exist") {
                                            $RR->returnReceivesDetails->forget($RRDKey);
                                        } else if ($itemExist == "exist"){
                                            $recTrue = true;
                                        }
                                    }else {
                                        $RR->returnReceivesDetails->forget($RRDKey);
                                    }
                                }

                                $forChangeReceiveDet = array();
                                for($p=0; count($forChangeReceiveDet) < count($RR->returnReceivesDetails); $p++){
                                    if(isset($RR->returnReceivesDetails[$p])) {
                                        $forChangeReceiveDet[] = $RR->returnReceivesDetails[$p];
                                    }
                                }
                                $finalReceiveDet = array_values($forChangeReceiveDet);
                                $RR->returnReceivesDetails = $finalReceiveDet;

                                if(count($RR->returnReceivesDetails) > 0){
                                    continue;
                                }else{
                                    $SR->returnReceives->forget($RRKey);
                                }
                            }
                        }

                        $forChangeReceive = array();
                        for($k=0; count($forChangeReceive) < count($SR->returnReceives); $k++){
                            if(isset($SR->returnReceives[$k])) {
                                $forChangeReceive[] = $SR->returnReceives[$k];
                            }
                        }
                        $finalReceive = array_values($forChangeReceive);
                        //$SR->return_receives = $finalReceive;

                        unset($SR->returnReceives);
                        unset($SR->return_receives);
                        $SR->setAttribute("returnReceives", $finalReceive);
                        $SR->setAttribute("return_receives", $finalReceive);


                        if(count($SR->returnReceives) > 0){
                            continue;
                        }else{
                            $creditNote->saleOrder->saleReturn->forget($SRKey);
                        }
                    }

                    $forChangeSaleRet = array();
                    for($n=0; count($forChangeSaleRet) < count($creditNote->saleOrder->saleReturn); $n++){
                        if(isset($creditNote->saleOrder->saleReturn[$n])) {
                            $forChangeSaleRet[] = $creditNote->saleOrder->saleReturn[$n];
                        }
                    }
                    $finalSaleRet = array_values($forChangeSaleRet);
                    $creditNote->saleOrder->saleReturn = $finalSaleRet;
                }

                if(isset($creditNote->saleOrder->saleReturn)){
                }else{
                    $creditNote->saleOrder->forget(0);
                }
            }

            if(count($invoice->saleOrder) === 0){
                $recTrue = false;
                $recQuantity = array();
                foreach($invoice->invoiceDetails as $reckey => $detail){
                    $rec = $invoice->allOrganCreditNotesWithoutSO($invoice->id, $detail->item_id, $detail->warehouse_id, $detail->id);
                    if(count($rec) > 0){
                        $recItem = false;
                        foreach($rec as $recAlone){
                            if(isset($recQuantity[$detail->id])){
                                $recQuantity[$detail->id] = $recQuantity[$detail->id] + $recAlone->quantity_processed;
                            }else{
                                $recQuantity[$detail->id] = $recAlone->quantity_processed;
                            }
                        }

                        foreach ($creditNote->creditNoteDetails as $ndetails){
                            if(($ndetails->item_id == $detail->item_id) && ($ndetails->warehouse_id == $detail->warehouse_id)){
                                $recTrue = true;
                                $recItem = true;
                            }

                            /*if(isset($recQuantity[$detail->id]) && $recQuantity[$detail->id] === $detail->quantity){
                              $creditNote->creditNoteDetails->forget($reckey);
                            }*/
                            if(isset($recQuantity[$detail->id]) && $detail->id === $ndetails->invoice_item_details_id){
                                $detail->quantity = $detail->quantity - ($recQuantity[$detail->id] - $ndetails->quantity_processed);
                            }
                        }

                        if($recItem === false){
                            $invoice->invoiceDetails->forget($reckey);
                        }
                    }else{
                        $invoice->invoiceDetails->forget($reckey);
                    }
                }
                $forChangeDec = array();
                for($m=0; count($forChangeDec) < count($invoice->invoiceDetails); $m++){
                    if(isset($invoice->invoiceDetails[$m])) {
                        $forChangeDec[] = $invoice->invoiceDetails[$m];
                    }
                }
                $finalDec = array_values($forChangeDec);
                //$invoice->invoice_details = $finalDec;
                //$invoice->invoiceDetails = $finalDec;
                unset($invoice->invoiceDetails);
                unset($invoice->invoice_details);
                $invoice->setAttribute("invoice_details", $finalDec);
//                $invoice->setAttribute("invoiceDetails", $finalDec);
            }

            $invoice->setAttribute("creditNote", $creditNote);

            /*foreach ($salesReturn->salesReturnDetails as $key => $detail){
                if($detail->quantity > 0){
                    $return_receive = ReturnReceiveDetails::getReturnReceiveDetail(request()->get('_current_user')->current_organization_id, $salesReturn->id, $detail->item_id, $id);

                    if($return_receive){
                        //var_dump($return_receive->id);
                        //var_dump($detail->item_id);
                        $receivedQuantity = 0;
                        $remainingReceived = 0;
                        $all_return_receives = ReturnReceiveDetails::getAllReturnReceivesDetails(request()->get('_current_user')->current_organization_id, $salesReturn->id, $detail->item_id, null);
                        $current_return_receive = ReturnReceiveDetails::getAllReturnReceivesDetails(request()->get('_current_user')->current_organization_id, $salesReturn->id, $detail->item_id, $id);
                        //var_dump($current_return_receive);
                        foreach($all_return_receives as $ret){
                            $receivedQuantity = $receivedQuantity + $ret->quantity;
                        }
                        $remainingReceived = $detail->quantity - $receivedQuantity;
                        $detail->setAttribute("received_quantity", $receivedQuantity);
                        $detail->setAttribute("remaining_quantity", $remainingReceived);
                        if(isset($current_return_receive[0]->quantity)){
                            $detail->setAttribute("current_quantity", $current_return_receive[0]->quantity);
                        }else{
                            $detail->setAttribute("current_quantity", 0);
                        }
                        //var_dump($receivedQuantity);
                        //var_dump($remainingReceived);
                        //dd($detail);
                    }else{
                        $salesReturn->salesReturnDetails->forget($key);
                    }
                }else{
                    $salesReturn->salesReturnDetails->forget($key);
                }
            }

            $forChange = array();
            for($i=0; $i <= count($salesReturn->salesReturnDetails); $i++){
                if(isset($salesReturn->salesReturnDetails[$i])){
                    $forChange[] = $salesReturn->salesReturnDetails[$i];
                }else{
                    continue;
                }
            }
            $final = array_values($forChange);
            $salesReturn->salesReturnDetails = $final;*/
        }

        if (!$creditNote) {
            abort(404, "Credit Note not found.");
        }

        $totalIssueAbleCredits = 0;
        $totalCredits = CreditNotes::where(['invoice_id'=>$creditNote->invoice_id, 'organization_id'=>request()->_current_user->current_organization_id])->get();
        if(count($totalCredits) > 0){
            foreach ($totalCredits as $totalCredit) {
                $totalIssueAbleCredits += $totalCredit->issued_credits;
            }
        }
        //$invoice->total_issue_able_credits =  formatNumber($totalIssueAbleCredits,'price');
        $invoice->total_issue_able_credits =  formatNumber(($invoice->total - $totalIssueAbleCredits),'price');
        $invoice->total_payments = formatNumber(($invoice->total - $invoice->payment_due),'price');
        //return $legal;
        $remaining_credits = formatNumber(($invoice->total - $totalIssueAbleCredits),'price');
        //if($legal == false){
        /*if($remaining_credits <= 0){
          abort(422, "Oops, Some problem there. This invoice is not valid for create credit note.");
        }*/
        $invoice->remaining_credits = $remaining_credits;
        //$invoice->base_currency = Currency::getOrganizationBaseCurrency();
        $invoice->base_currency = Currency::getCurrency($invoice->currency_id,$organizationId);
        return $invoice;
    }

    /**
     * get data for credit Note edit
     *
     * @param integer $id
     * @return mixed
     */
    public function getEditData($id)
    {
        $invoice = $this->show($id);
        if ($invoice->status == 'void') {
            abort(422, "Credit Notes of Void Invoice can not be edited.");
        }
        if($invoice->creditNote->status == 'partially applied' || $invoice->creditNote->status == 'consumed'){
            abort(422,"Credit Note with ".$invoice->creditNote->status. " status cannot be edited.");
        }
        $totalIssueAbleCredits = 0;
        $totalCredits = CreditNotes::where(['invoice_id'=>$invoice->id, 'organization_id'=>request()->_current_user->current_organization_id])
            ->whereNotIn('id',[$id])->get();
        if(count($totalCredits) > 0){
            foreach ($totalCredits as $totalCredit) {
                $totalIssueAbleCredits += $totalCredit->issued_credits;
            }
        }
        $invoice->total_issue_able_credits = $invoice->total - $totalIssueAbleCredits;
        //return [$invoice->creditNote->issued_credits];
        $salesReturnPreference = $this->preferenceService->getSalesReturnPolicyPreference()->preferences;

        return ([
            'invoice' => $invoice,
            'preferences' => $salesReturnPreference,
            'currency' => with(new OrganizationService())->getBaseCurrency(request()->get('_current_user')->current_organization_id),
            'warehouse_list' => $this->warehouseService->listByName(),
        ]);
    }

    /**
     * get return receives item list
     *
     * @param integer $id
     * @return mixed
     */
    /*public function getSalesReturnItemList($warehouseId)
    {
        return $items = Item::with([
            'stocks' => function ($query) {
                $query->setEagerLoads([]);
                $query->select(['id', 'item_id', 'warehouse_id', 'physical_quantity', 'accounting_quantity']);
            },
            'purchaseAccount' => function ($query) {
                $query->setEagerLoads([]);
            },
            'tax' => function ($query) {
                $query->setEagerLoads([]);
            }
        ])
            ->select('id', 'name', 'sku', 'unit', 'sales_unit_price', 'images', 'tax_id')
            ->where('is_active', 1)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->get();
    }*/

    /**
     * update Credit Note
     *
     * @param array $data
     * @param integer $creditNoteId
     * @return mixed
     */
    public function update($data, $creditNoteId)
    {
        $oldCreditNote = CreditNotes::where('id', $creditNoteId)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->with('creditNoteDetails')
            ->first();

        if(!$oldCreditNote){
            abort(422, "Credit Note is not found.");
        }

        if ($oldCreditNote->status == 'void') {
            abort(422, "Void Credit Note can not be edited.");
        }
        $organizationId = request()->_current_user->current_organization_id;

        $creditNote = CreditNotes::where([
            'organization_id'=>request()->_current_user->current_organization_id,
            'deleted_at'=>null
        ])
            ->where('id', $creditNoteId)
            ->whereIn('status', ['draft', 'open'])
            ->with(['creditNoteDetails'])
            ->get();

        $invoice = Invoice::where(['id'=>$data['invoice_id'],'organization_id'=>$organizationId])->first();
        $invoiceCustomerId  = $invoice->customer_id;
        if($invoiceCustomerId !== $data['customer_id']){
            abort(403,'Selected customer never belongs to this invoice');
        }
        checkInventoryDate($organizationId, date('Y-m-d H:i:s', strtotime($data['credit_note_date'])), 'Credit Note' );
        // get items ids of payload .
        foreach ($data['items'] as $key=>$item){
            //  get invoice items against invoice id ,organization_id and item id
            $invoiceItem = InvoiceItemDetail::where(['id'=>$item['invoice_item_detail_id'],'invoice_id'=>$data['invoice_id'],
                'item_id'=> $item['item_id'], 'organization_id'=>$organizationId])->first();

            $CNItemDetailsQuantity = CreditNoteDetails::where(['invoice_item_details_id'=>$item['invoice_item_detail_id'],'invoice_id'=>$data['invoice_id'],
                'item_id'=> $item['item_id'], 'organization_id'=>$organizationId])->sum('quantity_processed');
            $processedQuantity = (int)$invoiceItem->quantity - (int)$CNItemDetailsQuantity;
            $CNItem = CreditNoteDetails::where(['credit_note_id'=>$creditNoteId,'item_id'=>$item['item_id']])->first();
           $totalProcessedQuantity = $processedQuantity+$CNItem->quantity_processed;
            //check if invoice item id and payload item id match or not ,if not matched then abort it here .
            if(!$invoiceItem){
                abort(403, 'Some items may not be matched with invoice items.');
            }
            //check if CN item quantity is greater than invoice item quantity
            if($item['quantity_processed'] > $totalProcessedQuantity){
                abort(403, 'Credit note item quantity cannot be greater than invoice item quantity.');
            }
        }
        $status = 'draft';
        if($oldCreditNote->status == 'open'){
            $status = 'open';
        }if( isset($data['status']) && $data['status'] == 'open') {
            $status = 'open';
        }
        DB::beginTransaction();
        $creditNote = $oldCreditNote->update([
            'credit_note_date' => $data['credit_note_date'],
            'deductions' => formatNumber($data['deductions'],'price'),
            'issued_credits' => formatNumber($data['issued_credits'],'price'),
            'status' => $status, 'reference' => isset($data['reference']) ? $data['reference'] : null,
            'customer_note' => isset($data['customer_note']) ? $data['customer_note'] : null,
            'terms_and_condition' => isset($data['terms_and_condition']) ? $data['terms_and_condition'] : null,

        ]);

        $items = creditNoteDetails::where('credit_note_id', $oldCreditNote->id)->get();
        $oldItems = $items;
        foreach($items as $item){
            $item->delete();
        }

        if(count($data['items']) > 0) {
            $addedItems = array();
            foreach ($data['items'] as $value) {
                $addedCreditNotes = CreditNoteDetails::where(['invoice_id' => $oldCreditNote->invoice_id, 'item_id' => $value['item_id'], 'warehouse_id' => $value['warehouse_id'], 'organization_id' => $oldCreditNote->organization_id])->get();
                foreach ($addedCreditNotes as $addedCreditNote){
                    if(isset($addedCreditNote->id) && $addedCreditNote->quantity_processed === $value['quantity_processed']){
                        if(!in_array($addedCreditNote->invoice_item_details_id, $addedItems)){
                            $addedItems[] = $addedCreditNote->invoice_item_details_id;
                        }
                    }
                }
                //$invoiceDetailsId = InvoiceItemDetail::where(['invoice_id' => $oldCreditNote->invoice_id, 'item_id' => $value['item_id']])->first();
                $invoiceDetailsId = InvoiceItemDetail::where(['invoice_id' => $oldCreditNote->invoice_id, 'item_id' => $value['item_id'], 'warehouse_id' => $value['warehouse_id']])->whereNotIn('id', $addedItems)->first();
                $creditNoteDetails = creditNoteDetails::create([
                    'invoice_id' => $oldCreditNote->invoice_id,
                    'credit_note_id' => $oldCreditNote->id,
                    'sale_order_id' => $oldCreditNote->sale_order_id,
                    'credit_note_date' => $oldCreditNote->credit_note_date,
                    'sale_return_id' => $value['sale_return_id'],
                    'return_receive_id' => $value['return_receive_id'],
                    'return_type' => isset($value['return_type']) ? $value['return_type'] : null,
                    'organization_id' => $oldCreditNote->organization_id,
                    'item_id' => $value['item_id'],
                    'warehouse_id' => $value['warehouse_id'],
                    'status' => 1,
                    'sort_order' => isset($value['sort_order']) ? $value['sort_order'] : 0,
                    'adjustment_amount' => $value['adjustment_amount'],
                    'adjustment' => $value['adjustment'] ? $value['adjustment'] : 0,
                    'adjustement_criteria' => $value['adjustement_criteria'],
                    'quantity_processed' => $value['quantity_processed'],
                    'invoice_item_details_id' => ($value['invoice_item_detail_id']) ? $value['invoice_item_detail_id'] : null,
                    'extra_description' => isset($value['extra_description']) ? $value['extra_description'] : null,
                    'platform_type' => config('app.platform_type'),
                ]);
                if($oldCreditNote->status === 'draft'){
                    continue;
                }
                foreach($oldItems as $oldItem){
                    if($oldItem->invoice_id === $creditNoteDetails->invoice_id &&
                        $oldItem->credit_note_id === $creditNoteDetails->credit_note_id &&
                        $oldItem->sale_order_id === $creditNoteDetails->sale_order_id &&
                        $oldItem->return_receive_id === $creditNoteDetails->return_receive_id &&
                        $oldItem->item_id === $creditNoteDetails->item_id &&
                        $oldItem->warehouse_id === $creditNoteDetails->warehouse_id &&
                        $oldItem->invoice_item_details_id === $creditNoteDetails->invoice_item_details_id
                    ){
                        if($creditNoteDetails->return_receive_id !== null){
                            $salesReturn = SaleReturn::where([
                                'organization_id' => request()->_current_user->current_organization_id,
                                'id' => $oldItem['sale_return_id'],
                                'deleted_at' => null
                            ])
                                //->whereIn('sales_return_status', ['draft', 'open', 'receiving'])
                                ->with(['salesReturnDetails'])
                                ->with(['returnReceives'])
                                ->first();
                            if ($salesReturn->add_back_stock == 1) {
                                foreach ($salesReturn->returnReceives as $returnReceives) {
                                    if ($returnReceives->id == $oldItem['return_receive_id']) {
                                        foreach ($returnReceives->returnReceivesDetails as $detail) {
                                            $returnWarehouse = ($detail->target_warehouse_id != null) ? $detail->target_warehouse_id : $detail->warehouse_id;
                                            if ($detail->item_id == $oldItem['item_id'] && $returnWarehouse == $oldItem['warehouse_id']) {
                                                $this->updateStockQuantity(
                                                    $oldCreditNote->organization_id,
                                                    $oldItem->warehouse_id,
                                                    'decrement',
                                                    $oldItem->item_id,
                                                    $oldItem->quantity_processed
                                                );

                                                $this->updateStockQuantity(
                                                    $oldCreditNote->organization_id,
                                                    $creditNoteDetails->warehouse_id,
                                                    'increment',
                                                    $creditNoteDetails->item_id,
                                                    $creditNoteDetails->quantity_processed
                                                );
                                            }
                                        }
                                    }
                                }
                            }
                        }else{
                            $this->updateStockQuantity(
                                $oldCreditNote->organization_id,
                                $oldItem->warehouse_id,
                                'decrement',
                                $oldItem->item_id,
                                $oldItem->quantity_processed
                            );
                            $this->updatePhysicalStockQuantity(
                                $oldCreditNote->organization_id,
                                $oldItem->warehouse_id,
                                'decrement',
                                $oldItem->item_id,
                                $oldItem->quantity_processed,
                                ' credit-note update'
                            );
                            $this->updateStockQuantity(
                                $oldCreditNote->organization_id,
                                $creditNoteDetails->warehouse_id,
                                'increment',
                                $creditNoteDetails->item_id,
                                $creditNoteDetails->quantity_processed
                            );
                            $this->updatePhysicalStockQuantity(
                                $oldCreditNote->organization_id,
                                $creditNoteDetails->warehouse_id,
                                'increment',
                                $creditNoteDetails->item_id,
                                $creditNoteDetails->quantity_processed,
                                ' credit-note update'
                            );
                        }
                    }
                }
                if(isset($data['status']) && $data['status']  !== 'draft' && $data['status'] !==  'void'){
                    AddItemSoldQuantity($organizationId,$value['item_id'],$value['quantity_processed'],'decrement');
                }

            }
        }

        /*if($salesReturn->sales_return_status != "void"){
            $sr_quantity = 0;
            $rr_quantity = 0;
            foreach ($salesReturn->salesReturnDetails as $fdetail){
                $sr_quantity = $sr_quantity + $fdetail->quantity;
            }

            foreach ($salesReturn->salesReturnDetails as $fdetail) {
                $all_return_receives = ReturnReceiveDetails::getAllReturnReceivesDetails(request()->get('_current_user')->current_organization_id, $salesReturn->id, $fdetail->item_id, null);
                if(count($all_return_receives) > 0) {
                    foreach ($all_return_receives as $rdetail) {
                      $rr_quantity = $rr_quantity + $rdetail->quantity;
                    }
                }
            }
            if($sr_quantity != 0 && $rr_quantity == 0) {
                $oldsalesReturn->sales_return_status = 'open';
                $oldsalesReturn->save();
            }else if($sr_quantity != 0 && $rr_quantity < $sr_quantity && $rr_quantity != 0){
                $oldsalesReturn->sales_return_status = 'receiving';
                $oldsalesReturn->save();
            }
        }*/
        if(isset($status) && $status == 'open' ){
            $this->handleJournalEntry($creditNoteId, request()->get('_current_user')->current_organization_id, $oldCreditNote,
                $oldCreditNote->customer_id, request()->get('_current_user')->id,'update',$oldCreditNote->status);
        }
        DB::commit();
        return $oldCreditNote;
    }

    /**
     * delete credit notes
     *
     * @param integer $id
     * @return mixed
     */
    public function destroy($id)
    {
        $creditNote = CreditNotes::where('id', $id)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();
        if (!$creditNote) {
            abort(422, "Credit Note not found.");
        }
        if($creditNote->status == 'consumed' || $creditNote->status == 'partially applied') {
            abort(422,"Credit Note with ".$creditNote->status. " status cannot be deleted.");
        }
        if ($creditNote->status != 'draft') {
            foreach ($creditNote->creditNoteDetails as $crDetail){
                if($crDetail->sale_return_id !== null) {
                    $salesReturn = SaleReturn::where([
                        'organization_id' => request()->_current_user->current_organization_id,
                        'id' => $crDetail->sale_return_id,
                        'deleted_at' => null
                    ])
                        //->whereIn('sales_return_status', ['draft', 'confirmed', 'receiving'])
                        ->with(['salesReturnDetails'])
                        ->with(['returnReceives'])
                        ->first();

                    if($salesReturn->add_back_stock == 1) {
                        foreach ($salesReturn->returnReceives as $returnReceives){
                            if($returnReceives->id == $crDetail->return_receive_id){
                                $details = ReturnReceiveDetails::where(['item_id'=>$crDetail->item_id,'return_receive_id'=>$crDetail->return_receive_id])->get();
                                foreach($details as $detail){
                                    $returnWarehouse = ($detail->target_warehouse_id != null) ? $detail->target_warehouse_id : $detail->warehouse_id;
                                    if($detail->item_id == $crDetail->item_id && $returnWarehouse == $crDetail->warehouse_id){
                                        $this->updateStockQuantity(
                                            $creditNote->organization_id,
                                            $crDetail->warehouse_id,
                                            'decrement',
                                            $crDetail->item_id,
                                            $detail->quantity
                                        );
                                    }
                                }
                            }
                        }
                    }
                }else{
                    $this->updateStockQuantity(
                        $creditNote->organization_id,
                        $crDetail->warehouse_id,
                        'decrement',
                        $crDetail->item_id,
                        $crDetail->quantity_processed
                    );
                    $this->updatePhysicalStockQuantity(
                        $creditNote->organization_id,
                        $crDetail->warehouse_id,
                        'decrement',
                        $crDetail->item_id,
                        $crDetail->quantity_processed,
                        ' credit-note delete'
                    );
                }
            }
        }

        /*foreach ($creditNote->creditNoteDetails as $crDetail){
            if(isset($crDetail->sale_return_id)) {
                $returnReceive = ReturnReceives::where('id', $crDetail->return_receive_id)
                  ->where('organization_id', request()->_current_user->current_organization_id)
                  ->where('deleted_at', null)
                  ->first();

                $credit = creditNoteDetails::where('id', '!=', $crDetail->id)
                    ->where(['organization_id' => request()->_current_user->current_organization_id,
                        'return_receive_id' => $returnReceive->id,
                        'deleted_at' => null])
                    ->get();

                    if(!$credit) {
                        if ($returnReceive->return_receive_status == "received") {
                            $returnReceive->return_receive_status = 'draft';
                            $returnReceive->save();
                        }
                    }
            }
        }*/

        if ($creditNote->status != 'consumed' && $creditNote->status != 'partially applied') {
            if ($creditNote->status == 'draft') {
                DB::beginTransaction();
                CreditNoteDetails::where('credit_note_id', $id)->get()->each(function ($creditNoteDetails) use ($creditNote) {
                    if(isset($creditNote['status']) && $creditNote['status']  !== 'draft' && $creditNote['status'] !==  'void'){
                        AddItemSoldQuantity($creditNote->organization_id,$creditNoteDetails['item_id'],$creditNoteDetails['quantity_processed'],'increment');
                    }
                    $creditNoteDetails->delete();
                });
                CreditNotes::find($creditNote->id)->delete();
                $this->handleJournalEntry($id, request()->get('_current_user')->current_organization_id, null,null, null, 'delete' , null);
                DB::commit();
            }else{
                abort(422,"Credit Note with ".$creditNote->status. " status cannot be deleted.");
            }
        }else{
            abort(422,"Credit Note with ".$creditNote->status. " status cannot be deleted.");
        }

        /*$salesReturn = CreditNotes::where([
            'organization_id'=>request()->_current_user->current_organization_id,
            'id'=>$returnReceive->sales_return_id,
            'deleted_at'=>null
        ])
            ->whereIn('sales_return_status', ['draft', 'confirmed', 'receiving', 'closed'])
            ->with(['salesReturnDetails'])
            ->with(['returnReceives'])
            ->first();

        if($salesReturn->sales_return_status != "void"){
            $sr_quantity = 0;
            $rr_quantity = 0;
            foreach ($salesReturn->salesReturnDetails as $fdetail){
                $sr_quantity = $sr_quantity + $fdetail->quantity;
            }

            foreach ($salesReturn->salesReturnDetails as $fdetail) {
                $all_return_receives = ReturnReceiveDetails::getAllReturnReceivesDetails(request()->get('_current_user')->current_organization_id, $salesReturn->id, $fdetail->item_id, null);
                if(count($all_return_receives) > 0) {
                    foreach ($all_return_receives as $rdetail) {
                      $rr_quantity = $rr_quantity + $rdetail->quantity;
                    }
                }
            }
            if($sr_quantity != 0 && $rr_quantity == 0) {
                $salesReturn->sales_return_status = 'confirmed';
                $salesReturn->save();
            }else if($sr_quantity != 0 && $rr_quantity < $sr_quantity && $rr_quantity != 0){
                $salesReturn->sales_return_status = 'receiving';
                $salesReturn->save();
            }
        }*/
        return true;
    }

    /**
     * handle return receivess invoice and shipment status
     *
     * @param integer $id
     * @return mixed
     */
    /*public function handleSalesOrderPackageInvoiceAndShipmentStatus($id)
    {
        $salesOrderDetail = SalesOrderItemDetail::select(DB::raw('sum(invoiced) invoiced, sum(packed) packed, sum(delivered) delivered, sum(quantity) quantity'))
            ->where('sales_order_id', $id)
            ->first();
        $salesOrder = SalesOrder::where('id', $id)->first();
        if ($salesOrderDetail->packed == 0) {
            $salesOrder->package_status = null;
        }
        if ($salesOrderDetail->invoiced == 0) {
            $salesOrder->invoice_status = null;
        }
        if ($salesOrderDetail->delivered == 0) {
            $salesOrder->shipment_status = null;
        }
        if ($salesOrderDetail->packed < $salesOrderDetail->quantity && $salesOrderDetail->packed > 0) {
            $salesOrder->package_status = 'partially packed';
        }
        if ($salesOrderDetail->packed == $salesOrderDetail->quantity && $salesOrderDetail->packed > 0) {
            $salesOrder->package_status = 'packed';
        }
        if ($salesOrderDetail->invoiced < $salesOrderDetail->quantity && $salesOrderDetail->invoiced > 0) {
            $salesOrder->invoice_status = 'partially invoiced';
        }
        if ($salesOrderDetail->invoiced == $salesOrderDetail->quantity && $salesOrderDetail->invoiced > 0) {
            $salesOrder->invoice_status = 'invoiced';
        }
        if ($salesOrderDetail->delivered < $salesOrderDetail->quantity && $salesOrderDetail->delivered > 0) {
            $salesOrder->shipment_status = 'partially delivered';
        }
        if ($salesOrderDetail->delivered == $salesOrderDetail->quantity && $salesOrderDetail->delivered > 0) {
            $salesOrder->shipment_status = 'delivered';
        }
        $salesOrder->save();
    }*/

    /**
     * credit notes bulk delete
     *
     * @param array $data
     * @return array
     */
    public function bulkDestroy($data)
    {
        $count = 0;
        DB::beginTransaction();
        foreach ($data['ids'] as $id) {
            $creditNote = CreditNotes::where('id', $id)
                ->where('organization_id', request()->_current_user->current_organization_id)
                ->first();
            if($creditNote->status == "open"){
                continue;
            }
            else{
                $this->destroy($id);
//                if ($creditNote->status != 'consumed' && $creditNote->status != 'partially applied') {
//                    /*CreditNoteDetails::where('credit_note_id', $id)->get()->each(function ($creditNoteDetails) {
//                        $creditNoteDetails->delete();
//                    });*/
//
//
//                    if ($creditNote->status != 'draft') {
//                        foreach ($creditNote->creditNoteDetails as $crDetail){
//                            if($crDetail->sale_return_id !== null) {
//                                $salesReturn = SaleReturn::where([
//                                    'organization_id' => request()->_current_user->current_organization_id,
//                                    'id' => $crDetail->sale_return_id,
//                                    'deleted_at' => null
//                                ])
//                                    //->whereIn('sales_return_status', ['draft', 'confirmed', 'receiving'])
//                                    ->with(['salesReturnDetails'])
//                                    ->with(['returnReceives'])
//                                    ->first();
//
//                                if($salesReturn->add_back_stock == 1) {
//                                    foreach ($salesReturn->returnReceives as $returnReceives){
//                                        if($returnReceives->id == $crDetail->return_receive_id){
//                                            foreach($returnReceives->returnReceivesDetails as $detail){
//                                                $returnWarehouse = ($detail->target_warehouse_id != null) ? $detail->target_warehouse_id : $detail->warehouse_id;
//                                                if($detail->item_id == $crDetail->item_id && $returnWarehouse == $crDetail->warehouse_id){
//                                                    $this->updateStockQuantity(
//                                                        $creditNote->organization_id,
//                                                        $crDetail->warehouse_id,
//                                                        'decrement',
//                                                        $crDetail->item_id,
//                                                        $detail->quantity
//                                                    );
//                                                    $crDetail->delete();
//                                                }
//                                            }
//                                        }
//                                    }
//                                }
//                            }else{
//                                $this->updateStockQuantity(
//                                    $creditNote->organization_id,
//                                    $crDetail->warehouse_id,
//                                    'decrement',
//                                    $crDetail->item_id,
//                                    $crDetail->quantity_processed
//                                );
//                                $this->updatePhysicalStockQuantity(
//                                    $creditNote->organization_id,
//                                    $crDetail->warehouse_id,
//                                    'decrement',
//                                    $crDetail->item_id,
//                                    $crDetail->quantity_processed,
//                                    ' credit-note bulk delete'
//                                );
//                                $crDetail->delete();
//                            }
//                            if(isset($creditNote->status) && $creditNote->status  !== 'draft' && $creditNote->status !==  'void'){
//                                AddItemSoldQuantity($creditNote->organization_id,$crDetail['item_id'],$crDetail['quantity_processed'],'increment');
//                            }
//                        }
//                    }
//                    CreditNotes::find($creditNote->id)->delete();
//                    $this->handleJournalEntry($creditNote->id, request()->get('_current_user')->current_organization_id, null,null, null, 'delete' , null);
//                }
                    $count++;
            }

        }
        DB::commit();
        if($count == 0 ) {
            abort(400, 'Cannot delete Credit Notes that have been applied or Refunded or from IMS');
        }
        if (count($data['ids']) != $count) {
            return ['message' => 'Successfully deleted your selected Credit Notes that have not been applied or refunded. Could not delete the rest.IMS Credit Note cannot be deleted'];
        }
        return ['message' => 'Successfully deleted all of your selected Credit Notes.'];
    }

    /**
     * credit note mark as void
     *
     * @param integer $id
     * @return boolean
     */
    public function markAsVoid($id)
    {
        $creditNote = CreditNotes::where('id', $id)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();
        if (!$creditNote) {
            abort(422, "Credit Note not found.");
        }
        /*if (
            $salesOrder->invoice_status != null ||
            $salesOrder->package_status != null ||
            $salesOrder->shipment_status != null ||
            $salesOrder->backorder_status != null ||
            $salesOrder->dropship_status != null
        ) {
            abort(422, "Sales order can not be mark as void when they have transactions.");
        }*/
        if ($creditNote->status == 'open' && $creditNote->status != 'draft' && $creditNote->status != 'closed') {
            DB::beginTransaction();
            CreditNotes::find($id)->update([
                'status' => 'void'
            ]);
            DB::commit();
            return true;
        } else {
            abort(422, "Credit Note can not be mark as void.");
        }
    }

    /**
     * credit note mark as draft
     *
     * @param integer $id
     * @return boolean
     */
    public function markAsDraft($id)
    {
        $creditNote = CreditNotes::where('id', $id)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();
        if (!$creditNote) {
            abort(422, "Credit Note not found.");
        }
        /*if (
            $salesOrder->invoice_status != null ||
            $salesOrder->package_status != null ||
            $salesOrder->shipment_status != null ||
            $salesOrder->backorder_status != null ||
            $salesOrder->dropship_status != null
        ) {
            abort(422, "Sales order can not be mark as void when they have transactions.");
        }*/
        if ($creditNote->status != 'open' && $creditNote->status == 'void' && $creditNote->status != 'closed') {
            DB::beginTransaction();
            CreditNotes::find($id)->update([
                'status' => 'draft'
            ]);
            DB::commit();
            return true;
        } else {
            abort(422, "Credit Note can not be mark as draft.");
        }
    }

    /**
     * credit note mark as confirmed
     *
     * @param integer $id
     * @return boolean
     */
    public function markAsConfirmed($id)
    {
        $processedItemIds = [];
        $creditNote = CreditNotes::where('id', $id)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();
        if (!$creditNote) {
            abort(422, "Credit Note not found.");
        }
        /*if (
            $salesOrder->invoice_status != null ||
            $salesOrder->package_status != null ||
            $salesOrder->shipment_status != null ||
            $salesOrder->backorder_status != null ||
            $salesOrder->dropship_status != null
        ) {
            abort(422, "Sales order can not be mark as confirmed when they have transactions.");
        }*/
        if (($creditNote->status == 'draft') && $creditNote->status != 'closed') {
            DB::beginTransaction();
            CreditNotes::find($id)->update(['status' => 'open']);
            foreach ($creditNote->creditNoteDetails as $item){
                /*if(in_array($item['item_id'],$processedItemIds)){
                   continue;
                }*/
                //echo $item['item_id'] . ' -------------> '. $item['sale_return_id']. "\r\n";
                if ($item['sale_return_id'] !== null) {
                    $salesReturn = SaleReturn::where([
                        'organization_id' => request()->_current_user->current_organization_id,
                        'id' => $item['sale_return_id'],
                        'deleted_at' => null
                    ])
                        //->whereIn('sales_return_status', ['draft', 'open', 'receiving'])
                        ->with(['salesReturnDetails'])
                        ->with(['returnReceives'])
                        ->first();
                    if ($salesReturn->add_back_stock == 1) {
                        foreach ($salesReturn->returnReceives as $returnReceives) {
                            if ($returnReceives->id == $item['return_receive_id']) {
                                $details = ReturnReceiveDetails::where(['item_id' => $item['item_id'],'return_receive_id'=>$item['return_receive_id']])->get();
                                foreach($details as $detail){
                                    $returnWarehouse = ($detail->target_warehouse_id != null) ? $detail->target_warehouse_id : $detail->warehouse_id;
                                    if ($detail->item_id == $item['item_id'] && $returnWarehouse == $item['warehouse_id']) {
                                        //echo 'warehouse_id '.$item['warehouse_id'].' --- item_id '.$item['item_id'].' ---- qty '.$detail->quantity;
                                        //echo "\r\n";
                                        $this->updateStockQuantity(
                                            $creditNote->organization_id,
                                            $item['warehouse_id'],
                                            'increment',
                                            $item['item_id'],
                                            $detail->quantity
                                        );
                                    }
                                    /*else{
                                        //echo 'inside else item_id '.$item['item_id']."\r\n";
                                        $this->updateStockQuantity(
                                            $creditNote->organization_id,
                                            $detail->warehouse_id,
                                            'increment',
                                            $item['item_id'],
                                            $detail->quantity
                                        );
                                    }*/
                                    $processedItemIds[] = $item['item_id'];
                                }
                                //echo $detail->item_id.' -- '.$item['item_id'].' -- '.$detail->warehouse_id.' -- '.$item['warehouse_id'].' -- '.$detail->quantity."\r\n";
                                /*foreach ($returnReceives->returnReceivesDetails as $key=>$detail) {
                                    echo 'key is --- '. $key . ' count -- '. $count . "\r\n";
                                    $count++;
                                    //echo $detail->item_id.' -- '.$item['item_id'].' -- '.$detail->warehouse_id.' -- '.$item['warehouse_id'].' -- '.$detail->quantity."\r\n";
                                    $returnWarehouse = ($detail->target_warehouse_id != null) ? $detail->target_warehouse_id : $detail->warehouse_id;
                                  if ($detail->item_id == $item['item_id'] && $returnWarehouse == $item['warehouse_id']) {
                                      echo 'warehouse_id '.$item['warehouse_id'].' --- item_id '.$item['item_id'].' ---- qty '.$detail->quantity;
                                      echo "\r\n";
                                    $this->updateStockQuantity(
                                      $creditNote->organization_id,
                                      $item['warehouse_id'],
                                      'increment',
                                      $item['item_id'],
                                      $detail->quantity
                                    );
                                  }
                                  else{
                                      echo 'inside else item_id '.$item['item_id']."\r\n";
                                      $this->updateStockQuantity(
                                          $creditNote->organization_id,
                                          $detail->warehouse_id,
                                          'increment',
                                          $item['item_id'],
                                          $detail->quantity
                                      );
                                  }
                                  $processedItemIds[] = $item['item_id'];
                                }*/
                            }
                        }
                    }
                    AddItemSoldQuantity($item['organization_id'],$item['item_id'],$item['quantity_processed'],'decrement');
                    //dd('here');
                }else{
                    $this->updateStockQuantity(
                        $creditNote->organization_id,
                        $item['warehouse_id'],
                        'increment',
                        $item['item_id'],
                        $item->quantity_processed
                    );
                    $this->updatePhysicalStockQuantity(
                        $creditNote->organization_id,
                        $item['warehouse_id'],
                        'increment',
                        $item['item_id'],
                        $item->quantity_processed,
                        ' credit-note mark as confirmed'
                    );
                    $processedItemIds[] = $item['item_id'];
                }
                AddItemSoldQuantity($item['organization_id'],$item['item_id'],$item['quantity_processed'],'decrement');
            }
            $this->handleJournalEntry($creditNote->id, request()->get('_current_user')->current_organization_id, $creditNote,
                $creditNote->customer_id, request()->get('_current_user')->id,'store', 'open');
            DB::commit();
            return true;
        } else {
            abort(422, "Credit Note can not be mark as open.");
        }
    }

    /**
     * credit notes bulk marked as confirmed
     *
     * @param $data
     * @return array
     */
    public function bulkMarkAsConfirmed($data)
    {
        DB::beginTransaction();
        $count = 0;
        foreach ($data['ids'] as $id) {
            $creditNote = CreditNotes::where('id', $id)
                ->where('organization_id', request()->_current_user->current_organization_id)
                ->first();
            if (in_array($creditNote->status, ['draft'])) {
                /*CreditNotes::find($id)->update([
                    'status' => 'open'
                ]);*/
                $this->markAsConfirmed($id);
                $count++;
            }
        }
        DB::commit();
        if($count == 0) {
            abort(400, 'You can only confirm draft Credit Notes.');
        }
        if($count != count($data['ids'])) {
            return ['message' => 'Successfully open all your selected Credit Notes that are draft. Could not confirm the rest'];
        }
        return ['message' => 'Successfully open all of your selected Credit Notes.'];
    }

    /**
     * return receives dropship items
     *
     * @param array $data
     * @return mixed
     */
    /*public function dropshipItems($data)
    {
        // return $data;
        $array = array_values(array_map('intval', (explode(",", $data['ids']))));
        $salesOrders = SalesOrder::where('organization_id', request()->_current_user->current_organization_id)
            ->with([
                'contact' => function ($query) {
                    $query->setEagerLoads([]);
                }
            ])
            ->whereIn('id', $array)
            ->get();
        $groupBySalesOrder = $salesOrders->groupBy('id');
        $contactArray = collect($salesOrders)->pluck('customer_id')->toArray();
        if (count(array_unique($contactArray)) !== 1) {
            abort(422, 'Sorry only sales order of same customer can be bulk dropshipped');
        }
        if (count(array_unique(collect($salesOrders)->pluck('billing_address_id')->toArray())) !== 1) {
            abort(422, 'Sorry only sales order of same billing address can be bulk dropshipped');
        }
        if (count(array_unique(collect($salesOrders)->pluck('shipping_address_id')->toArray())) !== 1) {
            abort(422, 'Sorry only sales order of same shipping address can be bulk dropshipped');
        }
        $salesOrderStatusArray = collect($salesOrders)->pluck('status')->toArray();
        if (in_array("closed", $salesOrderStatusArray) || in_array("void", $salesOrderStatusArray)) {
            abort(422, 'Void and closed sales order can not be dropshipped');
        }

        $salesOrderItemDetails = SalesOrderItemDetail::select('id', 'sales_order_id', 'item_id', 'quantity', 'invoiced', 'packed')
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->whereIn('sales_order_id', $array)
            ->with([
                'items' =>
                    function ($query) {
                        $query->setEagerLoads([]);
                        $query->select(['id', 'name', 'type', 'inventory_type', 'images']);
                    }
            ])
            ->get();
        $dropships = BackorderDropship::whereIn('sales_order_id', $array)->get();
        $itemArray = [];
        foreach ($salesOrderItemDetails as $salesDetail) {
            if ($salesDetail->items['inventory_type'] == 'inventory') {
                $flag = 0;
                if ($salesDetail->invoiced == 0 && $salesDetail->packed == 0) {
                    if (count($dropships)) {
                        foreach ($dropships as $dropship) {
                            if (($dropship->item_id == $salesDetail->item_id) && ($dropship->sales_order_id == $salesDetail->sales_order_id)) {
                                $flag = 1;
                                break;
                            }
                        }
                    }
                    if ($flag == 1) {
                        continue;
                    }
                    $salesDetail->contact = $groupBySalesOrder[$salesDetail->sales_order_id][0]->contact->display_name;
                    $salesDetail->sales_order_no = $groupBySalesOrder[$salesDetail->sales_order_id][0]->sales_order_no;
                    $itemArray[] = $salesDetail;
                }
            }
        }
        if (!count($itemArray)) {
            abort(400, 'Sorry no item left for dropshipment.');
        }
        return [
            'sales_order_list' => collect($itemArray)->groupBy('sales_order_no')
        ];
    }*/

    /**
     * backorer items
     *
     * @param array $data
     * @return mixed
     */
    /*public function backorderItems($data)
    {
        $array = array_values(array_map('intval', (explode(",", $data['ids']))));
        $salesOrders = SalesOrder::where('organization_id', request()->_current_user->current_organization_id)
            ->with([
                'contact' => function ($query) {
                    $query->setEagerLoads([]);
                }
            ])
            ->whereIn('id', $array)
            ->get();
        $groupBySalesOrder = $salesOrders->groupBy('id');
        $warehouseArray = collect($salesOrders)->pluck('warehouse_id')->toArray();
        if (count(array_unique($warehouseArray)) !== 1) {
            abort(422, 'Sorry only sales order of same warehouse can be bulk backorder');
        }
        $salesOrderStatusArray = collect($salesOrders)->pluck('status')->toArray();
        if (in_array("closed", $salesOrderStatusArray) || in_array("void", $salesOrderStatusArray)) {
            abort(422, 'Void and closed sales order can not be backorder');
        }

        $salesOrderItemDetails = SalesOrderItemDetail::select('id', 'sales_order_id', 'item_id', 'quantity', 'invoiced', 'packed')
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->whereIn('sales_order_id', $array)
            ->with([
                'items' =>
                    function ($query) {
                        $query->setEagerLoads([]);
                        $query->select(['id', 'name', 'type', 'inventory_type']);
                    }
            ])
            ->get();
        $itemIds = $salesOrderItemDetails->pluck('item_id')->toArray();
        $stocks = Stock::where('organization_id', request()->_current_user->current_organization_id)
            ->where('warehouse_id', array_unique($warehouseArray)[0])
            ->whereIn('item_id', $itemIds)
            ->get();
        $stockGroupByItemId = $stocks->groupBy('item_id');
        $stockPreference = $this->preferenceService->getStockPreference()->preferences;
        $backorders = BackorderDropship::whereIn('sales_order_id', $array)->get();
        $itemArray = [];
        foreach ($salesOrderItemDetails as $salesDetail) {
            if ($salesDetail->items['inventory_type'] == 'inventory') {
                if ($salesDetail->invoiced == 0 && $salesDetail->packed == 0) {
                    $flag = 0;
                    if (count($backorders)) {
                        foreach ($backorders as $backorder) {
                            if (($backorder->item_id == $salesDetail->item_id) && ($backorder->sales_order_id == $salesDetail->sales_order_id)) {
                                $flag = 1;
                                break;
                            }
                        }
                    }
                    if ($flag == 1) {
                        continue;
                    }
                    $salesDetail->contact = $groupBySalesOrder[$salesDetail->sales_order_id][0]->contact->display_name;
                    $salesDetail->sales_order_no = $groupBySalesOrder[$salesDetail->sales_order_id][0]->sales_order_no;
                    if ($stockPreference->physical == true) {
                        $salesDetail->stock_in_hand = isset($stockGroupByItemId[$salesDetail->item_id][0]['physical_quantity']) ?
                            $stockGroupByItemId[$salesDetail->item_id][0]['physical_quantity'] : 0;
                    } else {
                        $salesDetail->stock_in_hand = isset($stockGroupByItemId[$salesDetail->item_id][0]['accounting_quantity']) ?
                            $stockGroupByItemId[$salesDetail->item_id][0]['accounting_quantity'] : 0;
                    }
                    $itemArray[] = $salesDetail;
                }
            }
        }
        $filtered = collect($itemArray)->filter(function ($value, $key) {
            return $value->quantity > $value->stock_in_hand;
        });
        $final = $filtered->all();
        if (!count($final)) {
            abort(400, 'Sorry no item left for backorder.');
        }
        return [
            'sales_order_list' => collect($final)->groupBy('sales_order_no'),
            'warehouse_id' => $warehouseArray[0]
        ];

    }*/

    /**
     * sales person list
     *
     * @return mixed
     */
    /*public function salesPerson()
    {
        $role = Role::where('type', 'sales')->where('organization_id', request()->_current_user->current_organization_id)->first();
        if ($role) {
            $users = OrganizationUser::where('role_id', $role->id)->with('users')->get();
            $userIds = $users->pluck('user_id')->toArray();
            if (in_array(request()->_current_user->id, $userIds)) {
                return [];
            }
            return $users;
        }
        return [];
    }*/

    /**
     * customer list
     *
     * @return mixed
     */
    public function customerList()
    {
        return Contact::where('organization_id', request()->_current_user->current_organization_id)
            ->where('contact_type_id', 2)
            ->where('is_active', 1)
            ->orderBy('display_name', 'asc')
            ->get();
    }

    /**
     * get return receives clone data
     *
     * @param integer $id
     * @return mixed
     */
    /*public function clone($id)
    {
        $salesOrder = $this->show($id);
        if (!$salesOrder) {
            abort(422, 'sales order not found');
        }
        $salesOrderCount = SalesOrder::withTrashed()->where('organization_id', request()->get('_current_user')
                ->current_organization_id)->count() + 1;;
        $salesOrder->sales_order_no = 'SO-' . str_pad($salesOrderCount, 6, '0', STR_PAD_LEFT);
        return ([
            'tax_list' => $this->taxService->list(),
            'sales_person' => $this->salesPerson(),
            'base_currency' => with(new OrganizationService())->getBaseCurrency(request()->get('_current_user')->current_organization_id),
            'preference_list' => [
                'sales_order_preference' => $this->preferenceService->getSalesOrderPreference(),
                'discount_preference' => $this->preferenceService->getDiscountPreference(),
                'stock_preference' => $this->preferenceService->getStockPreference()
            ],
            'warehouse_list' => $this->warehouseService->list(),
            'customer_list' => $this->customerList(),
            // 'customer_list' => $this->contactService->list('customer'),
            'delivery_method_list' => DeliveryMethod::where('organization_id', request()->_current_user->current_organization_id)->get(),
            'item_list' => Item::with(['stocks' => function ($query) {
                $query->setEagerLoads([]);
                $query->select(['id', 'item_id', 'warehouse_id', 'physical_quantity', 'accounting_quantity']);
            }])
                ->select('id', 'name', 'sku', 'unit', 'images')
                ->where('organization_id', request()->get('_current_user')->current_organization_id)->get(),
            'sales_order' => $salesOrder,
        ]);
    }*/

    /**
     * PDF generate
     *
     * @param integer $Id
     * @return mixed
     */
    public function pdf($Id, $type)
    {
        $creditNote = $this->show($Id);
        $organization = Organization::where('id',request()->_current_user->current_organization_id)->with(['getCurrency', 'country'])->first();
        if (!$creditNote) {
            abort(422, 'Credit Note ID not found');
        };
        if($type === 'pdf') {
            return \PDF::loadView('new-pdf.credit-notes-pdf', [
                'creditNote' => $creditNote->toArray(),
                'organization' => $organization->toArray()
            ])->download('credit-notes-pdf');
        } else {
            return [
                'body' => view('new-pdf.credit-notes-pdf')
                    ->with(['creditNote' => $creditNote->toArray(),
                        'organization' => $organization->toArray()])->render()
            ];
        }

    }
    public function pdfMobile($salesReturnId)
    {
//        run php artisan storage:link (edited)
        $creditNote = $this->show($salesReturnId);
        $organization = Organization::where('id',request()->_current_user->current_organization_id)->with(['getCurrency', 'country'])->first();
        if (!$creditNote) {
            abort(422, 'Credit Note ID not found');
        };
        $pdf = \PDF::loadView('new-pdf.credit-notes-pdf', [
            'creditNote' => $creditNote->toArray(),
            'organization' => $organization->toArray()
        ]);

        $img_name = imagickConversion($pdf,$creditNote['credit_note_no']);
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
        $creditNote = $this->show($id);
        if (!$creditNote) {
            abort(422, 'Credit Note ID not found');
        };

        $user_id = request()->_current_user->id;
        $date = $folderdate;

        $printFolderName = $creditNote['credit_note_no'].'_'.$user_id."_".$date;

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
     * Ready mail
     *
     * @param integer $id
     * @return array
     * @throws \Throwable
     */
    public function readyMail($id)
    {
        $invoice = $this->show($id);
        $organization = Organization::with('baseCurrency')->where('id',request()->_current_user->current_organization_id)->first();

        $contact = $invoice->customer;
        $contact->currency = $contact->currency->currency_id > 0 ?
            $contact->currency->symbol : $organization->baseCurrency->symbol;
        $contactPersons = ContactPerson::select('id', 'salutation', 'first_name', 'last_name', 'email')->where('email','!=','')
            ->whereNotNull('email')->where('email','!=','')->where('contact_id', $contact->id)->get();
        if($contact->email){
            $contactPersons[] = ['id'=>0,'email'=>$contact->email];
        }
        $contactPersons = $contactPersons->toArray();
        $keys = array_column($contactPersons, 'id');
        array_multisort($keys, SORT_ASC, $contactPersons);
        return [
            'email' => $contact->email,
            'subject' => 'Credit Note ' . $invoice->creditNote->credit_note_no . ' from ' . $organization->name,
            'body' => view('emails.creditNoteEmailTemplate')
                ->with(['creditNote' => $invoice, 'organization' => $organization, 'contact' => $contact])->render(),
            'defaultFileName' => 'Credit Note - ' . $invoice->creditNote->credit_note_no,
            'contact_persons' => $contactPersons
        ];
    }

    /**
     * Send mail
     *
     * @param integer $id
     * @param array $emails
     * @param null|string $subject
     * @param null|string $body
     * @param null|array $cc
     * @param null|array $files
     * @param null|boolean $defaultFileStatus
     */
    public function sendMail($id, $emails, $subject = null, $body = null, $cc = null, $files = null, $defaultFileStatus)
    {
        $allEmails = explode(",",$emails);
        $creditNote = CreditNotes::where('id', $id)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();

        if ($creditNote->status == 'draft') {
            $creditNote->status = 'open';
            $creditNote->save();
        }
        $pdfFile = null;
        $pdfFileName = null;
        if($defaultFileStatus) {
            $pdfFile = $this->pdf($id,'pdf');
            $pdfFileName = 'Credit Note - ' . $creditNote->credit_note_no;
        }
        $organization = Organization::where('id', request()->_current_user->current_organization_id)->first();

        $from = $organization->name;
        $replyTo['address'] = ($organization->primary_contact_email) ? $organization->primary_contact_email : request()->_current_user->email;
        $replyTo['name'] = $organization->name;

        foreach ($allEmails as $email){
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
                    false,
                    $replyTo,
                    $from
                ));
            }
        }
    }

    /**
     * return receives invoice list
     *
     * @param integer $id
     * @return array
     */
    /*public function salesOrderInvoiceList($id)
    {
        $salesOrder = SalesOrder::where('id', $id)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();
        if (!$salesOrder) {
            abort(422, 'Sales order not found');
        }
        $salesOrderInvoiceIds = InvoiceItemDetail::where('sales_order_id', $id)->get()->pluck('invoice_id')->toArray();
        return Invoice::whereIn('id', $salesOrderInvoiceIds)
            ->with([
                'customer' => function ($query) {
                    $query->select(['id', 'display_name', 'first_name', 'last_name', 'salutation', 'email']);
                },
                'currency'
            ])
            ->orderBy('created_at', 'DESC')
            ->get();
    }*/

    /**
     * return receives package list
     *
     * @param integer $id
     * @return array
     */
    /*public function salesOrderPackageList($id)
    {
        $salesOrder = SalesOrder::where('id', $id)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();
        if (!$salesOrder) {
            abort(422, 'sales order not found');
        }
        $invoiceList = Package::where('organization_id', request()->_current_user->current_organization_id)
            ->where('sales_order_id', $id)
            ->get();
        return $invoiceList;
    }*/

    /**
     * return receives item previous sold price
     *
     * @param integer $id
     * @return object
     */
    /*public function previousSoldPrice($customerId, $itemId)
    {
        $invoice = Invoice::select(
            'invoice_item_details.rate'
        )
            ->leftJoin('invoice_item_details', 'invoices.id', '=', 'invoice_item_details.invoice_id')
            ->where('invoice_item_details.item_id', $itemId)
            ->where('invoices.customer_id', $customerId)
            ->orderBy('invoices.created_at', 'desc')
            ->first();
            if($invoice)
            {
                return $invoice->rate;
            }
            else
            {
                return 0;
            }
    }*/

    /**
     * process contact address
     *
     * @param integer $contactAddressId
     * @return array
     */
    public function processContactAddress($contactAddressId)
    {
        $contactAddress = ContactAddress::where('organization_id', request()->_current_user->current_organization_id)
            ->where('id', $contactAddressId)
            ->first();
        return [
            'contactAddress' => $contactAddress
        ];
    }

    public function utilizeCreditonInvoicesList($id,$sortBy,$orderBy){
        $utilizeCredits = CreditUtilize::with('invoice')->where('credit_note_id', $id);
        if($sortBy == 'credit_utilize_date' || $sortBy == 'used_credits'){
            $utilizeCredits = $utilizeCredits->orderBy($sortBy, $orderBy)->get();
        }else{
            $utilizeCredits = $utilizeCredits->get()->toArray();
            $keys = array_column($utilizeCredits, $sortBy);
            ($orderBy == 'desc') ?
                array_multisort($keys, SORT_DESC, $utilizeCredits) :
                array_multisort($keys, SORT_ASC, $utilizeCredits);
        }
        $creditNote = CreditNotes::where('id',$id)->first();
        $utilizeAbleInvoices = CreditNotes::AllPaymentDueInvoices(request()->get('_current_user')->current_organization_id,$creditNote->customer_id);
        $showButton = ($creditNote->balance > 0 && count($utilizeAbleInvoices) > 0 && $creditNote->status != 'draft') ? true : false;
        return [
            'show_button' => $showButton,
            'utilize_credits_list' => $utilizeCredits
        ];
    }

    /**
     * update Customer note
     *
     * @param $data
     * @param $id
     */
    public function updateCustomerNote($data, $id)
    {
        $creditNote = CreditNotes::where('id', $id)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)->first();
        if (!$creditNote) {
            abort(404, "There are no Credit Note registered by this id.");
        }
            $creditNote->update(['customer_note' => $data['notes'] ]);

    }

    /**
     * Get Total Balance
     *
     * @param $creditNotes
     * @return  float
     */
    function getTotalBalance($creditNotes){
        $totalBalance = 0;
        foreach ($creditNotes as $creditNote){
            $total_used_credits = 0;
            foreach ($creditNote->credit_refunds as $refund){
                $total_used_credits = $total_used_credits + $refund->refund_credits;
            }
            foreach ($creditNote->credit_utilize as $utilize){
                $total_used_credits = $total_used_credits + $utilize->used_credits;
            }
            $totalBalance += formatNumber(($creditNote->issued_credits - $total_used_credits),'price');
        }
        return $totalBalance;
    }

    public function getTotalStatusCount($organizationId, $date_range, $start, $end,
                                        $today, $baseCurrency)
    {

        $creditNote =CreditNotes::where('organization_id','=',$organizationId);
        $date = date("Y-m-d");
        if ($date_range) {
            $dateRange = DateRangeFilter($date_range, $date, $start, $end);

            if ($dateRange['start'] === $dateRange['end']) {
                $creditNote->whereDate('credit_note_date', $dateRange['start'])->get()->toArray();
            } else {
                $creditNote->whereBetween('credit_note_date', [$dateRange['start'], $dateRange['end']])->get()->toArray();
            }
        }

        $open = (clone $creditNote)->where('status','open')->pluck('issued_credits')->toArray();
        $totalOpenCreditNotesAmount = $baseCurrency->symbol.number_format(array_sum($open),2);
        $totalOpenCreditNotes = count($open);

        $consumed = (clone $creditNote)->where('credit_notes.status','consumed')->pluck('issued_credits')->toArray();
        $totalConsumedCreditNotesAmount = $baseCurrency->symbol.number_format(array_sum($consumed),2);
        $totalConsumedCreditNotes = count($consumed);

        $partiallyApplied = (clone $creditNote)->where('credit_notes.status','partially applied')->get();
        $totalPartiallyApplied = $this->getTotalBalance($partiallyApplied);
        $totalPartiallyAppliedCreditNotesAmount = $baseCurrency->symbol.number_format($totalPartiallyApplied,2);
        $totalPartiallyAppliedCreditNotes = count($partiallyApplied);

        return [
            'total_open' =>  $totalOpenCreditNotes,
            'total_open_amount' => $totalOpenCreditNotesAmount,
            'total_consumed' =>  $totalConsumedCreditNotes,
            'total_consumed_amount' => $totalConsumedCreditNotesAmount,
            'total_partially_applied' =>  $totalPartiallyAppliedCreditNotes,
            'total_partially_applied_amount' => $totalPartiallyAppliedCreditNotesAmount,

        ];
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
        return $this->getContacts($view,$search,$contactId,2,$orgId,$module);
    }

    public function handleJournalEntry($CNId, $organizationId, $creditNote, $customerId, $createdBy, $action , $status){
        if(!config('constants.SHOW_OLD_ACCOUNTS')) {
            $accountsModulePermission = CheckChartsOfAccountsmodulePermission($organizationId,'accounts');
            $time_zone = request()->get('_current_organization')->time_zone;
            if($accountsModulePermission == true){
                $creditNoteItemDetails = CreditNoteDetails::where('credit_note_id', $CNId)
                    ->where('organization_id',request()->get('_current_user')->current_organization_id)->get();
                if($action == 'store' || $action == 'update'){
                    $invoice = Invoice::where(['id'=>$creditNote->invoice_id,'organization_id'=>$organizationId])->first();
                    $IssueAbleCredits = CreditNotes::where(['invoice_id'=>$creditNote->invoice_id, 'organization_id'=>$organizationId])->sum('issued_credits');
                    $totalIssueAbleCredits =  formatNumber(($invoice->total - $IssueAbleCredits),'price');
                    if($action == 'store'){
                        if($status != 'draft'){
                            if(count($creditNoteItemDetails) > config('constants.JournalEntryItemsCount')){
                                $creditNote->update(['journal_exec' => 0]);
                            }else {
                                $creditNoteJournal = $this->CNStoreJournal($CNId, $organizationId, $creditNote, $creditNoteItemDetails, $customerId, $createdBy,
                                    $time_zone, $totalIssueAbleCredits);
                                if ($creditNoteJournal['status'] == false) {
                                    abort(422, $creditNoteJournal['message']);
                                }
                            }
                        }
                    }elseif($action == 'update'){
                        if($status !== 'draft'){
                            if(count($creditNoteItemDetails) > config('constants.JournalEntryItemsCount')){
                                $creditNote->update(['journal_exec' => 0]);
                            }else {
                                $creditNoteJournal = $this->CNUpdateJournal($CNId, $organizationId, $creditNote, $creditNoteItemDetails, $customerId, $createdBy,
                                    $time_zone, $totalIssueAbleCredits);
                                if ($creditNoteJournal['status'] == false) {
                                    abort(422, $creditNoteJournal['message']);
                                }
                            }
                        }
                    }
                }
                if($action == 'delete'){
                    $this->CNDeletejournal($CNId,'credit-notes',$organizationId);
                }
            }
        }
    }

    public function handleCronJournalEntry($CNId, $organizationId, $creditNote, $creditNoteItemDetails, $customerId, $createdBy, $time_zone, $totalIssueAbleCredits){
        $cnJournal = $this->CNUpdateJournal($CNId, $organizationId, $creditNote, $creditNoteItemDetails, $customerId, $createdBy, $time_zone, $totalIssueAbleCredits);
        if ($cnJournal['status'] == false) {
            return ['status' => false, 'message' => $cnJournal['message']];
        }else{
            return ['status' => true, 'message' => 'journal created successfully.'];
        }
    }

}
