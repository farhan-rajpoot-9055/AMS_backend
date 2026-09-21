<?php

namespace App\Services\Estimates;

use App\Events\ModuleDataUpdateEvent;
use App\Jobs\SendMailWithPdfAndFilesJob;
use App\Mail\MailTemplate;
use App\Mail\MailWithPdfAndFiles;
use App\Models\Attachment;
use App\Models\Contact\ContactPerson;
use App\Models\Currency\Currency;
use App\Models\EmailHistory;
use App\Models\Invoice\InvoiceItemDetail;
use App\Models\Organization\Organization;
use App\Models\Package\Shipment;
use App\Models\Estimates\Estimates;
use App\Models\Estimates\EstimatesItemDetail;
use App\Models\Preference;
use App\Models\SyncOrder\SyncOrder;
use App\Models\FilterPreferences\UserFilterPreferences;
use App\Services\ActivityLogService;
use App\Services\AttachmentService;
use App\Services\EmailCheckService;
use App\Services\EmailHistoryService;
use App\Services\FilterPreferences\FilterPreferenceService;
use App\Services\Invoice\InvoiceService;
use App\Services\Invoice\InvoiceTermService;
use App\Services\NumberPreferenceService;
use App\Services\SalesOrder\SalesOrderService;
use App\Services\TableSetting\TableSettingService;
use App\Traits\GetTaxAmountTrait;
use App\Traits\SearchContactTrait;
use App\Traits\SearchItemsTrait;
use Illuminate\Support\Carbon;
use Image;
use function foo\func;
use Illuminate\Support\Facades\Auth;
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
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use App\Models\Invoice\Invoice;
use App\Models\Package\Package;
use Illuminate\Support\Facades\Response;
use phpDocumentor\Reflection\Types\Integer;
use App\Models\Contact\ContactAddress;
use App\Models\Warehouse;
use App\Traits\TaxCalculations;
use App\Models\SalesReturn\SaleReturn;
use App\Models\SalesReturn\SalesReturnDetails;
use Seebiz\SummaryFieldsEnhancer\SummaryFieldsEnhancer as SummaryFields;
use App\Models\TaxGroup;
use App\Services\Stock\StockService;
use Illuminate\Support\Str;

class EstimatesService
{
    use TaxCalculations;
    use SearchContactTrait;
    use SearchItemsTrait;
    use GetTaxAmountTrait;

     private $activityLogService;
     private $checkEmailService;
     private $taxService;
     private $preferenceService;
     private $warehouseService;
     private $contactService;
     private $itemService;
     private $attachmentService;
    /**
     * EstimatesService constractor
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
        $this->emailHistoryService = new EmailHistoryService();
        $this->attachmentService = new AttachmentService();
    }

    /**
     * logs the activity of estimate
     *
     * @param Estimates $estimates
     * @param string $type
     * @param string $description
     */
    public function logActivity(Estimates $estimates, $type, $description)
    {
        $title = 'Estimates ' . $type;
        $subject_id = $estimates->id;
        $subject = 'estimates';
        $model_name = "Estimates";
        $model_key = $estimates->customer_id;
        $this->activityLogService->store($title,$type,$subject_id,$subject,$description,$model_name,$model_key);
    }

    /**
     * email history of estimate
     *
     * @param Estimates $estimates
     * @param string $description
     * @param string $sender_mail
     * @param string $mailBody
     * @param string $module_name
     */
    public function emailHistory(Estimates $estimates, $description, $sender_mail, $mailBody, $module_name)
    {
        $organizationId = request()->_current_user->current_organization_id;
        $userId = request()->_current_user->id;
        $data = EmailHistory::where(["subject_id" => $estimates->id, "module" => $module_name, "user_id" => $userId, "organization_id" => $organizationId])->first();
        if (!empty($data)) {
            $modifiedVersion = EmailHistory::getEmailModifiedVersion($organizationId, $userId, $module_name, $estimates->id);
        }else{
            $modifiedVersion = 0;
        }

        $module = $module_name;
        $subject_id = $estimates->id;
        $version = $modifiedVersion;
        $send_to = $sender_mail;
        $mail_body = $mailBody;
        $this->emailHistoryService->store($module, $subject_id, $description, $version, $send_to, $mail_body, $userId, $organizationId);
    }

    /**
     * estimate status update for invoice and package store and update
     *
     */
    public function EstimatesConfirmStatusForInvoiceAndPackage($estimatesId)
    {
        $estimates = Estimates::where('id', $estimatesId)->first();
        if ($estimates->status == 'draft') {
            $estimates->update([
                'status' => 'confirmed'
            ]);
            $userId = Auth::user()->id;
        }
    }

    /**
     * estimate List
     *
     * @param $status
     * @param $date_range
     * @param $sortBy
     * @param $orderBy
     * @param $view
     * @param $page
     * @param $search
     * @param $start
     * @param $end
     * @param $contactId
     * @param $resolution
     * @return mixed
     */
    public function list($status, $date_range, $sortBy, $orderBy, $view, $page, $search = null, $start = null, $end = null, $contactId=null, $resolution, $isApplied)
    {
        $organizationId = request()->_current_user->current_organization_id;
        $organization = Organization::where('id',$organizationId)->first();
        $preferences  = with(new PreferenceService())->getEstimatePreference();
        $maxEstimateAge = ($preferences['preferences']->maximum_estimate_age) ? $preferences['preferences']->maximum_estimate_age : config('constants.MAXIMUM_ESTIMATE_AGE');
        $userId = request()->get('_current_user')->id;
        $baseCurrency =$organization->baseCurrency;
        $moduleName = 'estimates';
        if ($isApplied == null) {
            $userFilterPref = UserFilterPreference($moduleName);
            $date_range = $userFilterPref['date_range'];
            $start = $userFilterPref['start'];
            $end = $userFilterPref['end'];
            $contactId = $userFilterPref['contact_id'];
            $status = $userFilterPref['status'];
        }
        // dd($date_range, $start, $end, $contactId, $status);


        //check Module Permission
        $CheckModulesPermission = CheckModulesPermission( $userId , $organizationId , $moduleName);
        $estimatePreference = array();
        $salesPerson = CheckUserRole(request()->_current_user);
        //$timeZoneOffset = request()->get('_current_organization')->time_zone_offset;
        $timeZoneOffset = "+00:01";
        $estimates = Estimates::select(DB::raw("*"));

        if( $CheckModulesPermission['data']->platform_type == config('app.platformtype_name')){ // books
            $estimates = $estimates->WhereJsonContains('platform_type',config('app.platformtype_name'));

        }
        elseif($CheckModulesPermission['data']->platform_type == 'ims,books'){
            $estimates = $estimates->where(function($query){
                $query->WhereJsonContains('platform_type',config('app.ims'))  // ims
                    ->orWhereJsonContains('platform_type',config('app.platformtype_name'));
            });

        }

        if($salesPerson){
            if($salesPerson === true){
                $estimates->where('sales_person_id', request()->_current_user->id);
            } else if($salesPerson != 'sales_person'){
                if(isset($preferences->preferences->show_admin_records)){
                    $showAllRecords = $preferences->preferences->show_admin_records;
                }else{
                    $showAllRecords = false;
                }
                if(!$showAllRecords){
                    $orgUsers = GetOrganizationSalesPersons($organizationId,request()->_current_user->id);
                    $estimates->whereIn('sales_person_id', $orgUsers);
                }

            }
        }
        $today = convertTimeToUserZone(
            date('Y-m-d H:i:s'),
            request()->get('_current_organization')->time_zone,
            'Y-m-d 00:00:00'
        );
        if ($date_range) {
            $dateRange = DateRangeFilter($date_range, $today, $start, $end);
            if ($dateRange['start'] === $dateRange['end']) {
                $estimates->whereDate('estimate_date', $dateRange['start'])->get()->toArray();
            } else {
                $estimates->whereBetween('estimate_date', [$dateRange['start'], $dateRange['end']])->get()->toArray();
            }
        }
        if($contactId){
            $estimates->where('customer_id', $contactId);
        }
        switch ($status) {
            case 'all':
                break;
            case 'draft':
                $estimates->where(function ($query) {
                    $query->where('status','=','draft')
                        ->orWhere('status','=','pending');
                })->get()->toArray();
                break;

            case 'accepted':
                $estimates->where('status','accepted')->whereRaw("DATE_ADD(estimate_accept_date , INTERVAL ".$maxEstimateAge.") > '".$today."'");
                break;
            case 'sent':
                $estimates->where(function ($query) {
                    $query->where('status','=','sent')
                        ->orWhere('status','=','re_sent');
                })->where('expiry_date' ,'>', $today)->get()->toArray();
                break;
            case 'rejected':
                $estimates->where('status','rejected')->get()->toArray();
                break;
            case 'closed':
                $estimates->where('status','closed')->get()->toArray();
                break;
            case 'invoiced':
                $estimates->where('status','invoiced')->where('expiry_date' ,'>', $today)->get()->toArray();
                break;
            case 'expired':
                $estimates->whereRaw(" CASE WHEN `estimate_accept_date` IS NULL THEN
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
                break;
            case 'market_place':
                $estimates->whereIn('id', Estimates::marketplaceOrderIds());
                break;
            case 'woocom':
                $estimates->whereIn('id', Estimates::woocomOrderIds('woo-commerce'));
                break;
            default:
                $estimates->where('status', $status);
        }
        $estimates->with(['currency']);
        $estimates->where('organization_id', $organizationId);
        $getEstimantesTotalByTheirStatus =$this->getTotalStatusCount($baseCurrency,$today,$maxEstimateAge,
            $organizationId, $start, $end,$date_range,$salesPerson);

        if(isset($sortBy) && $sortBy == "estimate_date"){
            $sortBy = "created_at";
        }
//        dd($search);
        if($search){
            //$estimates->whereIn('id', Estimates::searchIds($search));
            //$estimate->where('estimates.estimate_no', 'like', '%' .$search. '%' )->orWhere('contacts.display_name', 'like', '%' .$search. '%' );
          /*  $estimates->orderByRaw('CASE
                WHEN estimates.estimate_no LIKE "'.$search.'%" THEN 1
                WHEN estimates.estimate_no LIKE "%'.$search.'%" THEN 2
                WHEN estimates.display_name LIKE "'.$search.'%" THEN 3
                WHEN estimates.display_name LIKE "%'.$search.'%" THEN 4
                ELSE 5
                END');*/
            $searchStart = $search . '%';
            $searchContains = '%' . $search . '%';

            $estimates->where(function ($query) use ($searchStart, $searchContains) {
                $query->where('estimate_no', 'like', $searchStart)
                    ->orWhere('estimate_no', 'like', $searchContains)
                    ->orWhere('display_name', 'like', $searchStart)
                    ->orWhere('display_name', 'like', $searchContains);
            });
            //dd('here');
        }
        if($sortBy != 'status'){
            if($sortBy == 'display_name') {
                $estimates->orderByRaw("display_name REGEXP '^[^A-Za-z]' ".$orderBy.", display_name ".$orderBy);
            }
            else{
                $estimates->orderBy($sortBy, $orderBy);
            }
            $estimates = ($view) ?  $estimates->paginate($view) : $estimates->get();
        }
        else{
            $estimates = $estimates->get();
            $data = $estimates->toArray();
            $keys = array_column($data, $sortBy);
            ($orderBy == 'desc') ?
                array_multisort($keys, SORT_DESC, $data) :
                array_multisort($keys, SORT_ASC, $data);
            $estimates = GetCustomPagination($data,$page,$view);
        }
        // update estimates status if estimates expired and concat in estimates listing.

        $tableSetting = with(new TableSettingService())->list('estimates', $resolution);
        // calculate total estmates and their amount by their statuses
        $filterPreference = with(new FilterPreferenceService())->list('estimates');
        $showOnboardScreen = Organization::getShowOnboardScreen($organizationId, 'estimate');

        return [
            'estimates' => $estimates,
            'total_sent_amount' => $getEstimantesTotalByTheirStatus['total_sent_amount'],
            'total_sent_estimates' => $getEstimantesTotalByTheirStatus['total_sent'],
            'total_rejected_amount' => $getEstimantesTotalByTheirStatus['total_rejected_amount'],
            'total_rejected_estimates' => $getEstimantesTotalByTheirStatus['total_rejected'],
            'total_closed_amount' => $getEstimantesTotalByTheirStatus['total_closed_amount'],
            'total_closed_estimates' => $getEstimantesTotalByTheirStatus['total_closed'],
            'total_accepted_amount' => $getEstimantesTotalByTheirStatus['total_accepted_amount'],
            'total_accepted_estimates' => $getEstimantesTotalByTheirStatus['total_accepted'],
            'table_setting' => $tableSetting,
            'filter_preference' =>$filterPreference,
            "show_onboard_screen" => $showOnboardScreen
        ];
    }

  /**
   * create estimate
   *
   * @param array $data
   * @return mixed
   */
    public function store($data)
    {
//        dd($data);
        $organizationId = request()->get('_current_user')->current_organization_id;
        if (isset($data['billing_address_id'])) {
            $billingAddress = $this->processContactAddress($data['billing_address_id'])['contactAddress'];
        }
        if (isset($data['shipping_address_id'])) {
            $shippingAddress = $this->processContactAddress($data['shipping_address_id'])['contactAddress'];
        }
        $preProcessedData = $this->preProcessItems($data);
        $estimateItems = $preProcessedData['estimateItems'];
        $total = $preProcessedData['total'];
        if(isset($data['total']) && $total != $data['total']){
            abort(403, "Total not equal");
        }
        if (empty($data['sales_person_id'])) {
            if ($this->isSalesPerson() == true) {
                $data['sales_person_id'] = request()->_current_user->id;
            }
        }
        $status = 'draft';
        if(isset($data['sent']) && $data['sent']) {
            $status = 'sent';
        }
        if(isset($data['customer_id']) && $data['customer_id']) {
            $contact = Contact::where('id', $data['customer_id'])
                ->where('is_active', 1)
                ->first();
        }
        $estNo = $data['estimate_no'];
        $count = Estimates::withTrashed()->where(["estimate_no" => $estNo, "organization_id" => $organizationId])->exists();
        if($count){
            // remove this rule, reason mentioned in https://seebizz.atlassian.net/browse/SIQ-5223
            //abort(422, 'Blocked due to some Illegal Operation');
            $estNo = Estimates::getNextEstimateNo($organizationId);
        }
        checkInventoryDate($organizationId, date('Y-m-d H:i:s', strtotime($data['estimate_date'])), 'Estimate' );
        DB::beginTransaction();

        $estimate = Estimates::create([
            'customer_id' => isset($data['customer_id']) ? $data['customer_id'] : null,
            'display_name' => isset($data['customer_id']) ? $contact->display_name : null,
            'customer_email' => isset($data['customer_email']) ? $data['customer_email'] : null,
            'billing_address_id' => isset($data['billing_address_id']) ? $data['billing_address_id'] : null,
            'shipping_address_id' => isset($data['shipping_address_id']) ? $data['shipping_address_id'] : null,
            'billing_address' => isset($data['billing_address_id']) ? json_encode($billingAddress) : null,
            'shipping_address' => isset($data['shipping_address_id']) ? json_encode($shippingAddress) : null,
            'estimate_no' => $estNo,
            'estimate_date' => date('Y-m-d', strtotime($data['estimate_date'])). ' 00:00:00',
            'expiry_date' => date('Y-m-d', strtotime($data['expiry_date'])). ' 23:59:59',
            'sales_person_id' => isset($data['sales_person_id']) ? $data['sales_person_id'] : null,
            'reference' => isset($data['reference']) ? $data['reference'] : '',
            'payment_term_name' => isset($data['payment_terms']['name']) ? $data['payment_terms']['name'] : null,
            'payment_term_value' => isset($data['payment_terms']['value']) ? $data['payment_terms']['value'] : null,
            'delivery_method_id' => isset($data['delivery_method_id']) ? $data['delivery_method_id'] : null,
            'customer_note' => isset($data['customer_note']) ? $data['customer_note'] : null,
            'terms_and_condition' => isset($data['terms_and_condition']) ? $data['terms_and_condition'] : null,
            'warehouse_id' => isset($data['warehouse_id']) ? $data['warehouse_id'] : null,
            'discount_transaction_level' => isset($data['discount_transaction_level']) ? $data['discount_transaction_level'] : 0,
            'discount_type' => isset($data['discount_type']) ? $data['discount_type'] : null,
            'adjustment' => isset($data['adjustment']) ? $data['adjustment'] : null,
            'shipping_charge' => isset($data['shipping_charge']) ? $data['shipping_charge'] : null,
            'discount_level' => isset($data['discount_level']) ? $data['discount_level'] : null,
            'platform_type' => config('app.platform_type'),
            'total' => $total,
            'status' => $status,
            'currency_id' => request()->get('_current_organization')->base_currency_id,
            'created_by' => request()->get('_current_user')->id,
            'organization_id' => $organizationId,
            'clone_status' => isset($data['clone_status']) ? $data['clone_status'] : 0,
            'sales_orders_id' => isset($data['sales_orders_id']) ? $data['sales_orders_id'] : null,
        ]);

        $estimateItemDetails = [];
        foreach ($estimateItems as $value) {
            $estimateItemDetails[] = [
                'estimate_id' => $estimate->id,
                'item_id' => $value['item_id'],
                'item_name' => $value['item_name'],
                'warehouse_id' => $value['warehouse_id'],
                'quantity' => $value['quantity'],
                'invoiced' => 0,
                'packed' => 0,
                'shipped' => 0,
                'delivered' => 0,
                'discount_item_level' => $value['discount_item_level'],
                'discount_type' => $value['discount_type'],
                'rate' => $value['rate'],
                'tax_group_id' => $value['tax_type'] == 'group' ? $value['tax_id'] : null,
                'tax_id' => $value['tax_type'] != 'group' ? $value['tax_id'] : null,
                'tax_name' => $value['tax_name'],
                'tax_rate' => isset($value['tax_rate']) ? $value['tax_rate'] : null,
                'tax_amount' => isset($value['tax_amount']) ? $value['tax_amount'] : null,
                'amount' => $value['amount'],
                'extra_description' => $value['extra_description'],
                'platform_type' => config('app.platform_type'),
                'sort_order' => isset($value['sort_order']) ? $value['sort_order'] : 0,
                'created_by' => request()->get('_current_user')->id,
                'organization_id' => request()->get('_current_user')->current_organization_id,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ];
        }
        EstimatesItemDetail::insert($estimateItemDetails);

        //check estimate is cloned and have attachments then store those attachments
        if(isset($data['is_cloned']) && $data['is_cloned'] == true) {
            if(!isset($data['cloned_id']) && $data['cloned_id'] == null){
                abort(403, "cloned id is required");
            }
            //this code is applied to prevent getting attachments while cloning an item after instruction by PM
            //storeClonedAttachments( $data['cloned_id'], $estimate->id, 'estimates', $organizationId, reque!st()->get('_current_user')->id);
        }
        if($status == 'sent'){
            $this->emailHistory($estimate, 'status marked as sent', null, null, 'estimates');
        }
        DB::commit();
        return $estimate;
    }

    /**
     * process item details before store and update
     *
     * @p
     * aram array $data
     * @return mixed
     */
    private function preProcessItems($data)
    {
        $itemUniqueTaxIds = array_unique(array_filter(collect($data['items'])->pluck('tax_id')->toArray()));

        $itemIds = array_unique(array_filter(collect($data['items'])->pluck('id')->toArray()));
        $taxListGroupedByTaxId = Tax::whereIn('id', $itemUniqueTaxIds)->get()->groupBy('id')->toArray();
        $taxGroupListGroupedByTaxId = TaxGroup::whereIn('id', $itemUniqueTaxIds)->get()->groupBy('id')->toArray();
        $itemListGroupedByItemId = Item::select('id', 'name','tax_per_measurement','pack_quantity','volume_per_piece')->whereIn('id', $itemIds)->get()->groupBy('id')->toArray();
        $estimateItems = [];
        $estimateSubtotal = 0;
        $estimateSubtotalWithTaxAndDiscount = 0;

        foreach ($data['items'] as $value) {
            $temp = [];
            $temp['item_id'] = $value['id'];
            $temp['estimate_id'] = isset($value['estimate_id']) ? $value['estimate_id'] : null;
            $temp['estimate_item_detail_id'] = isset($value['estimate_item_detail_id']) ? $value['estimate_item_detail_id'] : null;
            $temp['item_name'] = $itemListGroupedByItemId[$value['id']][0]['name'];
            $temp['quantity'] = $value['quantity'];
            $temp['warehouse_id'] = $value['warehouseId'];
            $temp['rate'] = $value['rate'];
            $temp['extra_description'] = isset($value['extra_description']) ? $value['extra_description'] : null;
            $temp['tax_type'] = $value['tax_type'] ?? null;

            if(isset($value['tax_type']) && $value['tax_type'] == 'group'){
                $taxGroup = $this->taxGroup($value['tax_id'] , $value['quantity'] , $value['rate']);
                $temp['tax_id'] = isset($value['tax_id']) ? $value['tax_id'] : null;
                $temp['tax_name'] = isset($value['tax_id']) ? $taxGroupListGroupedByTaxId[$value['tax_id']][0]['name'] : null;
                $temp['tax_rate'] = isset($taxGroup['rate']) ? $taxGroup['rate'] :null;
                $temp['current_tax_type'] = isset($value['tax_id']) ? $taxListGroupedByTaxId[$value['tax_id']][0]['type'] : 'percentage';
                $getTaxAmount = isset($value['tax_id']) ?
                    $this->getTaxAmount($temp['rate'],1,$temp['current_tax_type'],$temp['tax_rate'],
                    $itemListGroupedByItemId[$value['id']][0], $temp['quantity'],$value['tax_id'],1) : null;
                $temp['tax_amount'] = isset($value['tax_id']) ? $getTaxAmount['tax_amount'] : null;
            //  $temp['tax_amount'] = isset($value['tax_id']) ? ($value['rate'] * $value['quantity'] * $temp['tax_rate']) / 100 : null;
            }else{
                $temp['tax_id'] = isset($value['tax_id']) ? $value['tax_id'] : null;
                $temp['tax_name'] = isset($value['tax_id']) ? $taxListGroupedByTaxId[$value['tax_id']][0]['name'] : null;
                $temp['tax_rate'] = isset($value['tax_id']) ? $taxListGroupedByTaxId[$value['tax_id']][0]['rate'] : null;
                $temp['current_tax_type'] = isset($value['tax_id']) ? $taxListGroupedByTaxId[$value['tax_id']][0]['type'] : 'percentage';
                $getTaxAmount = isset($value['tax_id']) ? $this->getTaxAmount($temp['rate'],1,$temp['current_tax_type'],$temp['tax_rate'],
                    $itemListGroupedByItemId[$value['id']][0], $temp['quantity'],$value['tax_id'],1) : null;
                $temp['tax_amount'] = isset($value['tax_id']) ? $getTaxAmount['tax_amount'] : null;
            }

            $temp['discount_item_level'] = isset($value['discount_item_level']) ? $value['discount_item_level'] : null;
            $temp['discount_type'] = isset($value['discount_type']) ? $value['discount_type'] : null;
            $temp['sort_order'] = isset($value['sort_order']) ? $value['sort_order'] : 0;
            $itemDiscountType = isset($value['discount_type']) ? $value['discount_type'] : null;
            $itemDiscount = 0;

            switch ($itemDiscountType) {
                case 'amount':
                    $itemDiscount = isset($value['discount_item_level']) ? $value['discount_item_level'] : 0;
                    break;
                case 'percent':
                    $itemDiscount = isset($value['discount_item_level']) ? ($value['rate'] * $value['quantity'] * $value['discount_item_level']) / 100 : 0;
                    break;
            }
            $temp['amount_without_tax_and_discount'] = sprintf("%01.2f",(float)($value['rate'] * $value['quantity']));
            $temp['amount'] = sprintf("%01.2f",$temp['amount_without_tax_and_discount'] + $temp['tax_amount'] - $itemDiscount);
            $estimateItems[] = $temp;
            $estimateSubtotal = sprintf("%01.2f",(float) ($estimateSubtotal + $temp['amount_without_tax_and_discount']));
            $estimateSubtotalWithTaxAndDiscount = sprintf("%01.2f",(float) ($estimateSubtotalWithTaxAndDiscount + $temp['amount']));

        }
        $transactionDiscountType = isset($data['discount_type']) ? $data['discount_type'] : null;
        $transactionDiscount = 0;

        switch ($transactionDiscountType) {
            case 'amount':
                $transactionDiscount = isset($data['discount_transaction_level']) ? $data['discount_transaction_level'] : 0;
                break;
            case 'percent':
                $transactionDiscount = isset($data['discount_transaction_level']) ? ($estimateSubtotal * $data['discount_transaction_level']) / 100: 0;
                break;
        }

        $adjustment = isset($data['adjustment']) ?$data['adjustment']: 0;
        $shippingCharge = isset($data['shipping_charge']) ? $data['shipping_charge'] : 0;
        $discount = formatNumber($transactionDiscount,'price');
        $estimateSubtotalWithTaxAndDiscount2 = formatNumber($estimateSubtotalWithTaxAndDiscount,'price');
        $adjustment2 = formatNumber($adjustment,'price');
        $shippingCharge2 = formatNumber($shippingCharge,'price');
        $total = sprintf("%01.2f",$estimateSubtotalWithTaxAndDiscount2 - $discount + $adjustment2 + $shippingCharge2);
        if ($total < 0) {
            abort(422, "Total can not be negative.");
        }
        return [
            'estimateItems' => $estimateItems,
            'total' => $total,
        ];
    }

    /**
     * check if the user is sales person or not
     *
     * @return boolean
     */
    public function isSalesPerson()
    {
        return with(new SalesOrderService())->isSalesPerson();
    }

   /* private function getNextEstimateNo(){
        $estimateNO = Estimates::withTrashed()->where('organization_id', request()->get('_current_user')->current_organization_id)->count() + 1;
        $estimateNO = str_pad($estimateNO, 6, '0', STR_PAD_LEFT);
        return with(new NumberPreferenceService())->getEstimatesPreference()->preferences->estFormat.'-'.$estimateNO;
//        return request()->get('')['estimate']->soFormat.'-'.$estimateNO;
//        return 'EST-'.$estimateNO;
    }*/

    /**
     * get estimate create data
     *
     * @return mixed
     */
    public function getCreateData()
    {
        $orgId = request()->get('_current_user')->current_organization_id;
        $discount_pref = $this->preferenceService->getDiscountPreference();
        if($discount_pref->preferences->at_individual_item_level == true) {
            $discount_level = 'item';
        }
        else if ($discount_pref->preferences->at_transaction_level == true) {
            $discount_level = 'transaction';
        }
        else {
            $discount_level = null;
        }
        return ([
            //'estimate_no' => 'SO-' . str_pad($estimateNO, 6, '0', STR_PAD_LEFT),
            'estimate_no' => Estimates::getNextEstimateNo($orgId),
            'sales_person' => with(new SalesOrderService())->salesPerson(),
            'sales_person_user' => CheckUserRole(request()->_current_user),
            'payment_terms' => with(new InvoiceTermService())->list(),
            'base_currency' => with(new OrganizationService())->getBaseCurrency(request()->get('_current_user')->current_organization_id),
            'tax_list' => $this->taxService->listByName(),
           'preference_list' => [
               'estimate_preference' => $this->preferenceService->getEstimatePreference(),
               //'discount_preference' => $this->preferenceService->getDiscountPreference(),
               //'stock_preference' => $this->preferenceService->getStockPreference()
           ],
            'warehouse_list' => $this->warehouseService->listByName(),
            'customer_list' => [],
            // 'customer_list' => $this->contactService->list('customer'),
            'delivery_method_list' => DeliveryMethod::where('organization_id', request()->_current_user->current_organization_id)->orderByRaw("CAST(name AS UNSIGNED), name asc")->get(),
            'item_list' =>[],
            'discount_level' => $discount_level
        ]);
    }

    /**
     * get estimate details
     *
     * @param integer $id
     * @param $type
     * @return mixed
     */
    public function show($id,$type = null)
    {
        $organizationId = request()->_current_user->current_organization_id;
        $estimate = Estimates::where('id', $id)
            ->where('organization_id', $organizationId)
            ->with([
                'estimatesDetails' => function ($query) {
                    $query->setEagerLoads([
                        'item' =>
                            function ($query) {

                                $query->setEagerLoads([
                                    'stocks' => function ($query) {
                                        $query->setEagerLoads([]);
                                        $query->select(['id', 'item_id', 'warehouse_id', 'physical_quantity', 'accounting_quantity']);
                                    }
                                ]);
                                $query->select(['id', 'name', 'sku', 'unit', 'type', 'inventory_type', 'images', 'upc',
                                    'mpn', 'ean', 'isbn','tax_per_measurement', 'pack_quantity', 'volume_per_piece']);                            },
                        'tax' => function ($query) {
                            $query->select(['id', 'name', 'rate', 'authority','type']);
                        },
                        'warehouses' => function ($query) {
                            $query->select(['id','name','organization_id']);
                        }
                    ]);
                },
                'contact' => function ($query) {
                    $query->setEagerLoads([]);
                },
//                'shipments' => function ($query) {
//                  $query->setEagerLoads([]);
//                },
                //'billingAddress',
                //'shippingAddress',
                'salesPerson',
//                'dropshipments',
                'deliveryMethod',
//                'sync_order'
            ])->first();
        if (!$estimate) {
            abort(404, "estimate not found.");
        }
        $salesPerson = CheckUserRole(request()->_current_user);
        if($salesPerson == 'sales_person' && ($estimate->sales_person_id != request()->_current_user->id)){
            abort(403, "Access is not allowed.");
        }
        $estimate->billing_address = json_decode($estimate->billing_address);
        $estimate->shipping_address = json_decode($estimate->shipping_address);
//        books only
       $estimate->preference_list = [
           'discount_preference' => $this->preferenceService->getDiscountPreference()
       ];
//        $estimate->get_package_shipment_status = $this->packageShipmentStatus($id);

        $discount = 0;
        foreach ($estimate->estimatesDetails as $detail){
            $itemDiscountType = isset($detail->discount_type) ? $detail->discount_type : null;
            $itemDiscount = 0;

            switch ($itemDiscountType) {
              case 'amount':
                $itemDiscount = isset($detail->discount_item_level) ? $detail->discount_item_level : 0;
                break;
              case 'percent':
                $itemDiscount = isset($detail->discount_item_level) ? ($detail->rate * $detail->quantity * $detail->discount_item_level) / 100 : 0;
                break;
            }
            $discount = $discount + $itemDiscount;
        }
        $estimate->contact->pending_invoices =Invoice::where('organization_id', $organizationId)
            ->where('customer_id', $estimate->contact->id)
            ->whereNotIn('status', ['draft', 'void', 'paid'])
            ->count();
        $estimate->discount =  $discount;
        if($type == 'clone'){
            $estimate->attachments = [];
        }else{
            $estimate->attachments = Attachment::getAttachments($organizationId,$id,'estimates');
        }
        $estimate->base_currency = with(new OrganizationService())->getBaseCurrency(request()->get('_current_user')->current_organization_id);
//        $estimate->warehouse_list = $this->warehouseService->listByName();
        return $estimate;
    }

    public function packageShipmentStatus($id){
        $packages = Package::where('estimate_id',$id)->get();
        $status = true;
        if($packages){
            foreach ($packages as $package){
                if($package->status == 'not shipped'){
                    $status = false;
                    break;
                }
            }
        }
        return $status;
    }

    /**
     * get data for estimate edit
     *
     * @param integer $id
     * @return mixed
     */
    public function getEditData($id)
    {
        $estimate = $this->show($id);
//        if ( $estimate->invoice_status || $estimate->package_status){
//            abort(422, "estimate can not be updated when there are transactions.");
//        }
//        if ($estimate->dropship_status != null) {
//            abort(422, "Dropshipped estimate can not be edited.");
//        }
        if ($estimate->status == 'closed') {
            abort(422, "Closed estimate can not be edited.");
        }
        if ($estimate->status == 'accepted') {
            abort(422, "Accepted Estimate can not be edited.");
        }
        if ($estimate->status == 'rejected') {
            abort(422, "Rejected Estimate can not be edited.");
        }
        if ($estimate->status == 'expired') {
            abort(422, "Expired Estimate can not be edited.");
        }
        $estimate->contact->contact_addresses = $estimate->contact->contactAddresses;
        return ([
            'tax_list' => $this->taxService->listByName(),
            'sales_person' => with(new SalesOrderService())->salesPerson(),
            'sales_person_user' => CheckUserRole(request()->_current_user),
            'base_currency' => with(new OrganizationService())->getBaseCurrency(request()->get('_current_user')->current_organization_id),
            'preference_list' => [
                'estimate_preference' => $this->preferenceService->getEstimatePreference(),
                'discount_preference' => $this->preferenceService->getDiscountPreference(),
                'stock_preference' => $this->preferenceService->getStockPreference()
            ],
            'warehouse_list' => $this->warehouseService->listByName(),
            'customer_list' => [],
            // 'customer_list' => $this->contactService->list('customer'),
            'delivery_method_list' => DeliveryMethod::where('organization_id', request()->_current_user->current_organization_id)->orderByRaw("CAST(name AS UNSIGNED), name asc")->get(),
            'item_list' => [],
            'estimate' => $estimate,
        ]);
    }

    /**
     * get estimate item list
     *
     * @param integer $id
     * @return mixed
     */
    public function getEstimatesItemList($warehouseId)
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
            //->orderBy('name', 'asc')
            ->orderByRaw("CAST(name AS UNSIGNED), name asc")
            ->get();
    }

    /**
     * update estimate
     *
     * @param array $data
     * @param integer $estimateId
     * @return mixed
     */
    public function update($data, $estimateId)
    {

        $estimate = Estimates::where('id', $estimateId)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();
        if (!$estimate) {
            abort(404, "There are no estimate registered by this id.");
        }
//        if ($estimate->invoice_status != null || $estimate->package_status != null) {
//            abort(422, "estimate can not be updated when there are transactions.");
//        }
//        if ($estimate->dropship_status != null) {
//            abort(422, "Dropshipped estimate can not be edited.");
//        }
        if ($estimate->status == 'accepted') {
            abort(422, "Accepted estimate can not be edited.");
        }
        if ($estimate->status == 'rejected') {
            abort(422, "Rejected estimate can not be edited.");
        }
        if ($estimate->status == 'expired') {
            abort(422, "Expired Estimate can not be edited.");
        }
        if ($estimate->status == 'closed') {
            abort(422, "Closed estimate can not be edited.");
        }
        $organizationId = request()->_current_user->current_organization_id;
        $organization = Organization::where('id', $organizationId)->first();
        if (isset($data['billing_address_id'])) {
            $billingAddress = $this->processContactAddress($data['billing_address_id'])['contactAddress'];
        }
        if (isset($data['shipping_address_id'])) {
            $shippingAddress = $this->processContactAddress($data['shipping_address_id'])['contactAddress'];
        }
        $preProcessedData = $this->preProcessItems($data);
        $estimateItems = $preProcessedData['estimateItems'];
        $total = $preProcessedData['total'];
        if(isset($data['total']) && $total != $data['total']){
            abort(403, "Total not equal");
        }
        if (empty($data['sales_person_id'])) {
            if ($this->isSalesPerson() == true) {
                $data['sales_person_id'] = request()->_current_user->id;
            }
        }

        if(isset($data['customer_id'])) {
            $contact = Contact::where('id', $data['customer_id'])
                ->where('is_active', 1)
                ->first();
        }
        if (isset($data['sent']) && $data['sent']) {
            if ($estimate->status == 'draft') {
                $status = 'sent';
            } elseif ($estimate->status == 'sent') {
                $status = 're_sent';
            }
        } else {
            if ($estimate->status == 'draft') {
                $status = 'pending';
            } elseif ($estimate->status == 'sent' || $estimate->status == 're_sent') {
                $status = 'draft';
            }
        }

        $expiryDate = null;
        if(isset($data['expiry_date']) && $data['expiry_date']) {
            $expiryDate = Carbon::parse($data['expiry_date'])->endOfDay();
        }

        checkInventoryDate($organizationId, date('Y-m-d H:i:s', strtotime($data['estimate_date'])), 'Estimate' );
        DB::beginTransaction();
        $update = [
            'status' => $status,
            'customer_id' => isset($data['customer_id']) ? $data['customer_id'] : null,
            'display_name' => isset($data['customer_id']) ? $contact->display_name : null,
            'customer_email' => isset($data['customer_id']) ? $contact->email : null,
            'billing_address_id' => isset($data['billing_address_id']) ? $data['billing_address_id'] : null,
            'shipping_address_id' => isset($data['shipping_address_id']) ? $data['shipping_address_id'] : null,
            'billing_address' => isset($data['billing_address_id']) ? json_encode($billingAddress) : null,
            'shipping_address' => isset($data['shipping_address_id']) ? json_encode($shippingAddress) : null,
            'estimate_no' => isset($data['estimate_no']) ? $data['estimate_no'] : null,
            'estimate_date' => date('Y-m-d', strtotime($data['estimate_date'])). ' 00:00:00',
            'expiry_date' => $expiryDate,
            'sales_person_id' => isset($data['sales_person_id']) ? $data['sales_person_id'] : null,
            'reference' => isset($data['reference']) ? $data['reference'] : '',
            'payment_term_name' => isset($data['payment_terms']['name']) ? $data['payment_terms']['name'] : null,
            'payment_term_value' => isset($data['payment_terms']['value']) ? $data['payment_terms']['value'] : null,
            'delivery_method_id' => isset($data['delivery_method_id']) ? $data['delivery_method_id'] : null,
            'customer_note' => isset($data['customer_note']) ? $data['customer_note'] : null,
            'terms_and_condition' => isset($data['terms_and_condition']) ? $data['terms_and_condition'] : null,
            'warehouse_id' => isset($data['warehouse_id']) ? $data['warehouse_id'] : null,
            'discount_transaction_level' => isset($data['discount_transaction_level']) ? $data['discount_transaction_level'] : 0,
            'discount_type' => isset($data['discount_type']) ? $data['discount_type'] : null,
            'adjustment' => isset($data['adjustment']) ? $data['adjustment'] : null,
            'shipping_charge' => isset($data['shipping_charge']) ? $data['shipping_charge'] : null,
            'discount_level' => isset($data['discount_level']) ? $data['discount_level'] : null,
            'total' => $total,
            'created_by' => request()->get('_current_user')->id,
            'organization_id' => $organizationId
        ];

        $estimate->update($update);

        $currentEstimateItemDetailId = array_unique(array_filter(collect($data['items'])->pluck('estimateItemDetailId')->toArray()));
        $previousEstimateItemDetailId = EstimatesItemDetail::where('estimate_id', $estimateId)->pluck('id')->toArray();
        $deleteableIds = array_diff($previousEstimateItemDetailId, $currentEstimateItemDetailId);
        foreach ($estimateItems as $value) {
            if(isset($value['estimate_item_detail_id']))
            {
                EstimatesItemDetail::where('id', $value['estimate_item_detail_id'])->first()->update([
                    'estimate_id' => $estimateId,
                    'item_id' => $value['item_id'],
                    'item_name' => $value['item_name'],
                    'warehouse_id' => $value['warehouse_id'],
                    'quantity' => $value['quantity'],
                    'invoiced' => 0,
                    'packed' => 0,
                    'shipped' => 0,
                    'delivered' => 0,
                    'discount_item_level' => $value['discount_item_level'],
                    'discount_type' => $value['discount_type'],
                    'rate' => $value['rate'],
                    'tax_group_id' => $value['tax_type'] == 'group' ? $value['tax_id'] : null,
                    'tax_id' => $value['tax_type'] != 'group' ? $value['tax_id'] : null,
                    'tax_name' => $value['tax_name'],
                    'tax_rate' => isset($value['tax_rate']) ? $value['tax_rate'] : null,
                    'tax_amount' => isset($value['tax_amount']) ? $value['tax_amount'] : null,
                    'amount' => $value['amount'],
                    'created_by' => request()->get('_current_user')->id,
                    'organization_id' => request()->get('_current_user')->current_organization_id,
                    'extra_description' => $value['extra_description'],
                    'sort_order' => isset($value['sort_order']) ? $value['sort_order'] : 0,
                ]);
                continue;
            }

            EstimatesItemDetail::create([
                'estimate_id' => $estimateId,
                'item_id' => $value['item_id'],
                'item_name' => $value['item_name'],
                'warehouse_id' => $value['warehouse_id'],
                'quantity' => $value['quantity'],
                'invoiced' => 0,
                'packed' => 0,
                'shipped' => 0,
                'delivered' => 0,
                'discount_item_level' => $value['discount_item_level'],
                'discount_type' => $value['discount_type'],
                'rate' => $value['rate'],
                'tax_group_id' => $value['tax_type'] == 'group' ? $value['tax_id'] : null,
                'tax_id' => $value['tax_type'] != 'group' ? $value['tax_id'] : null,
                'tax_name' => $value['tax_name'],
                'tax_rate' => isset($value['tax_rate']) ? $value['tax_rate'] : null,
                'tax_amount' => isset($value['tax_amount']) ? $value['tax_amount'] : null,
                'amount' => $value['amount'],
                'created_by' => request()->get('_current_user')->id,
                'platform_type' => config('app.platform_type'),
                'organization_id' => request()->get('_current_user')->current_organization_id,
                'extra_description' => $value['extra_description'],
                'sort_order' => isset($value['sort_order']) ? $value['sort_order'] : 0,
            ]);
        }
        foreach ($deleteableIds as $id) {
            EstimatesItemDetail::where('id', $id)->first()->delete();
        }
//        if (isset($data['sent']) && $data['sent'] && $contact->email){
//            $body = view('emails.estimateEmailTemplate')->with(['estimate' => $estimate,'organization' => $organization])->render();
//            Mail::to($contact->email)->send(new MailWithPdfAndFiles(
//                $subject = null,
//                $cc = null,
//                str_replace(array('\r\n', '\r', '\n', '\t'), '', $body),
//                $pdfFile= null,
//                $pdfFileName= null,
//                $files= null,
//                $organization,
//                false,
//                $replyTo= null,
//                $from= null
//            ));
//        }
        if($status == 'sent'){
            $this->emailHistory($estimate, 'status marked as sent', null, null, 'estimates');
        }
        DB::commit();
        return $estimate;
    }

    /**
     * delete Estimate
     *
     * @param integer $id
     * @return mixed
     */
    public function destroy($id)
    {
        $estimate = Estimates::where('id', $id)->with('invoices')
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();
        if (!$estimate) {
            abort(422, "Estimate not found.");
        }
        if(config('constants.IMS_DATA_EDIT') == false) {
            if ($estimate->platform_type == 'ims') {
                abort(403, "you cannot Delete IMS Estimate");
            }
        }
        if (count($estimate->invoices) > 0) {
            abort(422, "Estimate can not be deleted when they have transactions.");
        }
        if ($estimate->status == 'draft') {
            DB::beginTransaction();
            //$this->handleEstimateDeleting($estimate);
            EstimatesItemDetail::where('estimate_id', $id)->get()->each(function ($estimateItem) {
                $estimateItem->delete();
            });
            $estimate->delete();
            DB::commit();
        }else{
            abort(422, ucfirst($estimate->status)." estimates could not be deleted.");
        }
        return true;
    }

    public function handleEstimateConfirmed(Estimates $estimate)
    {
        foreach($estimate->estimateDetails as $detail){
            if($detail->items->inventory_type == 'inventory')
            {
                if (!StockService::doesStockExist($detail->item_id, $detail->warehouse_id)) {
                    StockService::createEmptyStock($detail->item_id, $detail->warehouse_id);
                }
                StockService::updateStockQuantity(
                    $detail->item_id,
                    $detail->warehouse_id,
                    'decrement',
                    'accounting',
                    $detail->quantity
                );
            }
        }
    }

    public function handleEstimateDeleting(Estimates $estimate)
    {
        if($estimate->status != 'draft'){
            foreach($estimate->EstimateDetails as $detail){
                if($detail->items->inventory_type == 'inventory')
                {
                    if (!StockService::doesStockExist($detail->item_id, $detail->warehouse_id)) {
                        StockService::createEmptyStock($detail->item_id, $detail->warehouse_id);
                    }
                    StockService::updateStockQuantity(
                        $detail->item_id,
                        $detail->warehouse_id,
                        'increment',
                        'accounting',
                        $detail->quantity
                    );
                }
            }
        }
    }

    /**
     * handle estimates invoice and shipment status
     *
     * @param integer $id
     * @return mixed
     */
    public function handleEstimatePackageInvoiceAndShipmentStatus($id)
    {
        $estimateDetail = EstimatesItemDetail::select(DB::raw('sum(invoiced) invoiced, sum(packed) packed, sum(delivered) delivered, sum(quantity) quantity'))
            ->where('estimate_id', $id)
            ->first();
        $estimate = Estimates::where('id', $id)->first();
        if ($estimateDetail->packed == 0) {
            $estimate->package_status = null;
        }
        if ($estimateDetail->invoiced == 0) {
            $estimate->invoice_status = null;
        }
        if ($estimateDetail->delivered == 0) {
            $estimate->shipment_status = null;
        }
        if ($estimateDetail->packed < $estimateDetail->quantity && $estimateDetail->packed > 0) {
            $estimate->package_status = 'partially packed';
        }
        if ($estimateDetail->packed == $estimateDetail->quantity && $estimateDetail->packed > 0) {
            $estimate->package_status = 'packed';
        }
        if ($estimateDetail->invoiced < $estimateDetail->quantity && $estimateDetail->invoiced > 0) {
            $estimate->invoice_status = 'partially invoiced';
        }
        if ($estimateDetail->invoiced == $estimateDetail->quantity && $estimateDetail->invoiced > 0) {
            $estimate->invoice_status = 'invoiced';
        }
        if ($estimateDetail->delivered < $estimateDetail->quantity && $estimateDetail->delivered > 0) {
            $estimate->shipment_status = 'partially delivered';
        }
        if ($estimateDetail->delivered == $estimateDetail->quantity && $estimateDetail->delivered > 0) {
            $estimate->shipment_status = 'delivered';
        }
        $estimate->save();
    }

    /**
     * estimate bulk delete
     *
     * @param array $data
     * @return array
     */
    public function bulkDestroy($data)
    {
        $count = 0;
        DB::beginTransaction();
        foreach ($data['ids'] as $id) {
            $estimate = Estimates::where('id', $id)->with('invoices')
                ->where('organization_id', request()->_current_user->current_organization_id)
                ->first();
            if (!$estimate) {
                continue;
            }
            if (count($estimate->invoices) > 0) {
                continue;
            }
            if(config('constants.IMS_DATA_EDIT') == false) {
                if ($estimate->platform_type == 'ims') {
                    continue;
                }
            }
            if ($estimate->status == 'draft') {
                EstimatesItemDetail::where('estimate_id', $id)->get()->each(function ($estimateItem) {
                    $estimateItem->delete();
                });
                $estimate->delete();
                $count++;
            }else{
                continue;
            }
        }
        DB::commit();
        if($count == 0 ) {
            abort(400, 'Cannot delete estimates that have been converted to invoices or not in draft status.');
        }
        if (count($data['ids']) != $count) {
            return ['message' => 'Successfully deleted your selected estimates that have no invoices or in draft status. Could not delete the rest.'];
        }
        return ['message' => 'Successfully deleted all of your selected estimates.'];
    }

    /**
     * update estimate note
     *
     * @param $data
     * @param $id
     */
    public function updateEstimateNote($data ,$id )
    {
        $estimate = Estimates::where('id', $id)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)->first();
        if (!$estimate) {
            abort(404, "There are no estimate registered by this id.");
        }
        $estimate->update(['customer_note' => $data['notes'] ]);
    }

    /**
     * update estimate terms and conditions
     *
     * @param $data
     * @param $id
     */
    public function updateEstimateTermsAndConditions($data ,$id )
    {
        $estimate = Estimates::where('id', $id)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)->first();
        if (!$estimate) {
            abort(404, "There are no estimate registered by this id.");
        }
        if(isset($data['terms_and_condition'])){
            $estimate->update(['terms_and_condition' => $data['terms_and_condition'] ]);
        }else{
            abort(422, "Terms and Conditions field is required.");
        }

    }

//    /**
//     * estimate mark as sent
//     *
//     * @param integer $id
//     * @return boolean
//     */
//    public function markAsSent($id)
//    {
//        $estimate = Estimates::where('id', $id)
//            ->where('organization_id', request()->_current_user->current_organization_id)
//            ->first();
//        if (!$estimate) {
//            abort(422, "estimate not found.");
//        }
//        if ( $estimate->status != 'draft') {
//            abort(422, "estimate already mark as sent.");
//        }
//        if ($estimate->status == 'draft') {
//            DB::beginTransaction();
//            Estimates::find($id)->update([
//                'status' => 'sent'
//            ]);
//            DB::commit();
//            return true;
//        } else {
//            abort(422, "estimate can not be mark as sent.");
//        }
//    }
//
//    /**
//     * estimate mark as expired
//     *
//     * @param integer $id
//     * @return boolean
//     */
//    public function markAsExpired($id)
//    {
//        $estimate = Estimates::where('id', $id)
//            ->where('organization_id', request()->_current_user->current_organization_id)
//            ->first();
//        if (!$estimate) {
//            abort(422, "estimate not found.");
//        }
//        if ($estimate->status == 'expired') {
//            abort(422, "estimate already expired.");
//        }
//        if ($estimate->status == 'sent') {
//            DB::beginTransaction();
//            Estimates::find($id)->update([
//                'status' => 'expired'
//            ]);
//            DB::commit();
//            return true;
//        } else {
//            abort(422, "estimate can not be mark as expired.");
//        }
//    }
//
//    /**
//     * estimate mark as accepted
//     *
//     * @param integer $id
//     * @return boolean
//     */
//    public function markAsAccepted($id)
//    {
//        $estimate = Estimates::where('id', $id)
//            ->where('organization_id', request()->_current_user->current_organization_id)
//            ->first();
//        if (!$estimate) {
//            abort(422, "estimate not found.");
//        }
//        if ($estimate->status == 'accepted') {
//            abort(422, "estimate already accepted.");
//        }
//        if ($estimate->status == 'sent') {
//            DB::beginTransaction();
//            Estimates::find($id)->update([
//                'status' => 'accepted',
//                'estimate_accept_date' => now()
//            ]);
//            DB::commit();
//            return true;
//        } else {
//            abort(422, "estimate can not be mark as accepted.");
//        }
//    }
//
//    /**
//     * estimate mark as expired
//     *
//     * @param integer $id
//     * @return boolean
//     */
//    public function markAsRejected($id)
//    {
//        $estimate = Estimates::where('id', $id)
//            ->where('organization_id', request()->_current_user->current_organization_id)
//            ->first();
//        if (!$estimate) {
//            abort(422, "estimate not found.");
//        }
//        if ($estimate->status == 'rejected') {
//            abort(422, "estimate already rejected.");
//        }
//        if ($estimate->status == 'sent') {
//            DB::beginTransaction();
//            Estimates::find($id)->update([
//                'status' => 'rejected'
//            ]);
//            DB::commit();
//            return true;
//        } else {
//            abort(422, "estimate can not be mark as rejected.");
//        }
//    }

    /**
     * change Estimate Status
     *
     * @param integer $id
     * @param string $status
     * @return boolean
     */
    public function changeStatus($id, $status)
    {
        $estimate = Estimates::where('id', $id)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();
        if (!$estimate) {
            abort(422, "Estimate not found.");
        }
        if ($estimate->status == $status) {
            abort(422, 'Estimate already mark as '.$status);
        }
        DB::beginTransaction();
        if ($estimate->status == 'draft' || $estimate->status == 'sent') {
            if($status == 'sent'){
             $this->emailHistory($estimate, 'status marked as sent', null, null, 'estimates');
            }
            if($status == 'accepted'){
                Estimates::find($id)->update(
                    [
                        'status' => $status,
                        'estimate_accept_date' => now()
                    ]
                );
            }else{
                Estimates::find($id)->update(['status' => $status]);
            }
            DB::commit();
            return true;
        } else {
            abort(422, 'Estimate can not be mark as '. $status);
        }
    }

    /**
     * estimate bulk marked as confirmed
     *
     * @param $data
     * @return array
     */
    public function bulkMarkAsConfirmed($data)
    {
        DB::beginTransaction();
        $count = 0;
        foreach ($data['ids'] as $id) {
            $estimate = Estimates::where('id', $id)
                ->where('organization_id', request()->_current_user->current_organization_id)
                ->first();
            if (in_array($estimate->status, ['draft', 'void'])) {
                Estimates::find($id)->update([
                    'status' => 'confirmed'
                ]);
                $count++;
            }
        }
        DB::commit();
        if($count == 0) {
            abort(400, 'You can only confirm draft or void estimates.');
        }
        if($count != count($data['ids'])) {
            return ['message' => 'Successfully confirmed all your selected estimates that are either draft or void. Could not confirm the rest'];
        }
        return ['message' => 'Successfully confirmed all of your selected estimates.'];
    }

    /**
     * estimate dropship items
     *
     * @param array $data
     * @return mixed
     */
    public function dropshipItems($data)
    {
        // return $data;
        $array = array_values(array_map('intval', (explode(",", $data['ids']))));
        $estimates = Estimates::where('organization_id', request()->_current_user->current_organization_id)
            ->with([
                'contact' => function ($query) {
                    $query->setEagerLoads([]);
                }
            ])
            ->whereIn('id', $array)
            ->get();
        $groupByestimate = $estimates->groupBy('id');
        $contactArray = collect($estimates)->pluck('customer_id')->toArray();
        if (count(array_unique($contactArray)) !== 1) {
            abort(422, 'Sorry only estimate of same customer can be bulk dropshipped');
        }
        if (count(array_unique(collect($estimates)->pluck('billing_address_id')->toArray())) !== 1) {
            abort(422, 'Sorry only estimate of same billing address can be bulk dropshipped');
        }
        if (count(array_unique(collect($estimates)->pluck('shipping_address_id')->toArray())) !== 1) {
            abort(422, 'Sorry only estimate of same shipping address can be bulk dropshipped');
        }
        $estimateStatusArray = collect($estimates)->pluck('status')->toArray();
        if (in_array("closed", $estimateStatusArray) || in_array("void", $estimateStatusArray)) {
            abort(422, 'Void and closed estimate can not be dropshipped');
        }

        $estimateItemDetails = EstimatesItemDetail::select('id', 'estimate_id', 'item_id', 'quantity', 'invoiced', 'packed', 'extra_description', 'sort_order')
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->whereIn('estimate_id', $array)
            ->with([
                'items' =>
                    function ($query) {
                        $query->setEagerLoads([]);
                        $query->select(['id', 'name', 'type', 'inventory_type', 'images']);
                    }
            ])
            ->orderBy('sort_order', 'asc')
            ->get();
        $dropships = BackorderDropship::whereIn('estimate_id', $array)->get();
        $itemArray = [];
        foreach ($estimateItemDetails as $salesDetail) {
            // dd($salesDetail->item['inventory_type']);
            if ($salesDetail->item['inventory_type'] == 'inventory') {
                $flag = 0;
                if ($salesDetail->invoiced == 0 && $salesDetail->packed == 0) {
                    if (count($dropships)) {
                        foreach ($dropships as $dropship) {
                            if (($dropship->item_id == $salesDetail->item_id) && ($dropship->estimate_id == $salesDetail->estimate_id)) {
                                $flag = 1;
                                break;
                            }
                        }
                    }
                    if ($flag == 1) {
                        continue;
                    }
                    $salesDetail->contact = $groupByEstimate[$salesDetail->estimatE_id][0]->contact->display_name;
                    $salesDetail->estimate_no = $groupByEstimate[$salesDetail->estimate_id][0]->estimate_no;
                    $itemArray[] = $salesDetail;
                }
            }else{
                $flag = 0;
                if ($salesDetail->invoiced == 0 && $salesDetail->packed == 0) {
                    if (count($dropships)) {
                        foreach ($dropships as $dropship) {
                            if (($dropship->item_id == $salesDetail->item_id) && ($dropship->estimate_id == $salesDetail->estimate_id)) {
                                $flag = 1;
                                break;
                            }
                        }
                    }
                    if ($flag == 1) {
                        continue;
                    }
                  $salesDetail->contact = $groupByEstimate[$salesDetail->estimate_id][0]->contact->display_name;
                  $salesDetail->estimate_no = $groupByEstimate[$salesDetail->estimate_id][0]->estimate_no;
                  $itemArray[] = $salesDetail;
                }
            }
        }
        if (!count($itemArray)) {
            abort(400, 'Sorry no item left for dropshipment.');
        }
        return [
            'estimate_list' => collect($itemArray)->groupBy('estimate_no')
        ];
    }

    /**
     * backorer items
     *
     * @param array $data
     * @return mixed
     */
    public function backorderItems($data)
    {
        $array = array_values(array_map('intval', (explode(",", $data['ids']))));
        $estimates = Estimates::where('organization_id', request()->_current_user->current_organization_id)
            ->with([
                'contact' => function ($query) {
                    $query->setEagerLoads([]);
                }
            ])
            ->whereIn('id', $array)
            ->get();
        $groupByEstimate = $estimates->groupBy('id');
        $warehouseArray = collect($estimates)->pluck('warehouse_id')->toArray();
        if (count(array_unique($warehouseArray)) !== 1) {
            abort(422, 'Sorry only estimate of same warehouse can be bulk backorder');
        }
        $estimateStatusArray = collect($estimates)->pluck('status')->toArray();
        if (in_array("closed", $estimateStatusArray) || in_array("void", $estimateStatusArray)) {
            abort(422, 'Void and closed estimate can not be backorder');
        }

        $estimateItemDetails = EstimatesItemDetail::select('id', 'estimate_id', 'item_id', 'quantity', 'invoiced', 'packed', 'sort_order')
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->whereIn('estimate_id', $array)
            ->with([
                'item' =>
                    function ($query) {
                        $query->setEagerLoads([]);
                        $query->select(['id', 'name', 'type', 'inventory_type']);
                    }
            ])
            ->orderBy('sort_order', 'asc')
            ->get();
        $itemIds = $estimateItemDetails->pluck('item_id')->toArray();
        $stocks = Stock::where('organization_id', request()->_current_user->current_organization_id)
            ->where('warehouse_id', array_unique($warehouseArray)[0])
            ->whereIn('item_id', $itemIds)
            ->get();
        $stockGroupByItemId = $stocks->groupBy('item_id');
        $stockPreference = $this->preferenceService->getStockPreference()->preferences;
        $backorders = BackorderDropship::whereIn('estimate_id', $array)->get();
        $itemArray = [];
        foreach ($estimateItemDetails as $salesDetail) {
            if ($salesDetail->item['inventory_type'] == 'inventory') {
                if ($salesDetail->invoiced == 0 && $salesDetail->packed == 0) {
                    $flag = 0;
                    if (count($backorders)) {
                        foreach ($backorders as $backorder) {
                            if (($backorder->item_id == $salesDetail->item_id) && ($backorder->estimate_id == $salesDetail->estimate_id)) {
                                $flag = 1;
                                break;
                            }
                        }
                    }
                    if ($flag == 1) {
                        continue;
                    }
                    $salesDetail->contact = $groupByEstimate[$salesDetail->estimate_id][0]->contact->display_name;
                    $salesDetail->estimate_no = $groupByEstimate[$salesDetail->estimate_id][0]->estimate_no;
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
        //dd($itemArray);
        $filtered = collect($itemArray)->filter(function ($value, $key) {
            return $value->quantity > $value->stock_in_hand;
        });
        $final = $filtered->all();
        if (!count($final)) {
            abort(400, 'Sorry no item left for backorder.');
        }
        return [
            'estimate_list' => collect($final)->groupBy('estimate_no'),
            'warehouse_id' => $warehouseArray[0]
        ];

    }

    /**
     * customer list
     *
     * @return mixed
     */
    public function customerList($customerId)
    {
        return Contact::where('organization_id', request()->_current_user->current_organization_id)
            ->where('id', $customerId)
            ->where('is_active', 1)
            ->orderByRaw("CAST(display_name AS UNSIGNED), display_name ASC")
            ->get();
    }

    /**
     * get estimate clone data
     *
     * @param integer $id
     * @return mixed
     */
    public function clone($id)
    {
        $estimate = $this->show($id,'clone');
        if (!$estimate) {
            abort(422, 'estimate not found');
        }
        $estimateCount = Estimates::withTrashed()->where('organization_id', request()->get('_current_user')
                ->current_organization_id)->count() + 1;;

        $estimateNO = str_pad($estimateCount, 6, '0', STR_PAD_LEFT);
//        $finalEstimateNo = request()->get('_current_organization_prefix_preference')['estimate']->soFormat.'-'.$estimateNO;
        $finalEstimateNo =  with(new NumberPreferenceService())->getEstimatesPreference()->preferences->estFormat.'-'.$estimateNO;
        //$estimate->estimate_no = 'SO-' . str_pad($estimateCount, 6, '0', STR_PAD_LEFT);
        $estimate->estimate_no = $finalEstimateNo;
        return ([
            'tax_list' => $this->taxService->listByName(),
            'sales_person' => with(new SalesOrderService())->salesPerson(),
            'base_currency' => with(new OrganizationService())->getBaseCurrency(request()->get('_current_user')->current_organization_id),
            'preference_list' => [
                'estimate_preference' => $this->preferenceService->getEstimatePreference(),
                'discount_preference' => $this->preferenceService->getDiscountPreference(),
                'stock_preference' => $this->preferenceService->getStockPreference()
            ],
            'warehouse_list' => $this->warehouseService->listByName(),
            'customer_list' => $this->customerList($estimate->customer_id),
            // 'customer_list' => $this->contactService->list('customer'),
            'delivery_method_list' => DeliveryMethod::where('organization_id', request()->_current_user->current_organization_id)->orderByRaw("CAST(name AS UNSIGNED), name asc")->get(),
            'item_list' => Item::with(['stocks' => function ($query) {
                $query->setEagerLoads([]);
                $query->select(['id', 'item_id', 'warehouse_id', 'physical_quantity', 'accounting_quantity']);
            }])
                ->select('id', 'name', 'sku', 'sales_unit_price', 'unit', 'images', 'inventory_type', 'upc', 'mpn', 'ean', 'isbn')
                ->where('is_active', 1)
                ->where('organization_id', request()->get('_current_user')->current_organization_id)
                //->orderBy('name', 'asc')
                ->orderByRaw("CAST(name AS UNSIGNED), name asc")
                ->get(),
            'estimate' => $estimate,
        ]);
    }

    /**
     * PDF generate
     *
     * @param integer $estimateId
     * @return mixed
     */
    public function pdf($estimateId)
    {
        $estimate = Estimates::where('id', $estimateId)
            ->with([
                'contact' => function ($query) {
                    $query->select(['id', 'display_name', 'company_name', 'work_phone', 'work_phone_secondary', 'mobile', 'mobile_secondary'])
                        ->setEagerLoads([]);
                },
                'estimatesDetails' => function ($query) {
                    $query->setEagerLoads([
                        'item' => function ($query) {
                            $query->select(['id', 'name', 'unit'])
                                ->setEagerLoads([]);
                        },
                        'tax' => function () {

                        }
                    ]);
                },
                'organization',
                'deliveryMethod'
            ])
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();

        if (!$estimate) {
            abort(422, 'estimate ID not found');
        };
        $organization = Organization::where('id', request()->_current_user->current_organization_id)->first();
        if (!$organization) {
            abort(422, 'Invalid Organization !');
        };
        $discount = 0;
        foreach ($estimate->estimatesDetails as $detail){
            $itemDiscountType = isset($detail->discount_type) ? $detail->discount_type : null;
            $itemDiscount = 0;

            switch ($itemDiscountType) {
                case 'amount':
                    $itemDiscount = isset($detail->discount_item_level) ? $detail->discount_item_level : 0;
                    break;
                case 'percent':
                    $itemDiscount = isset($detail->discount_item_level) ? ($detail->rate * $detail->quantity * $detail->discount_item_level) / 100 : 0;
                    break;
            }
            $discount = $discount + $itemDiscount;
        }
        $estimate->discount =  $discount;
        $estimate['sales_person'] = OrganizationUser::where('user_id', $estimate->sales_person_id)->with('users')->get();
        return \PDF::loadView('new-pdf.estimates-pdf', [
            'organization' => $organization,
            'estimate' => $estimate->toArray(),
        ])->download($estimate['estimate_no']);
    }
    /**
     * PDF generate and store
     *
     * @param integer $estimateId
     * @return mixed
     */
    public function pdfMobile($estimateId)
    {
        $estimate = Estimates::where('id', $estimateId)
            ->with([
                'contact' => function ($query) {
                    $query->select(['id', 'display_name', 'company_name', 'work_phone', 'work_phone_secondary', 'mobile', 'mobile_secondary'])
                        ->setEagerLoads([]);
                },
                'estimatesDetails' => function ($query) {
                    $query->setEagerLoads([
                        'items' => function ($query) {
                            $query->select(['id', 'name', 'unit'])
                                ->setEagerLoads([]);
                        },
                        'tax' => function () {

                        }
                    ]);
                },
                'organization',
                'deliveryMethod'
            ])
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();

        if (!$estimate) {
            abort(422, 'estimate ID not found');
        };

        $discount = 0;
        foreach ($estimate->estimateDetails as $detail){
            $itemDiscountType = isset($detail->discount_type) ? $detail->discount_type : null;
            $itemDiscount = 0;

            switch ($itemDiscountType) {
                case 'amount':
                    $itemDiscount = isset($detail->discount_item_level) ? $detail->discount_item_level : 0;
                    break;
                case 'percent':
                    $itemDiscount = isset($detail->discount_item_level) ? ($detail->rate * $detail->quantity * $detail->discount_item_level) / 100 : 0;
                    break;
            }
            $discount = $discount + $itemDiscount;
        }
        $estimate->discount =  $discount;
        $estimate['sales_person'] = OrganizationUser::where('user_id', $estimate->sales_person_id)->with('users')->get();

        $pdf = \PDF::loadView('new-pdf.sales-order-pdf', [
            'estimate' => $estimate->toArray(),
        ]);
        $img_name = imagickConversion($pdf,$estimate['estimate_no']);
        return $img_name;
    }
    /**
     * Imagic Jpg Folder Delete Function
     *
     * @param integer $estimateId
     * @return mixed
     */
    public function pdfMobileDelete($estimateId, $folderdate)
    {
        $estimate = Estimates::where('id', $estimateId)
            ->with([
                'contact' => function ($query) {
                    $query->select(['id', 'display_name', 'company_name', 'work_phone', 'work_phone_secondary', 'mobile', 'mobile_secondary'])
                        ->setEagerLoads([]);
                },
                'estimatesDetails' => function ($query) {
                    $query->setEagerLoads([
                        'items' => function ($query) {
                            $query->select(['id', 'name', 'unit'])
                                ->setEagerLoads([]);
                        },
                        'tax' => function () {

                        }
                    ]);
                },
                'organization',
                'deliveryMethod'
            ])
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();

        if (!$estimate) {
            abort(422, 'estimate ID not found');
        };

        $user_id = request()->_current_user->id;
        $date = $folderdate;

        $printFolderName =$estimate['estimate_no'].'_'.$user_id."_".$date;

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
     * print generate
     *
     * @param integer $estimateId
     * @return mixed
     */
    public function print($estimateId)
    {
        $estimate = Estimates::where('id', $estimateId)
            ->with([
                'contact' => function ($query) {
                    $query->select(['id', 'display_name', 'company_name', 'work_phone', 'work_phone_secondary', 'mobile', 'mobile_secondary'])
                        ->setEagerLoads([]);
                },
                'estimatesDetails' => function ($query) {
                    $query->setEagerLoads([
                        'items' => function ($query) {
                            $query->select(['id', 'name', 'unit'])
                                ->setEagerLoads([]);
                        },
                        'tax' => function () {

                        }
                    ]);
                },
                'organization',
                'deliveryMethod'
            ])
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();

        if (!$estimate) {
            abort(422, 'estimate ID not found');
        };

        $discount = 0;
        foreach ($estimate->estimateDetails as $detail){
            $itemDiscountType = isset($detail->discount_type) ? $detail->discount_type : null;
            $itemDiscount = 0;

            switch ($itemDiscountType) {
                case 'amount':
                    $itemDiscount = isset($detail->discount_item_level) ? $detail->discount_item_level : 0;
                    break;
                case 'percent':
                    $itemDiscount = isset($detail->discount_item_level) ? ($detail->rate * $detail->quantity * $detail->discount_item_level) / 100 : 0;
                    break;
            }
            $discount = $discount + $itemDiscount;
        }
        $estimate->discount =  $discount;
        return [
            'body' => view('pdf.sales-order-pdf')
                ->with(['estimate' => $estimate->toArray()])->render()
        ];
    }

    /**
     * Ready mail
     *
     * @param integer $estimateId
     * @return array
     * @throws \Throwable
     */
    public function readyMail($estimateId)
    {
        $estimate = Estimates::where('id', $estimateId)
            ->with([
                'contact' => function ($query) {
                    $query->select('id', 'display_name', 'contact_type_id', 'email', 'currency_id')
                        ->setEagerLoads([
                            'currency' => function ($query) {
                                $query->select('id', 'symbol');
                            }
                        ]);
                },
                'organization' => function ($query) {
                    $query->select('id', 'name', 'base_currency_id')
                        ->setEagerLoads([
                            'getCurrency' => function ($query) {
                                $query->select('id', 'symbol');
                            }
                        ]);
                }
            ])
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();

        if (!$estimate) {
            abort(422, 'estimate ID not found');
        };
        $organization = Organization::where('id', request()->_current_user->current_organization_id)->first();
        if (!$organization) {
            abort(422, 'Invalid Organization !');
        };
        $estimate->contact->currency = $estimate->contact->currency_id > 0 ?
            $estimate->contact->currency->symbol : $estimate->organization->getCurrency->symbol;

        $contactPersons = ContactPerson::select('id', 'salutation', 'first_name', 'last_name', 'email')->where('email','!=','')
            ->whereNotNull('email')->where('email','!=','')->where('contact_id', $estimate->contact->id)->get();
        if($estimate->contact->email){
            $contactPersons[] = ['id'=>0,'email'=>$estimate->contact->email];
        }
        $contactPersons = $contactPersons->toArray();
        $keys = array_column($contactPersons, 'id');
        array_multisort($keys, SORT_ASC, $contactPersons);
        return [
            'email' => $estimate->contact->email,
            'subject' => 'Estimate ' . $estimate->estimate_no . ' from ' . $estimate->organization->name,
            'body' => view('emails.estimateEmailTemplate')
                ->with(['estimate' => $estimate,'organization' => $organization])->render(),
            'defaultFileName' => 'Estimate - ' . $estimate->estimate_no,
            'contact_persons' => $contactPersons
        ];
    }

    /**
     * Send mail
     *
     * @param integer $estimateId
     * @param string $emails
     * @param null|string $subject
     * @param null|string $body
     * @param null|array $cc
     * @param null|array $files
     * @return string
     */
    public function sendMail($estimateId, $emails, $subject = null, $body = null, $cc = null, $files = null, $defaultFileStatus)
    {
        $allEmails = explode(",",$emails);
        $estimate = Estimates::where('id', $estimateId)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();
        if (!$estimate) {
            abort(422, 'estimate not found');
        }
        if ($estimate->status == 'draft') {
            $estimate->status = 'sent';
            $estimate->save();
        } elseif ($estimate->status == 'sent') {
        $estimate->status = 're_sent';
        $estimate->save();
    }
        $pdfFile = null;
        $pdfFileName = null;
        if($defaultFileStatus){
            $pdfFile = $this->pdf($estimateId);
            $pdfFileName = 'Estimate - ' . $estimate->estimate_no;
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
        $this->emailHistory($estimate, '', $emails, $body, 'estimates');
    }

    /**
     * estimate invoice list
     *
     * @param integer $id
     * @return array
     */
    public function estimateInvoiceList($id)
    {
        $estimate = Estimates::where('id', $id)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();
        if (!$estimate) {
            abort(422, 'Estimate not found');
        }
        $estimateInvoiceIds = InvoiceItemDetail::where('estimate_id', $id)->get()->pluck('invoice_id')->toArray();

        $invoices =  Invoice::whereIn('id', $estimateInvoiceIds)
            ->with([
                'customer' => function ($query) {
                    $query->select(['id', 'display_name', 'first_name', 'last_name', 'salutation', 'email']);
                },
                'currency'
            ])
            ->orderBy('created_at', 'DESC')
            ->get();
        if($invoices) {
            foreach($invoices as $inv){
                if($inv->display_name){$customer_name = $inv->display_name;}else{$customer_name = $inv->customer->display_name;};
                $inv->customer_name = $customer_name;
                $inv->currency_symbol = $inv->currency->symbol;
            }
        }
        return $invoices;
    }

    /**
     * estimate package list
     *
     * @param integer $id
     * @return array
     */
    public function estimatePackageList($id)
    {
        $estimate = Estimates::where('id', $id)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();
        if (!$estimate) {
            abort(422, 'estimate not found');
        }
        $customer = Contact::where(['id' => $estimate->customer_id,'organization_id' => request()->_current_user->current_organization_id])->first();
        $packageList = Package::where('organization_id', request()->_current_user->current_organization_id)
            ->where('estimate_id', $id)
            ->get();
        if($packageList) {
            foreach($packageList as $pkg) {
                $pkg->customer_name = $customer->display_name;
            }
        }
        $hideCreateButton = false;
        $estimateItemDetails = EstimatesItemDetail::
        select(
            DB::raw('(estimate_item_details.quantity - estimate_item_details.packed) AS remaining_quantity'),
            'quantity',
            'warehouse_id',
            'packed',
            'item_id',
            'dropshipped',
            'backordered',
            'id'
        )
            ->where('estimate_id', $id)
            ->where('dropshipped', 0)
            ->whereRaw('quantity > packed ')
            ->get();

        if(count($estimateItemDetails) === 0){
            $hideCreateButton = true;
        }
        return ['list' => $packageList, 'hide_button' => $hideCreateButton];
    }

    /**
     * estimate package list
     *
     * @param integer $id
     * @return array
     */
    public function estimateSalesReturnList($id)
    {
        $salesReturn = SaleReturn::where('sale_order_id', $id)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->where('deleted_at', NULL)
            ->with("estimate")
            //->with("salesReturnDetails")
            //->with("returnReceives")
            ->get();
        if (!$salesReturn) {
            abort(422, 'Sales Return not found');
        }
        if (count($salesReturn) == 0) {
            //abort(422, 'Sales Return not found');
            return [];
        }
        $customer = Contact::where(['id' => $salesReturn[0]->estimate->customer_id,'organization_id' => request()->_current_user->current_organization_id])->first();
        foreach($salesReturn as $saleRet) {
            $saleRet->customer_name = $customer->display_name;
            $estimate = $saleRet->estimate;
            foreach ($estimate->estimateDetails as $key => $detail) {
                if ($detail->shipped > 0) {
                    if($detail->warehouse_id == null){
                      $detail->warehouse_id = $estimate->warehouse_id;
                    }
                    $sale_return = SalesReturnDetails::getSaleReturn(request()->get('_current_user')->current_organization_id, $estimate->id, $detail->item_id, $detail->warehouse_id, null);
                    $returnAddedQuantity = 0;
                    $remainingQuantity = 0;
                    if ($sale_return) {
                        $all_sale_returns = SalesReturnDetails::getAllSaleReturns(request()->get('_current_user')->current_organization_id, $estimate->id, $detail->item_id, $detail->warehouse_id, null);
                        foreach ($all_sale_returns as $ret) {
                            $returnAddedQuantity = $returnAddedQuantity + $ret->quantity;
                        }
                    }
                    //var_dump($returnAddedQuantity);
                    $remainingQuantity = $detail->shipped - $returnAddedQuantity;

                    $detail->setAttribute("return_quantity_added", $returnAddedQuantity);
                    $detail->setAttribute("return_quantity_remaining", $remainingQuantity);
                } else {
                    $estimate->estimateDetails->forget($key);
                }
            }

            $maxKey = 0;
            foreach($estimate->estimateDetails as $key=>$det){
              if($key > $maxKey){
                $maxKey = $key;
              }
            }
            $forChange = array();
            for ($i = 0; $i <= $maxKey; $i++) {
                if (isset($estimate->estimateDetails[$i])) {
                    $forChange[] = $estimate->estimateDetails[$i];
                } else {
                    continue;
                }
            }
            $final = array_values($forChange);
            $estimate->estimate_details = $final;
            $saleRet->estimate = $estimate;
        }

        foreach($salesReturn as $saleR) {
            $remaining = 0;
            foreach($saleR->estimate->estimate_details as $det){
                if($det->shipped > 0){
                    $remaining = $remaining + $det->return_quantity_remaining;
                }
            }
            $saleR->setAttribute("quantity_remaining", $remaining);
        }

        return $salesReturn;
    }

    /**
     * Estimates item previous sold price
     *
     * @param integer $id
     * @return object
     */
    public function previousSoldPrice($customerId, $itemId, $objectType = null, $objectId = null)
    {
        $salesPerson = CheckUserRole(request()->_current_user);
        if($objectType != null){
            if($objectType == 'estimates'){
                $estimate = Estimates::select('estimate_item_details.rate')
                    ->leftJoin('estimate_item_details', 'estimates.id', '=', 'estimate_item_details.estimate_id')
                    ->where('estimate_item_details.item_id', $itemId)
                    ->where('estimate_item_details.rate', '>', 0)
                    ->whereNotIn('estimates.status', ['draft','pending'])
                    ->where('estimates.customer_id', $customerId)
                    ->where(function ($query) use ($objectId) {
                        $query->where('estimate_item_details.estimate_id', '<>', $objectId)
                            ->orWhereNull('estimate_item_details.estimate_id');
                    }
                    );
                if($salesPerson){
                    $estimate = $estimate->where('estimates.sales_person_id', request()->_current_user->id);
                }
                $estimate = $estimate->orderBy('estimates.created_at', 'desc')
                    ->orderBy('estimate_item_details.rate', 'desc')
                    ->first();
                if($estimate) {
                    return $estimate->rate;
                }
                else {
                    return 0;
                }
            }
            else if($objectType == 'invoice'){
                $invoice = Invoice::select('invoice_item_details.rate')
                    ->leftJoin('invoice_item_details', 'invoices.id', '=', 'invoice_item_details.invoice_id')
                    ->where('invoice_item_details.item_id', $itemId)
                    ->where('invoice_item_details.rate', '>', 0)
                    ->whereNotIn('invoices.status', ['draft','void'])
                    ->where('invoices.customer_id', $customerId)
                    ->where(function ($query) use ($objectId) {
                        $query->where('invoice_item_details.invoice_id', '<>', $objectId)
                            ->orWhereNull('invoice_item_details.invoice_id');
                    }
                    );
                if($salesPerson){
                    $invoice = $invoice->where('sales_person_id', request()->_current_user->id);
                }
                $invoice = $invoice->orderBy('invoices.created_at', 'desc')
                    ->orderBy('invoice_item_details.rate', 'desc')
                    ->first();
                if($invoice) {
                    return $invoice->rate;
                }
                else {
                    return 0;
                }
            }
        }
        $invoice = Invoice::select('invoice_item_details.rate')
            ->leftJoin('invoice_item_details', 'invoices.id', '=', 'invoice_item_details.invoice_id')
            ->where('invoice_item_details.item_id', $itemId)
            ->where('invoice_item_details.rate', '>', 0)
            ->whereNotIn('invoices.status', ['draft','void'])
            ->where('invoices.customer_id', $customerId);
        if($salesPerson){
            $invoice = $invoice->where('invoices.sales_person_id', request()->_current_user->id);
        }
        $invoice = $invoice->orderBy('invoices.created_at', 'desc')
            ->orderBy('invoice_item_details.rate', 'desc')
            ->first();
        if($invoice) {
            return $invoice->rate;
        }
        else {
            return 0;
        }
    }

    /**
     * estimates item previous sold price Post
     *
     * @param array $itemId
     * @param string $objectType
     * @param integer $objectId
     * @return object
     */
    public function previousSoldPricePost($customerId, $itemId, $objectType = null, $objectId = null)
    {
        $salesPerson = CheckUserRole(request()->_current_user);
        if($objectType != null){
            if($objectType == 'estimates'){
                $estimate = Estimates::select('estimate_item_details.item_id', 'estimate_item_details.rate','estimate_item_details.created_at')
                    ->leftJoin('estimate_item_details', 'estimates.id', '=', 'estimate_item_details.estimate_id')
                    ->whereIn('estimate_item_details.item_id', $itemId)
                    ->where('estimate_item_details.rate', '>', 0)
                    ->whereNotIn('estimates.status', ['draft','pending'])
                    ->where('estimates.customer_id', $customerId)
                    ->where("estimate_item_details.created_at", "=" ,
                        DB::raw("(SELECT MAX(created_at) FROM estimate_item_details p2 WHERE p2.item_id = estimate_item_details.item_id
                        and rate > 0 and organization_id = estimate_item_details.organization_id AND estimate_id IN (SELECT id FROM estimates
                        WHERE customer_id = ".$customerId." and status NOT IN ('draft', 'pending') AND deleted_at is null))"))
                    /*->where(function ($query) use ($objectId) {
                        $query->where('invoice_item_details.sales_order_id', '<>', $objectId)
                            ->orWhereNull('invoice_item_details.sales_order_id');
                    }
                    )*/
                    ->groupBy('estimate_item_details.item_id');

                if($salesPerson){
                    $estimate = $estimate->where('estimates.sales_person_id', request()->_current_user->id);
                }
                $estimate = $estimate->orderBy('estimates.created_at', 'desc')
                    ->orderBy('estimate_item_details.rate', 'desc')
                    ->get();
                if($estimate) {
                    return $estimate;
                }
                else {
                    return 0;
                }
            }
            else if($objectType == 'invoice'){
                $invoice = Invoice::select('invoice_item_details.item_id', 'invoice_item_details.rate', 'invoice_item_details.created_at')
                    ->leftJoin('invoice_item_details', 'invoices.id', '=', 'invoice_item_details.invoice_id')
                    ->whereIn('invoice_item_details.item_id', $itemId)
                    ->where('invoice_item_details.rate', '>', 0)
                    ->whereNotIn('invoices.status', ['draft','void'])
                    ->where('invoices.customer_id', $customerId)
                    ->where("invoice_item_details.created_at", "=" ,
                        DB::raw("(SELECT MAX(created_at) FROM invoice_item_details p2 WHERE p2.item_id = invoice_item_details.item_id
                        and rate > 0 and organization_id = invoice_item_details.organization_id AND invoice_id IN (SELECT id FROM invoices
                        WHERE customer_id = ".$customerId." and status NOT IN ('draft', 'void') AND deleted_at is null))"))
                    /*->where(function ($query) use ($objectId) {
                        $query->where('invoice_item_details.invoice_id', '<>', $objectId)
                            ->orWhereNull('invoice_item_details.invoice_id');
                    }
                    )*/
                    ->groupBy('invoice_item_details.item_id');
                if($salesPerson){
                    $invoice = $invoice->where('sales_person_id', request()->_current_user->id);
                }
                $invoice = $invoice->orderBy('invoices.created_at', 'desc')
                    ->orderBy('invoice_item_details.rate', 'desc')
                    ->get();
                if($invoice) {
                    return $invoice;
                }
                else {
                    return 0;
                }
            }
        }
            dd('out');
        $invoice = Invoice::select('invoice_item_details.item_id', 'invoice_item_details.rate', 'invoice_item_details.created_at')
            ->leftJoin('invoice_item_details', 'invoices.id', '=', 'invoice_item_details.invoice_id')
            ->whereIn('invoice_item_details.item_id', $itemId)
            ->where('invoice_item_details.rate', '>', 0)
            ->whereNotIn('invoices.status', ['draft','void'])
            ->where('invoices.customer_id', $customerId)
            ->where("invoice_item_details.created_at", "=" ,
                DB::raw("(SELECT MAX(created_at) FROM invoice_item_details p2 WHERE p2.item_id = invoice_item_details.item_id
                        and rate > 0 and organization_id = invoice_item_details.organization_id AND invoice_id IN (SELECT id FROM invoices
                        WHERE customer_id = ".$customerId." and status NOT IN ('draft', 'void') AND deleted_at is null))"))
            ->groupBy('invoice_item_details.item_id');
        if($salesPerson){
            $invoice = $invoice->where('invoices.sales_person_id', request()->_current_user->id);
        }
        $invoice = $invoice->orderBy('invoices.created_at', 'desc')
            ->orderBy('invoice_item_details.rate', 'desc')
            ->get();
        if($invoice) {
            return $invoice;
        }
        else {
            return 0;
        }
    }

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
        $contacts = $this->getContacts($view,$search,$contactId,2,$orgId,$module);
        $contacts = Contact::getPendingInvoices($contacts, $orgId);
        return $contacts;
    }

    /**
     * Get items for drop-down
     *
     * @param integer $view
     * @param integer $page
     * @param integer $search
     * @param integer $itemId
     * @return mixed
     */
    public function getDropDownItems($view,$page,$search,$itemId){
        $orgId = request()->_current_user->current_organization_id;
        return $this->getItems($view,$page,$search,$itemId,$orgId);
    }

    public  function getTotalStatusCount($baseCurrency,$today,$maxEstimateAge,
                                         $organizationId, $start, $end,$date_range,$salesPerson){

        $estimate =  Estimates::select(DB::raw("*"))->where('organization_id',$organizationId);

        if($salesPerson){
            if($salesPerson === true){
                $estimate->where('sales_person_id', request()->_current_user->id);
            } else if($salesPerson != 'sales_person'){
                if(isset($preferences->preferences->show_admin_records)){
                    $showAllRecords = $estimate->preferences->show_admin_records;
                }else{
                    $showAllRecords = false;
                }
                if(!$showAllRecords){
                    $orgUsers = GetOrganizationSalesPersons($organizationId,request()->_current_user->id);
                    $estimate->whereIn('sales_person_id', $orgUsers);
                }

            }
        }
        if ($date_range) {
            $dateRange = DateRangeFilter($date_range, $today, $start, $end);
            if ($dateRange['start'] === $dateRange['end']) {
                $estimate->whereDate('estimate_date', $dateRange['start'])->get()->toArray();
            } else {
                $estimate->whereBetween('estimate_date', [$dateRange['start'], $dateRange['end']])->get()->toArray();
            }
        }
        $Sent = (clone $estimate)->where(function ($query) {
            $query->where('status','=','sent')
                ->orWhere('status','=','re_sent');
        })->where('expiry_date' ,'>', $today)->pluck('total')->toArray();
        $totalSentEstimatesAmount = $baseCurrency->symbol.number_format(array_sum($Sent),2);
        $totalSentEstimates = count($Sent);

        $rejected = (clone $estimate)->where('status','rejected')
            ->pluck('total')->toArray();
        $totalRejectedEstimatesAmount =$baseCurrency->symbol.number_format(array_sum($rejected),2);
        $totalRejectedEstimates = count($rejected);

        $closed = (clone $estimate)->where('status','closed')
            ->pluck('total')->toArray();
        $totalClosedEstimatesAmount = $baseCurrency->symbol.number_format(array_sum($closed),2);
        $totalClosedEstimates = count($closed);

        $accepted = (clone $estimate)->where('status','accepted')->where('deleted_at', null)
            ->whereRaw("DATE_ADD(estimate_accept_date , INTERVAL ".$maxEstimateAge.") > '".$today."'")
            ->pluck('total')->toArray();
        $totalAcceptedEstimatesAmount = $baseCurrency->symbol.number_format(array_sum($accepted),2);
        $totalAcceptedEstimates = count($accepted);

        return [
            'total_sent' =>  $totalSentEstimates,
            'total_sent_amount' => $totalSentEstimatesAmount,
            'total_rejected' =>  $totalRejectedEstimates,
            'total_rejected_amount' => $totalRejectedEstimatesAmount,
            'total_closed' =>  $totalClosedEstimates,
            'total_closed_amount' => $totalClosedEstimatesAmount,
            'total_accepted' =>  $totalAcceptedEstimates,
            'total_accepted_amount' => $totalAcceptedEstimatesAmount,

        ];
    }
    /**
     * handle sales orders invoice and shipment status
     *
     * @param integer $id
     * @return mixed
     */
    public function handleEstimateStatus($id)
    {
        $estimateDetail = EstimatesItemDetail::select(DB::raw('sum(invoiced) invoiced, sum(packed) packed, sum(delivered) delivered, sum(quantity) quantity'))
            ->where('estimate_id', $id)
            ->first();
        $estimate = Estimates::where('id', $id)->first();

        if ($estimateDetail->invoiced == 0) {
            $estimate->invoice_status = null;
        }
        if ($estimateDetail->invoiced < $estimateDetail->quantity && $estimateDetail->invoiced > 0) {
            $estimate->invoice_status = 'partially invoiced';
        }
        if ($estimateDetail->invoiced == $estimateDetail->quantity && $estimateDetail->invoiced > 0) {
            $estimate->invoice_status = 'invoiced';
        }
        $estimate->save();
    }

    /**
     * Invoices Credit Notes list
     *
     * @param integer $id
     * @return array
     */
    public function EstimateInvoicesList($id)
    {
        $invoices = Invoice::where('estimate_id', $id)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->where('deleted_at', NULL)
            ->with("invoiceDetails")
            ->get();


        if (!$invoices) {
            abort(422, 'Invoice not found');
        }
        if (count($invoices) == 0) {
            return [ 'invoices' => []];
        }
        return [ 'invoices' => $invoices];
    }
}
