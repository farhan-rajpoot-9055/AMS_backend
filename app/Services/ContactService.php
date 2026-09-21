<?php

namespace App\Services;

use App\Mail\MailWithPdfAndFiles;
use App\Models\ActivityLog;
use App\Models\AdvancePayment\AdvancePayment;
use App\Models\Attachment;
use App\Models\Bill\Bill;
use App\Models\Contact\Contact;
use App\Models\Contact\ContactPerson;
use App\Models\Country;
use App\Models\Currency\GlobalCurrency;
use App\Models\Estimates\Estimates;
use App\Models\Invoice\Invoice;
use App\Models\Item\Item;
use App\Models\Journal\Journal;
use App\Models\Journal\JournalEntries;
use App\Models\Organization\Organization;
use App\Models\PurchaseOrder\PurchaseOrder;
use App\Models\SalesOrder\SalesOrder;
use App\Models\SalesReturn\CreditNoteDetails;
use App\Models\SalesReturn\CreditNotes;
use App\Models\SalesReturn\SaleReturn;
use App\Models\User;
use App\Queries\PaymentReceiveReportQuery;
use App\Services\Invoice\InvoiceTermService;
use App\Services\SalesOrder\SalesOrderService;
use App\Traits\TransactionTrait;
use App\Traits\JournalTrait\ContactJournalTrait;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use App\Models\Currency\Currency;
use Illuminate\Support\Facades\Storage;
use \PDF;

use Seebiz\SummaryFieldsEnhancer\SummaryFieldsEnhancer as SummaryFields;
use Illuminate\Support\Str;

class ContactService
{
   use TransactionTrait;
   use ContactJournalTrait;

    private $currencyService;
    private $activityLogService;
    private $invoiceTermService;
    private $checkEmailService;
    private $paymentReceiveReportQuery;
    private $attachmentService;

    public function __construct()
    {
        $this->currencyService = new CurrencyService;
        $this->activityLogService = new ActivityLogService();
        $this->invoiceTermService = new InvoiceTermService();
        $this->checkEmailService = new EmailCheckService();
        $this->paymentReceiveReportQuery = new PaymentReceiveReportQuery();
        $this->attachmentService = new AttachmentService();
    }

    /**
     * Get all contacts
     *
     * @param $contactType
     * @param string $sortBy
     * @param string $orderBy
     * @param null $view
     * @param null $search
     * @param null $searchByAlphabet
     * @param null $page
     * @param string $status
     * @param null $currentBalanceFilter
     * @param integer $currentBalanceStartRange
     * @param integer $currentBalanceEndRange
     * @return mixed
     */
    public function list($contactType, $sortBy = 'created_at', $orderBy = 'desc', $view = null, $search = null, $searchByAlphabet = null, $page=null, $status = 'all', $currentBalanceFilter = null, $currentBalanceStartRange = 0, $currentBalanceEndRange = 0, $isApplied)
    {
        $organizationId = request()->_current_user->current_organization_id;
        $userId = request()->get('_current_user')->id;
        $moduleName = 'contact';
        if($contactType == 'customer'){
            $subModule = 'customer';
        }elseif($contactType == 'vendor'){
            $subModule = 'supplier';
        }
        //check Module Permission
        if ($isApplied == null) {
            $userFilterPref = UserFilterPreference($subModule);
            $currentBalanceFilter     = $userFilterPref['current_balance_filter'];
            $currentBalanceStartRange = $userFilterPref['current_balance_start_range'];
            $currentBalanceEndRange   = $userFilterPref['current_balance_end_range'];
            $status                   = $userFilterPref['status'];
        }


        $CheckModulesPermission = CheckModulesPermission( $userId , $organizationId , $moduleName);

        $result = Contact::leftJoin('contact_types', function ($join) {
            $join->on('contacts.contact_type_id', '=', 'contact_types.id')
                ->where('contact_types.deleted_at', null);
        })
            ->leftJoin('currencies', function ($join) {
                $join->on('contacts.currency_id', '=', 'currencies.id')
                    ->where('currencies.deleted_at', null);
            })
            ->select(
                'contacts.*',
                'contact_types.contact_type',
                'currencies.name  as currencyName'
            )
            ->where('contacts.organization_id', $organizationId);

        if( $CheckModulesPermission['data']->platform_type == config('app.platformtype_name')){  // books
            $result = $result->WhereJsonContains('contacts.platform_type',config('app.platformtype_name'));
        }
        elseif($CheckModulesPermission['data']->platform_type == 'ims,books'){
            $result = $result->where(function($query){
                $query->WhereJsonContains('contacts.platform_type',config('app.ims')) //ims
                ->orWhereJsonContains('contacts.platform_type',config('app.platformtype_name'));
            });
        }

        switch ($contactType) {
            case 'vendor':
                $result = $result->where('contacts.contact_type_id', 1);
                break;
            case 'customer':
                $result = $result->where('contacts.contact_type_id', 2);
                break;
        }
        if ($status) {
            switch ($status) {
                case 'all':
                    break;
                case 'active':
                    $result = $result->where('contacts.is_active', 1);
                    break;
                case 'inactive':
                    $result = $result->where('contacts.is_active', 0);
                    break;
            }
        }

        if ($search) {
            $search = addslashes($search);
            $search = str_replace("%","\%",$search);
            $suggestSearch = explode(" ", $search);
            $searchFirsLetter = $suggestSearch[0];
            $result = $result->where(function($query) use ($searchFirsLetter){
                $query->where('contacts.display_name', 'like', '%' .$searchFirsLetter. '%')
                    ->orWhere('contacts.first_name', 'like', '%' .$searchFirsLetter. '%')
                    ->orWhere('contacts.last_name', 'like', '%' .$searchFirsLetter. '%')
                    ->orWhere('contacts.company_name', 'like', '%' .$searchFirsLetter. '%')
                    ->orWhere('contacts.work_phone', 'like', '%' .$searchFirsLetter. '%');
            })
                ->orderByRaw('CASE
                WHEN contacts.display_name = "'.$search.'" THEN 1
                WHEN contacts.first_name = "'.$search.'" THEN 2
                WHEN contacts.last_name = "'.$search.'" THEN 3
                WHEN contacts.company_name = "'.$search.'" THEN 4
                WHEN contacts.work_phone = "'.$search.'" THEN 5
                WHEN contacts.display_name LIKE "'.$search.'%" THEN 6
                WHEN contacts.first_name LIKE "'.$searchFirsLetter.'%" THEN 7
                WHEN contacts.last_name LIKE "'.$searchFirsLetter.'%" THEN 8
                WHEN contacts.company_name LIKE "'.$searchFirsLetter.'%" THEN 9
                WHEN contacts.work_phone LIKE "'.$searchFirsLetter.'%" THEN 10
                WHEN contacts.display_name LIKE "%'.$search.'%" THEN 11
                WHEN contacts.first_name LIKE "%'.$searchFirsLetter.'%" THEN 12
                WHEN contacts.last_name LIKE "%'.$searchFirsLetter.'%" THEN 13
                WHEN contacts.company_name LIKE "%'.$searchFirsLetter.'%" THEN 14
                WHEN contacts.work_phone LIKE "%'.$searchFirsLetter.'%" THEN 15
                ELSE 16
                END');
        }
        if($searchByAlphabet) {
            if($searchByAlphabet == 'num') {
                $result = $result->whereRaw("contacts.display_name regexp '^[0-9]'");
            }else {
                $result = $result->where('contacts.display_name', 'like', $searchByAlphabet. '%' );
            }
        }
        if($page == -1){
            $result = $result->groupBy('contacts.id')->orderByRaw("contacts.display_name REGEXP '^[^A-Za-z]' ASC, contacts.display_name ASC");
            $result->data = $result->get();
            $highmatch = collect();
            $data = collect();
            $highmatch->put('data', $data);
            $result->each(function ($contact) use ($search, &$highmatch){
                if(Str::startsWith(strtolower($contact->display_name), strtolower($search)) === True){
                    $highmatch['data']->push($contact);
                }
            });
            $highmatch->sortBy('contacts.display_name');
            $lowmatch = collect();
            $lowmatch->put('data', $data);
            $result->each(function ($contact) use ($search, &$lowmatch){
                if(Str::startsWith(strtolower($contact->display_name), strtolower($search)) !== True){
                    $lowmatch['data']->push($contact);
                }
            });
            $finalResult = $highmatch->merge($lowmatch);
            $contact_ids = '';
            $contact_ids = $finalResult['data']->pluck('id');
            $payables = Contact::getPayablesAll($organizationId, $contact_ids);
            $receivables = Contact::getReceivablesAll($organizationId, $contact_ids);
            foreach($finalResult['data'] as $res){
                if($res->contact_type_id == 1){
                    $res->payable = (isset($payables[$res->id])) ? $payables[$res->id] : 0;
                    $res->receivable = 0;
                }

                if($res->contact_type_id == 2){
                    $openingBalance = isset($res->opening_balance) ? formatNumber($res->opening_balance, 'price') : 0;
                    $receivable = (isset($receivables[$res->id])) ? $receivables[$res->id]['receivedTotal'] : 0;
                    $res->receivable = $openingBalance + $receivable;
                    $res->payable = 0;
                }
            }
            if($currentBalanceFilter){
                $receivableOrPayable = $contactType == 'customer' ? 'receivable' : 'payable';
                switch($currentBalanceFilter){
                    case 'all':
                        $finalResult = $finalResult['data']->where('organization_id', $organizationId);
                        $finalResult = array_values($finalResult->toArray());
                        break;
                    case 'is_equal_to':
                        $finalResult = $finalResult['data']->where($receivableOrPayable, $currentBalanceStartRange);
                        $finalResult = array_values($finalResult->toArray());
                        break;
                    case 'is_greater_than':
                        $finalResult = $finalResult['data']->where($receivableOrPayable, '>' ,$currentBalanceStartRange);
                        $finalResult = array_values($finalResult->toArray());
                        break;
                    case 'is_less_than':
                        $finalResult = $finalResult['data']->where($receivableOrPayable, '<' ,$currentBalanceStartRange);
                        $finalResult = array_values($finalResult->toArray());
                        break;
                    case 'is_greater_than_or_equal_to':
                        $finalResult = $finalResult['data']->where($receivableOrPayable, '>=' ,$currentBalanceStartRange);
                        $finalResult = array_values($finalResult->toArray());
                        break;
                    case 'is_less_than_or_equal_to':
                        $finalResult = $finalResult['data']->where($receivableOrPayable, '<=' ,$currentBalanceStartRange);
                        $finalResult = array_values($finalResult->toArray());
                        break;
                    case 'in_between':
                        $finalResult = $finalResult['data']->whereBetween($receivableOrPayable, [$currentBalanceStartRange,$currentBalanceEndRange]);
                        $finalResult = array_values($finalResult->toArray());
                        break;
                }
            }

            return $finalResult;
        }

        if ($view) {
            if($sortBy == 'updated_at' || $sortBy == 'created_at'){
                $result = $result->groupBy('contacts.id')->orderBy($sortBy, $orderBy);
            }
            else{
                $result = $result->groupBy('contacts.id')->orderByRaw("contacts.display_name REGEXP '^[^A-Za-z]' ".$orderBy.", contacts.display_name ".$orderBy);
            }
            $result = $result->paginate($view);
//            $result = GetCustomPagination($result, $page, $view);
//            return $result;
            $contact_ids = '';
            $contact_ids = $result->pluck('id');
            //var_dump($contact_ids);
            $payables = Contact::getPayablesAll($organizationId, $contact_ids);
            //var_dump($payables);
            $receivables = Contact::getReceivablesAll($organizationId, $contact_ids);
            foreach($result as $res){
                if($res->contact_type_id == 1){
                    $res->payable = (isset($payables[$res->id])) ? $payables[$res->id] : 0;
                    $res->receivable = 0;
                }
                if($res->contact_type_id == 2){
                    $openingBalance = isset($res->opening_balance) ? formatNumber($res->opening_balance, 'price') : 0;
                    $receivable = (isset($receivables[$res->id])) ? $receivables[$res->id]['receivedTotal'] : 0;
                    $res->receivable = $openingBalance + $receivable;
                    $res->payable = 0;
                }
            }
            // Clone $result to preserve original structure
            $originalResult = clone $result;

            if($currentBalanceFilter){
                $receivableOrPayable = $contactType == 'customer' ? 'receivable' : 'payable';
                switch($currentBalanceFilter){
                    case 'all':
                        $result = $result->where('organization_id', $organizationId);
                        break;
                    case 'is_equal_to':
                        $result = $result->where($receivableOrPayable, $currentBalanceStartRange);
                        break;
                    case 'is_greater_than':
                        $result = $result->where($receivableOrPayable, '>' ,$currentBalanceStartRange);
                        break;
                    case 'is_less_than':
                        $result = $result->where($receivableOrPayable, '<' ,$currentBalanceStartRange);
                        break;
                    case 'is_greater_than_or_equal_to':
                        $result = $result->where($receivableOrPayable, '>=' ,$currentBalanceStartRange);
                        break;
                    case 'is_less_than_or_equal_to':
                        $result = $result->where($receivableOrPayable, '<=' ,$currentBalanceStartRange);
                        break;
                    case 'in_between':
                        $result = $result->whereBetween($receivableOrPayable, [$currentBalanceStartRange, $currentBalanceEndRange]);
                        break;
                }

                $filteredData = array_values($result->toArray());

                return [
                    'current_page' => $originalResult->currentPage(),
                    'data' => $filteredData,
                    'first_page_url' => $originalResult->url(1),
                    'from' => $originalResult->firstItem(),
                    'last_page' => $originalResult->lastPage(),
                    'last_page_url' => $originalResult->url($originalResult->lastPage()),
                    'links' => $originalResult->links(),
                    'next_page_url' => $originalResult->nextPageUrl(),
                    'path' => $originalResult->url($originalResult->currentPage()),
                    'per_page' => $originalResult->perPage(),
                    'prev_page_url' => $originalResult->previousPageUrl(),
                    'to' => $originalResult->lastItem(),
                    'total' => $originalResult->total()
                ];
            }

            // Return original $result structure if no filter is applied
            return $originalResult;
            //return $result;
        }
    }

    public function tilesCount($contactType){
        $type = ($contactType == 'customer') ? 2 : 1;
        return Contact::selectRaw( "COUNT(CASE WHEN is_active = 1 THEN 1 END) AS active_count,COUNT(CASE WHEN is_active = 0 THEN 1 END) AS inactive_count")
            ->where(['organization_id' => request()->_current_user->current_organization_id, 'contact_type_id' => $type])->first();
    }

    /**
     * Get required data to add new contact
     *
     * @return mixed
     */
    public function getCreateData()
    {
        $currencies_list = $this->currencyService->list();
        $paymentModes = with(new PaymentModeService())->list();
        $org = Organization::where('id',request()->_current_user->current_organization_id)->first();
        foreach ($currencies_list as $item) {
            if($item->id == $org->base_currency_id){
                $item->base_currency = true;
            } else{
                $item->base_currency = false;
            }
        }
        $salesPersons = with(new SalesOrderService())->salesPerson('invoice');
        $showSalePersonField = true;
        $server = env('APP_SERVER');
        if($server && $server === 'live_server'){
            $envOrgIDs = explode(',',config('constants.EDIT_ITEM_UNIT_TAX_USER_ORG_ID'));
            $showSalePersonField = (in_array(request()->_current_user->current_organization_id,$envOrgIDs)) ? true : false;
        }
        return [
            'currencies' => $currencies_list,
            'invoice_terms' => $this->invoiceTermService->list(),
            'countries' => Country::where('is_active', 1)->get(),
            'payment_mode' => $paymentModes,
            'currency_editable' => false,
            'sales_persons' => $salesPersons,
            'show_sales_person_field' => $showSalePersonField
        ];
    }

    /**
     * handle contact photo
     *
     * @param $photo
     * @return string
     */
    private function handleContactPhoto($photo,$authId,$contactName)
    {
        if ($photo) {
            $organizationId = request()->_current_user->current_organization_id;
            $rand = str_random(3);
            $fileName = strtolower(preg_replace("/[^a-zA-Z]/", "", $contactName).'-'.$rand.'-'.request()->get('_current_user')->id);
            $filePath = 'contact-image/' . request()->get('_current_user')->id . '/' . $fileName . '.'
                . strtolower($photo->getClientOriginalExtension());
            $diskName = GetDiskNameByPlatformTypeById($organizationId);
//            $storage = Storage::disk('s3')->put($filePath, mb_convert_encoding(file_get_contents($photo), 'UTF-8', 'UTF-8'),'public' ,'application/'.strtolower($photo->getClientOriginalExtension()));
            $storage = Storage::disk($diskName)->put($filePath, file_get_contents($photo) ,'public' ,'application/'.strtolower($photo->getClientOriginalExtension()));
            if($storage){
                return $filePath;
            }
            return null;
        }
        return null;
    }

    /**
     * handle contact photo
     *
     * @param $photo
     * @return string
     */
    private function handleContactClonePhoto($photo,$contactName)
    {
        if ($photo != null) {
            $organizationId = request()->_current_user->current_organization_id;
            $diskName = GetDiskNameByPlatformTypeById($organizationId);
            if($diskName == 's3_books'){
                $bucketUrl = env('AWS_S3_BUCKET_URL', 'https://s3.us-west-2.amazonaws.com/bms.development/');
            }else{
                $bucketUrl = env('AWS_S3_URL_IMS', 'http://s3-us-west-2.amazonaws.com/ims-development/');
            }
            $contents = file_get_contents($bucketUrl.$photo);
//            dd($contents);
            $imageInfo = getimagesize($bucketUrl.$photo);
            if (isset($imageInfo['mime'])) {
                $ext = explode("/", $imageInfo['mime']);
                $rand = str_random(3);
                $fileName = strtolower(preg_replace("/[^a-zA-Z]/", "", $contactName) . '-' . $rand . '-' . request()->get('_current_user')->id);
                $filePath = 'contact-image/' . request()->get('_current_user')->id . '/' . $fileName . '.' . $ext[0];
                $storage = Storage::disk($diskName)->put($filePath, $contents, 'public', 'application/' . $ext[0]);
                if($storage){
                    return $filePath;
                }
            }
            return null;
        }
        return null;
    }
    /**
     * Create a contact
     *
     * @param array $data
     * @return mixed
     */
    public function store($data)
    {
        DB::beginTransaction();
        $contactPhoto = null;
        if(isset($data['photo'])){
            $contactPhoto = $this->handleContactPhoto(isset($data['photo']) ? $data['photo'] : null, request()->_current_user->id ,$data['display_name']);
        }else{
            $contactPhoto = isset($data['cloneUrl']) ? $this->handleContactClonePhoto($data['cloneUrl'], $data['display_name']) : null;
        }
//        for books only
/*        $isContactImageDeleted = json_decode($data['isContactImageDeleted']);
        if ($isContactImageDeleted){
            $contactPhoto = null;
        }*/
        $sameAsBilling = $data['same_as_billing'] ;
        $data['same_as_billing']  = filter_var($sameAsBilling, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

        if($data['same_as_billing']  == false) {
            $data['same_as_billing'] = 0;
        }else{
            $data['same_as_billing'] = 1;
        }
        $taxExempt = $data['tax_exempt'];
        $data['tax_exempt']  = filter_var($taxExempt, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        $contact = Contact::create([
            "photo" => $contactPhoto,
            'salutation' => isset($data['salutation']) ? $data['salutation'] : '',
            'first_name' => $data['first_name'],
            'last_name' => isset($data['last_name']) ? $data['last_name'] : '',
            'display_name' => $data['display_name'],
            'company_name' => (isset($data['company_name'])) ? $data['company_name'] : '',
            'email' => isset($data['email']) ? $data['email'] : null,
            'work_phone' => isset($data['work_phone']) ? $data['work_phone'] : null,
            'mobile' => isset($data['mobile']) ? $data['mobile'] : null,
            'work_phone_secondary' => isset($data['work_phone_secondary']) ? $data['work_phone_secondary'] : null,
            'mobile_secondary' => isset($data['mobile_secondary']) ? $data['mobile_secondary'] : null,
            'skype' => isset($data['skype']) ? $data['skype'] : null,
            'instagram' => isset($data['instagram']) ? $data['instagram'] : null,
            'facebook' => isset($data['facebook']) ? $data['facebook'] : null,
            'twitter' => isset($data['twitter']) ? $data['twitter'] : null,
            'note' => isset($data['note']) ? (is_array($data['note']) ? implode(', ', $data['note']) : ( (is_array(json_decode($data['note'], true))) ? implode(', ', json_decode($data['note'], true)) : str_replace("'", '', trim($data['note'], "[]")))) : null,
            'designation' => isset($data['designation']) ? $data['designation'] : null,
            'department' => isset($data['department']) ? $data['department'] : null,
            'website' => isset($data['website']) ? $data['website'] : null,
            'tax_payable' => isset($data['tax_payable']) ? $data['tax_payable'] : null,
            'payment_terms' => (isset($data['payment_terms']) && $data['payment_terms'] != 0) ? $data['payment_terms']  : null,
            'license_no' => isset($data['license_no']) ? $data['license_no'] : null,
            'permit_no' => isset($data['permit_no']) ? $data['permit_no'] : null,
            'currency_id' => $data['currency_id'],
            'invoice_term_id' => (isset($data['invoice_term_id']) && $data['invoice_term_id'] != 0) ? $data['invoice_term_id'] : null,
            'is_active' => isset($data['is_active'])?$data['is_active'] : 1,
            'contact_type_id' => $data['contact_type_id'],
            'social_security_no' => isset($data['social_security_no']) ? $data['social_security_no'] : null,
            'language' => isset($data['language']) ? $data['language'] : null,
            'fax' => isset($data['fax']) ? $data['fax'] : null,
            'other_contacts' => isset($data['other_contacts']) ? $data['other_contacts'] : null,
            'payment_mode_id' => isset($data['payment_mode_id']) ? $data['payment_mode_id'] : null,
            'account_no' => isset($data['account_no']) ? $data['account_no'] : null,
            'billing_per_hour' => isset($data['billing_per_hour']) ? $data['billing_per_hour'] : null,
            'track_payment' => isset($data['track_payment']) ? $data['track_payment'] : 0,
            'opening_balance' => isset($data['opening_balance']) ? $data['opening_balance'] : 0,
            'as_of_date' => isset($data['as_of_date']) ?  dateFormatReactToPhp($data['as_of_date']) : null,
            'tax_exempt' => isset($data['tax_exempt']) ? $data['tax_exempt'] : 0,
            'reason_exemption' => isset($data['reason_exemption']) ? $data['reason_exemption'] : null,
            'exemption_details' => isset($data['exemption_details']) ? $data['exemption_details'] : null,
            'tax_rate' => isset($data['tax_rate']) ? $data['tax_rate'] : null,
            'same_as_billing' => isset($data['same_as_billing']) ? $data['same_as_billing'] : 0,
            'platform_type' => config('app.platform_type'),
            'sales_person_id' => isset($data['sales_person_id']) ? $data['sales_person_id'] : null,
            'referred_by' => isset($data['referred_by']) ? $data['referred_by'] : null,
            'created_by' => request()->_current_user->id,
            'organization_id' => request()->_current_user->current_organization_id
        ]);

/*        $total_contact = Contact::getTotalContactInOrganization(request()->_current_user->current_organization_id);
        $total_customers = Contact::getTotalCustomersInOrganization(request()->_current_user->current_organization_id);
        $total_vendors = Contact::getTotalVendorsInOrganization(request()->_current_user->current_organization_id);
        $active_contacts = Contact::getActiveContactsInOrganization(request()->_current_user->current_organization_id);
        $inactive_contacts = Contact::getInactiveContactsInOrganization(request()->_current_user->current_organization_id);
        SummaryFields::updateContact(request()->_current_user->current_organization_id,
            $total_contact, $total_customers, $total_vendors, $active_contacts, $inactive_contacts);*/
        $contactType =  ($data['contact_type_id'] == 1)? 'supplier' : 'customer';
        $this->handleJournalEntry($contact->id, request()->_current_user->current_organization_id,
            formatNumber($contact['opening_balance'], 'price'),null,$contactType,'store');

        if (!empty($data['clone_attachments'])){
            $this->cloneAttachments($data['clone_attachments'], $contact->id, 'contact', request()->get('_current_user')->id, request()->get('_current_user')->current_organization_id);
        }

        if (!empty($data['attachments'])) {
            $this->uploadAttachments($data['attachments'], $contact->id, 'contact',null);
        }
        DB::commit();

        return [
            'contact' => $contact,
            'type' => $contactType
            ];
    }

    /**
     * Create a contact from import file
     *
     * @param array $data
     * @return mixed
     */
    public function storeImport($data)
    {
        DB::beginTransaction();
        $contactPhoto = null;
        if(isset($data['photo'])){
            $contactPhoto = $this->handleContactPhoto(isset($data['photo']) ? $data['photo'] : null, request()->_current_user->id ,$data['display_name']);
        }else{
            $contactPhoto = isset($data['cloneUrl']) ? $this->handleContactClonePhoto($data['cloneUrl'], $data['display_name']) : null;
        }
        //Contact::unsetEventDispatcher();
        $contact = Contact::create([
            "photo" => $contactPhoto,
            'salutation' => ($data['salutation']) ? $data['salutation'] :'',
            'first_name' => ($data['first_name']) ? $data['first_name'] :'',
            'last_name' => isset($data['last_name']) ? $data['last_name'] : null,
            'display_name' => ($data['display_name']) ? $data['display_name'] :'',
            'company_name' => (isset($data['company_name'])) ? $data['company_name'] : '',
            'email' => isset($data['email']) ? $data['email'] : null,
            'work_phone' => isset($data['work_phone']) ? $data['work_phone'] : null,
            'mobile' => isset($data['mobile']) ? $data['mobile'] : null,
            'work_phone_secondary' => isset($data['work_phone_secondary']) ? $data['work_phone_secondary'] : null,
            'mobile_secondary' => isset($data['mobile_secondary']) ? $data['mobile_secondary'] : null,
            'skype' => isset($data['skype']) ? $data['skype'] : null,
            'instagram' => isset($data['instagram']) ? $data['instagram'] : null,
            'facebook' => isset($data['facebook']) ? $data['facebook'] : null,
            'twitter' => isset($data['twitter']) ? $data['twitter'] : null,
            'note' => isset($data['note']) ? $data['note'] : null,
            'designation' => isset($data['designation']) ? $data['designation'] : null,
            'department' => isset($data['department']) ? $data['department'] : null,
            'website' => isset($data['website']) ? $data['website'] : null,
            'tax_payable' => isset($data['tax_payable']) ? $data['tax_payable'] : null,
            'payment_terms' => (isset($data['payment_terms']) && $data['payment_terms'] != 0) ? $data['payment_terms']  : null,
            'license_no' => isset($data['license_no']) ? $data['license_no'] : null,
            'permit_no' => isset($data['permit_no']) ? $data['permit_no'] : null,
            'currency_id' => $data['currency_id'],
            'invoice_term_id' => (isset($data['invoice_term_id']) && $data['invoice_term_id'] != 0) ? $data['invoice_term_id'] : null,
            'is_active' => isset($data['is_active'])?$data['is_active'] : 1,
            'contact_type_id' => $data['contact_type_id'],
            'created_by' => request()->_current_user->id,
            'organization_id' => request()->_current_user->current_organization_id
        ]);
        //Contact::unsetEventDispatcher();

        $title = "Contact imported";
        $subject_id = $contact->id;
        $subject = 'contact';
        $model_name = "Contact";
        $description = "Contact '$contact->display_name' imported";
        $this->activityLogService->store($title,'created',$subject_id,$subject,$description,$model_name);

/*        $total_contact = Contact::getTotalContactInOrganization(request()->_current_user->current_organization_id);
        $total_customers = Contact::getTotalCustomersInOrganization(request()->_current_user->current_organization_id);
        $total_vendors = Contact::getTotalVendorsInOrganization(request()->_current_user->current_organization_id);
        $active_contacts = Contact::getActiveContactsInOrganization(request()->_current_user->current_organization_id);
        $inactive_contacts = Contact::getInactiveContactsInOrganization(request()->_current_user->current_organization_id);
        SummaryFields::updateContact(request()->_current_user->current_organization_id,
            $total_contact, $total_customers, $total_vendors, $active_contacts, $inactive_contacts);*/

        DB::commit();

        return $contact;
    }

    /**
     * Get a contact
     *
     * @param integer $contactId
     * @return mixed
     */
    public function show($contactId)
    {
        $organizationId = request()->_current_user->current_organization_id;

        if (!Contact::exists($contactId, $organizationId)) {
            abort(404, 'Contact not found.');
        }
        $contact = Contact::where('id', $contactId)->where('organization_id', $organizationId)
//            ->with(['contactAddresses', 'contactPersons', 'currency', 'customFields', 'invoiceTerms'])
            ->with(['contactAddresses', 'currency', 'invoiceTerms', 'contactPersons'])
            ->first();

        $today = convertTimeToUserZone(date('Y-m-d H:i:s'), request()->get('_current_organization')->time_zone);
        if($contact->contact_type == 'customer'){
            $invoice = Invoice::where('customer_id',$contactId )->where('due_date','<=',$today)
                ->where('organization_id', request()->_current_user->current_organization_id)->pluck('payment_due')->toArray();
            $contact->over_due = array_sum($invoice);
        }else{
            $bill = Bill::where('vendor_id',$contactId )->where('due_date','<=',$today)
                ->where('organization_id', request()->_current_user->current_organization_id)->pluck('balance_due')->toArray();
            $contact->over_due = array_sum($bill);
        }
        $contact->salutation = ($contact->salutation != "") ? $contact->salutation : null;
        $contact->attachments = Attachment::getAttachments($organizationId,$contactId,'contact');
        return $contact;
    }

    /**
     * Get a contact for edit
     *
     * @param integer $contactId
     * @param string $type
     * @return mixed
     */
    public function getEditData($contactId,$type = null)
    {
        $organizationId = request()->_current_user->current_organization_id;
        $paymentModes = with(new PaymentModeService())->list();
        if (!Contact::exists($contactId, $organizationId)) {
            abort(404, 'Contact not found.');
        }

        $result = Contact::where('id', $contactId)->where('organization_id', $organizationId)
            ->with(
                [
                    'contactAddresses' => function ($query) {
                        $query->whereIn('address_type', ['billing', 'shipping']);
                    },
                    'customFields',
                ]
            )
            ->first();

        if($result->same_as_billing == 0) {
            $result->same_as_billing = false;
        }else{
            $result->same_as_billing = true;
        }

        if($result->tax_exempt == 0){
            $result->tax_exempt = false;
        }else{
            $result->tax_exempt = true;
        }
        //this check is applied to prevent getting attachments while cloning an item after instruction by PM
        if($type == 'clone'){
            $result->attachments =[];
        }else{
            $result->attachments = Attachment::getAttachments($organizationId,$contactId,'contact');
        }
        $organization = Organization::where('id', $organizationId)->first();
        $currency= Currency::where('id',$organization->base_currency_id)->where('organization_id',$organizationId)->first();
        $currencyCode = GlobalCurrency::where('currency_code',$currency->currency_code)->first();
        $result->global_currency_id = $currencyCode->id;
        $result->salutation = ($result->salutation != "") ? $result->salutation : null;
        $hasTransaction = Contact::hasTransaction($contactId,$organizationId);
        if($hasTransaction == true){
            $result->has_transaction = true;
        }else{
            $result->has_transaction = false;
        }
        $salesPersons = with(new SalesOrderService())->salesPerson('invoice');
        $showSalePersonField = true;
        $server = env('APP_SERVER');
        if($server && $server === 'live_server'){
            $envOrgIDs = explode(',',config('constants.EDIT_ITEM_UNIT_TAX_USER_ORG_ID'));
            $showSalePersonField = (in_array(request()->_current_user->current_organization_id,$envOrgIDs)) ? true : false;
        }

        return [
            'contact' => $result,
            'countries' => Country::where('is_active', 1)->get(),
            'invoice_terms' => $this->invoiceTermService->list(),
            'currencies' => $this->currencyService->list(),
            'payment_mode' => $paymentModes,
            //'currency_editable' => Contact::isCurrencyEditable($contactId, $organizationId)
            'currency_editable' => false,
            'sales_persons' => $salesPersons,
            'show_sales_person_field' => $showSalePersonField
        ];
    }

    /**
     * remove contact photo
     *
     * @param integer $contactId
     * @return mixed
     */
    public function removeContactPhoto($contactId)
    {
        $organizationId = request()->_current_user->current_organization_id;
        $contact = Contact::where('organization_id', $organizationId)->find($contactId);
        if (!$contact) {
            abort(404, 'Contact not exist.');
        }
        DB::beginTransaction();
        if ($contact) {
            $diskName = GetDiskNameByPlatformTypeById($organizationId);
            Storage::disk($diskName)->delete($contact->photo);
        }
        $contact->update([
            'photo' => null
        ]);
        DB::commit();
        return 'Contact photo removed successfully';
    }

    /**
     * Update a contact
     *
     * @param array $data
     * @param integer $contactId
     * @return mixed
     */
    public function update($data, $contactId)
    {
        $organizationId = request()->_current_user->current_organization_id;

        if (!Contact::exists($contactId, $organizationId)) {
            abort(404, 'Contact not found.');
        }
        DB::beginTransaction();
        $old_contact = Contact::where(['id'=>$contactId, 'organization_id' => $organizationId])->first();
        if (isset($data['photo']) && $data['photo'] != $old_contact->photo) {
            $this->removeContactPhoto($contactId);
            $data['photo'] = $this->handleContactPhoto(isset($data['photo']) ? $data['photo'] : null, Auth::user()->id,$data['display_name']);
        } else {
            $data['photo'] = $old_contact->photo;
        }
        if(isset($data['isContactImageDeleted'])){
            $isContactImageDeleted = json_decode($data['isContactImageDeleted']);
            if ($isContactImageDeleted){
                $this->removeContactPhoto($contactId);
                $data['photo'] = null;
            }
        }
        if(isset($data['same_as_billing'])){
            $sameAsBilling = $data['same_as_billing'] ;
            $data['same_as_billing']  = filter_var($sameAsBilling, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);;

            if($data['same_as_billing']  == false) {
                $data['same_as_billing'] = 0;
            }else{
                $data['same_as_billing'] = 1;
            }
        }
        if(isset($data['tax_exempt'])){
            $taxExempt = $data['tax_exempt'];
            $data['tax_exempt']  = filter_var($taxExempt, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        }

        $contact = Contact::where('organization_id', $organizationId)
            ->find($contactId)
            ->update([
                'photo' => $data['photo'],
                'salutation' => $data['salutation'],
                'first_name' => $data['first_name'],
                'last_name' => isset($data['last_name']) ? $data['last_name'] : ' ',
                'display_name' => $data['display_name'],
                'company_name' => (isset($data['company_name'])) ? $data['company_name'] : '',
                'email' => isset($data['email']) ? $data['email'] : null,
                'work_phone' => isset($data['work_phone']) ? $data['work_phone'] : null,
                'mobile' => isset($data['mobile']) ? $data['mobile'] : null,
                'skype' => isset($data['skype']) ? $data['skype'] : null,
                'instagram' => isset($data['instagram']) ? $data['instagram'] : null,
                'facebook' => isset($data['facebook']) ? $data['facebook'] : null,
                'twitter' => isset($data['twitter']) ? $data['twitter'] : null,
                'note' => isset($data['note']) ? (is_array($data['note']) ? implode(', ', $data['note']) : ( (is_array(json_decode($data['note'], true))) ? implode(', ', json_decode($data['note'], true)) : str_replace("'", '', trim($data['note'], "[]")))) : null,
                'designation' => isset($data['designation']) ? $data['designation'] : null,
                'department' => isset($data['department']) ? $data['department'] : null,
                'website' => isset($data['website']) ? $data['website'] : null,
                'tax_payable' => isset($data['tax_payable']) ? $data['tax_payable'] : null,
                'payment_terms' => (isset($data['payment_terms']) && $data['payment_terms'] != 0) ? $data['payment_terms']  : null,
                'license_no' => isset($data['license_no']) ? $data['license_no'] : null,
                'permit_no' => isset($data['permit_no']) ? $data['permit_no'] : null,
                'work_phone_secondary' => isset($data['work_phone_secondary']) ? $data['work_phone_secondary'] : null,
                'mobile_secondary' => isset($data['mobile_secondary']) ? $data['mobile_secondary'] : null,
                'invoice_term_id' => (isset($data['invoice_term_id']) && $data['invoice_term_id'] != 0) ? $data['invoice_term_id'] : null,
                'currency_id' => $data['currency_id'],
                'contact_type_id' => $data['contact_type_id'],
                'social_security_no' => isset($data['social_security_no']) ? $data['social_security_no'] : null,
                'language' => isset($data['language']) ? $data['language'] : null,
                'fax' => isset($data['fax']) ? $data['fax'] : null,
                'other_contacts' => isset($data['other_contacts']) ? $data['other_contacts'] : null,
                'payment_mode_id' => isset($data['payment_mode_id']) ? $data['payment_mode_id'] : null,
                'account_no' => isset($data['account_no']) ? $data['account_no'] : null,
                'billing_per_hour' => isset($data['billing_per_hour']) ? $data['billing_per_hour'] : null,
                'track_payment' => isset($data['track_payment']) ? $data['track_payment'] : 0,
                'opening_balance' => isset($data['opening_balance']) ? $data['opening_balance'] : null,
                'as_of_date' => isset($data['as_of_date']) ? dateFormatReactToPhp($data['as_of_date']) : null,
                'tax_exempt' => isset($data['tax_exempt']) ? $data['tax_exempt'] : 0,
                'reason_exemption' => isset($data['reason_exemption']) ? $data['reason_exemption'] : null,
                'exemption_details' => isset($data['exemption_details']) ? $data['exemption_details'] : null,
                'tax_rate' => isset($data['tax_rate']) ? $data['tax_rate'] : null,
                'same_as_billing' => isset($data['same_as_billing']) ? $data['same_as_billing'] : 0,
                'sales_person_id' => isset($data['sales_person_id']) ? $data['sales_person_id'] : $old_contact->sales_person_id,
                'referred_by' => isset($data['referred_by']) ? $data['referred_by'] : $old_contact->referred_by,
                'created_by' => request()->_current_user->id,
                'organization_id' => request()->_current_user->current_organization_id,
            ]);
        if(isset($data['updateOverAll']) && $data['updateOverAll'] == 'true'){
            $Invoice = Invoice::where(['customer_id' => $contactId,
                'organization_id' => request()->_current_user->current_organization_id,
                'status' => 'draft'])
                ->update([
                    'display_name' => $data['display_name'],
                ]);
            $estimate = Estimates::where(['customer_id' => $contactId,
                'organization_id' => request()->_current_user->current_organization_id,
                'status' => 'draft'])
                ->update([
                    'display_name' => $data['display_name'],
                ]);
        }
/*        $total_contact = Contact::getTotalContactInOrganization(request()->_current_user->current_organization_id);
        $total_customers = Contact::getTotalCustomersInOrganization(request()->_current_user->current_organization_id);
        $total_vendors = Contact::getTotalVendorsInOrganization(request()->_current_user->current_organization_id);
        $active_contacts = Contact::getActiveContactsInOrganization(request()->_current_user->current_organization_id);
        $inactive_contacts = Contact::getInactiveContactsInOrganization(request()->_current_user->current_organization_id);
        SummaryFields::updateContact(request()->_current_user->current_organization_id,
        $total_contact, $total_customers, $total_vendors, $active_contacts, $inactive_contacts);*/
        $contactTypeUpdate =  ($data['contact_type_id'] == 1)? 'supplier' : 'customer';
        if(isset($data['opening_balance'])){
            $this->handleJournalEntry($contactId, request()->_current_user->current_organization_id,
                formatNumber($data['opening_balance'], 'price'),$old_contact->opening_balance,$contactTypeUpdate,'update');
        }

        if(isset($data['is_attachment_deleted']) && $data['is_attachment_deleted'] == true ){
            if(isset($data['deleted_attachments']) && !empty($data['deleted_attachments'])){
                $this->deleteAttachments($data['deleted_attachments']);
            }
        }

        if (!empty($data['attachments'])) {
            $this->uploadAttachments($data['attachments'], $contactId, 'contact',null);
        }
        DB::commit();
        $contactTypeUpdate =  ($data['contact_type_id'] == 1)? 'supplier' : 'customer';
        return [
            'contact' => $contact,
            'typeUpdate' => $contactTypeUpdate
        ];
    }

    /**
     * Delete a contact
     *
     * @param integer $contactId
     * @return mixed
     */
    public function destroy($contactId)
    {
        $organizationId = request()->_current_user->current_organization_id;
        $diskName = GetDiskNameByPlatformTypeById($organizationId);
        $contact_data = Contact::where(['id' => $contactId, 'organization_id' => $organizationId])->first();

        if (!$contact_data) {
            abort(404, 'Contact not found.');
        }

        if(config('constants.IMS_DATA_EDIT') == false) {
            if ($contact_data->platform_type == 'ims') {
                abort(403, "you cannot Delete IMS Contact");
            }
        }

        //$hasTransaction = Contact::hasTransaction($contactId,$organizationId);
        if($contact_data->has_transaction){
            abort(422, "Contact having transactions can not be deleted.");
        }

        if($contact_data->attach_with_item){
            abort(422, "The associated supplier should not be deleted.");
        }

        DB::beginTransaction();
        $attachments = Attachment::where('subject_id', $contactId)->where('model','contact')->get();
        if($attachments != null){
            foreach ($attachments as $attachment){
                Storage::disk($diskName)->delete($attachment->attachment);
                $attachment->forceDelete();
            }
        }
        $contact = Contact::where(['organization_id' => $organizationId,'id' => $contactId])->first();
        $contact->delete();
        $this->handleJournalEntry($contactId,request()->get('_current_user')->current_organization_id,null,null,null,'delete');

/*        $total_contact = Contact::getTotalContactInOrganization(request()->_current_user->current_organization_id);
        $total_customers = Contact::getTotalCustomersInOrganization(request()->_current_user->current_organization_id);
        $total_vendors = Contact::getTotalVendorsInOrganization(request()->_current_user->current_organization_id);
        $active_contacts = Contact::getActiveContactsInOrganization(request()->_current_user->current_organization_id);
        $inactive_contacts = Contact::getInactiveContactsInOrganization(request()->_current_user->current_organization_id);
        SummaryFields::updateContact(request()->_current_user->current_organization_id,
            $total_contact, $total_customers, $total_vendors, $active_contacts, $inactive_contacts);*/

        DB::commit();

        return $contact;
    }

    /**
     * Delete bulk contact
     *
     * @param array $contactIds
     * @return mixed
     */
    public function bulkDestroy($contactIds)
    {
        $organizationId = request()->_current_user->current_organization_id;

        $customerIds = SalesOrder::where('organization_id', $organizationId)
            ->distinct()
            ->pluck('customer_id')
            ->toArray();

        $customerIdsInvoices = Invoice::where('organization_id', $organizationId)
            ->distinct()
            ->pluck('customer_id')
            ->toArray();

        $purchaseOrderIds = PurchaseOrder::where('organization_id', $organizationId)
            ->distinct()
            ->pluck('vendor_id')
            ->toArray();

        $vendorsIdBill = Bill::where('organization_id', $organizationId)
            ->distinct()
            ->pluck('vendor_id')
            ->toArray();

        $contactIdsInUse = array_merge($customerIds, $purchaseOrderIds, $customerIdsInvoices, $vendorsIdBill);
        $idsTobeDeleted = array_values(array_diff($contactIds, $contactIdsInUse));

        DB::beginTransaction();
        $count = 0;
        $contacts = Contact::whereIn('id', $idsTobeDeleted)
            ->where('organization_id', $organizationId)
            ->get();
        foreach ($contacts as $row) {
            $contact = Contact::where('id',$row->id)->first();
            $hasTransaction = Contact::hasTransaction($row->id,$organizationId);
            if($hasTransaction == true){
                continue;
            }
            $row->delete();
            $this->handleJournalEntry($row->id,request()->get('_current_user')->current_organization_id,null,null,null,'delete');
        $count++;
        };
/*        $total_contact = Contact::getTotalContactInOrganization(request()->_current_user->current_organization_id);
        $total_customers = Contact::getTotalCustomersInOrganization(request()->_current_user->current_organization_id);
        $total_vendors = Contact::getTotalVendorsInOrganization(request()->_current_user->current_organization_id);
        $active_contacts = Contact::getActiveContactsInOrganization(request()->_current_user->current_organization_id);
        $inactive_contacts = Contact::getInactiveContactsInOrganization(request()->_current_user->current_organization_id);
        SummaryFields::updateContact(request()->_current_user->current_organization_id,
            $total_contact, $total_customers, $total_vendors, $active_contacts, $inactive_contacts);*/
        DB::commit();
        if($count == 0) {
            abort(422, 'Cannot delete Contacts that have transactions.');
        }
        return $count != count($idsTobeDeleted)
            ? 'Successfully deleted your selected Contacts that have no ongoing transactions. Could not delete the rest.'
            : 'Successfully deleted all of your selected Contacts.';
    }

    /**
     * @param integer $contactType
     * @param integer $contactId
     * @param integer $organizationId
     * @param integer $openingBalance
     * @return array
     */
    public function transactionSummary($contactType, $contactId, $organizationId, $openingBalance = 0)
    {
        if ($contactType == 1) {
            return [
                'total_payable' => formatNumber(Contact::totalPayable($contactId, $organizationId) + $openingBalance, 'price'),
                'total_items_to_be_received' => Contact::totalItemsToBeReceived($contactId, $organizationId),
                'total_items_ordered' => Contact::totalItemsOrdered($contactId, $organizationId),
                'total_outstanding_payable' => Contact::totalOutstandingPayable($contactId, $organizationId),
            ];
        }

        return [
            'total_receivable' => Contact::totalReceivable($contactId, $organizationId) + $openingBalance,
            'total_to_be_invoiced' => Contact::totalToBeInvoiced($contactId, $organizationId),
            'total_to_be_packed' => Contact::totalToBePacked($contactId, $organizationId),
            'total_to_be_shipped' => Contact::totalToBeShipped($contactId, $organizationId),
        ];
    }

    /**
     * @param integer $contactType
     * @param integer $contactId
     * @param integer $organizationId
     * @return double
     */
    public function getCustomerCredits($contactType, $contactId, $organizationId)
    {
        $org = Organization::where('id',(int)$organizationId)->with('baseCurrency')->first();
        $symbol = $org->baseCurrency->symbol;
        $credit = 0;
        if ($contactType == 2) {
            $all_credits = CreditNotes::where(['customer_id' => (int)$contactId, 'organization_id' => (int)$organizationId])->whereNotIn("status", array('draft'))->get();
            //$all_credits = CreditNotes::where(['customer_id' => (int)$contactId, 'organization_id' => (int)$organizationId])->get();
            foreach($all_credits as $cr)  {
                //$data = explode($symbol, $cr->total_credit);
                $credit = $credit + $cr->balance;
            }
            $advancePaymnets = AdvancePayment::where(['customer_id' => (int)$contactId, 'organization_id' => (int)$organizationId, 'type'=>'invoice'])->get();
            foreach ($advancePaymnets as $ap){
                $credit = $credit + $ap->unused_amount;
            }
        }
        return $credit;
    }

    /**
     * Get transaction history
     *
     * @param $contactId
     * @param null|string $status
     * @return array
     */
    public function transaction($contactId, $status = null)
    {
        $organizationId = request()->_current_user->current_organization_id;

        if (!Contact::exists($contactId, $organizationId)) {
            abort(404, 'Contact not found.');
        }

        $contact = Contact::find($contactId);

        if (!$status) {
            return $this->transactionSummary($contact->contact_type_id, $contact->id, $organizationId);
        }

        if ($contact->contact_type_id == 1) {
            if (!in_array($status, ['purchase_orders', 'purchase_receives', 'bills', 'payments_made'])) {
                abort(422, 'Invalid Status for vendor.');
            }
        }

        if ($contact->contact_type_id == 2) {
            if (!in_array($status, ['sales_orders', 'invoices', 'packages', 'payments_received', 'sales_return', 'credit_notes'])) {
                abort(422, 'Invalid Status for customer.');
            }
        }

        $result = 0;
        switch ($status) {
            case 'purchase_orders':
                $result = PurchaseOrder::where('vendor_id', $contact->id)->with('currency')->orderBy('created_at','desc')->get();
                break;

            case 'purchase_receives':
                $result = PurchaseOrder::select('receives.id', 'receive_no', 'receive_date')
                    ->selectRaw('purchase_orders.purchase_order_no as purchase_order_no, sum(quantity) as received_quantity')
                    ->join('receives', 'purchase_orders.id', '=', 'receives.purchase_order_id')
                    ->join('receive_item_details', 'receives.id', '=', 'receive_item_details.receive_id')
                    ->where('vendor_id', $contact->id)
                    ->groupBy('receive_id')
                    ->distinct()
                    ->orderBy('purchase_orders.created_at','desc')
                    ->take(15)
                    ->get();
                break;

            case 'bills':
                //$result = Bill::select('id', 'bill_no', 'bill_date', 'balance_due', 'total', 'status', 'created_at')
                $result = Bill::where('vendor_id', $contact->id)
                    ->with('currency')
                    ->orderBy('created_at','desc')
                    ->take(15)
                    ->get();
                break;

            case 'payments_made':
                $result = Bill::select('bill_payment_records.id', 'payment_mode', 'payment_date', 'bill_payment_records.reference','bill_payment_records.currency_id')
                    ->selectRaw('payment_made as amount')
                    ->join('bill_payment_records', 'bills.id', '=', 'bill_payment_records.bill_id')
                    ->where('vendor_id', $contact->id)
                    ->with('currency')
                    ->orderBy('bills.created_at','desc')
                    ->take(15)
                    ->get();
                break;

            case 'sales_orders':
                $result = SalesOrder::where('sales_orders.customer_id', $contact->id)
                    ->with('currency')
                    ->orderBy('sales_orders.created_at','desc')->take(15)->get();
                //var_dump($result[0]->sales_order_no);
                //var_dump($result[0]->getStatusAttribute($result[0]->status));
                break;

            case 'invoices':
                //$result = Invoice::select('id', 'invoice_no', 'invoice_date', 'payment_due', 'total', 'status', 'created_at')
                $result = Invoice::where('customer_id', $contact->id)
                    ->orderBy('created_at','desc')
                    ->with('currency')
                    ->take(15)
                    ->get();
                break;

            case 'packages':
                $result = SalesOrder::select('packages.id', 'package_date', 'packages.status', 'package_no')
                    ->join('packages', 'sales_orders.id', '=', 'packages.sales_order_id')
                    ->whereNull('packages.deleted_at')
                    ->where('sales_orders.customer_id', $contact->id)
                    ->orderBy('sales_orders.created_at','desc')
                    ->take(15)
                    ->get();
                break;

            case 'payments_received':

                $result = $this->paymentReceiveReportQuery->get(request()->_current_user->current_organization_id,
                    'all', 'created_at', 'desc', 1, 15, null, null,null, $contact->id);

//                $result = Invoice::select('invoice_payment_records.id', 'payment_mode', 'payment_date', 'invoice_payment_records.reference')
//                    ->selectRaw('payment_made as amount')
//                    ->join('invoice_payment_records', 'invoices.id', '=', 'invoice_payment_records.invoice_id')
//                    ->where('invoices.customer_id', $contact->id)
//                    ->orderBy('invoices.created_at','desc')
//                    ->take(15)
//                    ->get();
                $result = $result['data'];
                break;

            case 'sales_return':
                $result = SaleReturn::where('customer_id', $contact->id)->orderBy('created_at','desc')->take(15)->get();
                break;

            case 'credit_notes':
                $result = CreditNotes::where('customer_id', $contact->id)->orderBy('created_at','desc')->take(15)->get();
                break;

        }
        return  [
                    'transactions' => $result,
                    'base_currency' => Currency::getOrganizationBaseCurrency()
                ];
    }

    /**
     * Contact statement
     *
     * @param integer $contactId
     * @param string $startingDate
     * @param string $endingDate
     * @return array
     */
    public function statement($contactId, $startingDate, $endingDate)
    {
        $startingDate = dateFormatReactToPhp($startingDate);
        $endingDate = dateFormatReactToPhp($endingDate);
        $organizationId = request()->_current_user->current_organization_id;

        if (!Contact::exists($contactId, $organizationId)) {
            abort(404, 'Contact not found.');
        }

        if (!$startingDate || !$endingDate) {
            abort(422, 'Starting date and ending date should be provided.');
        }

        $fromTrait = $this->contactTransaction($contactId, $startingDate, $endingDate);

        return [
            'statement' => $fromTrait['statement'],
            'openingBalance' => $fromTrait['openingBalance'],
            'totalAmount' => $fromTrait['totalAmount'],
            'totalPaid' => $fromTrait['totalPaid'],
            'totalDue' => $fromTrait['totalDue'],
            'creditSales' => $fromTrait['totalCreditSales'],
            'creditNotes' => $fromTrait['totalCreditNotes'],
            'creditNetSales' => $fromTrait['totalCreditNetSales'],
            'base_currency' => Currency::getOrganizationBaseCurrency()
        ];
    }

    /**
     * Contact mark as active or inactive
     *
     * @param integer $contactId
     * @param string $status
     * @return mixed
     */
    public function markAsActiveOrInactive($contactId, $status)
    {
        $organizationId = request()->_current_user->current_organization_id;

        if (!Contact::exists($contactId, $organizationId)) {
            abort(404, 'Contact not found.');
        }

        DB::beginTransaction();
        $contact = Contact::where(['organization_id' => $organizationId, 'id' => $contactId])->first();
        $update = [
            'is_active' => $status == 'inactive' ? 0 : 1
        ];
        $contact->update($update);
/*        $total_contact = Contact::getTotalContactInOrganization(request()->_current_user->current_organization_id);
        $total_customers = Contact::getTotalCustomersInOrganization(request()->_current_user->current_organization_id);
        $total_vendors = Contact::getTotalVendorsInOrganization(request()->_current_user->current_organization_id);
        $active_contacts = Contact::getActiveContactsInOrganization(request()->_current_user->current_organization_id);
        $inactive_contacts = Contact::getInactiveContactsInOrganization(request()->_current_user->current_organization_id);
        SummaryFields::updateContact(request()->_current_user->current_organization_id,
            $total_contact, $total_customers, $total_vendors, $active_contacts, $inactive_contacts);*/

        DB::commit();

        return $contact;
    }

    /**
     * Bulk contact mark as active or inactive
     *
     * @param integer $contactIds
     * @param string $status
     * @return mixed
     */
    public function bulkMarkAsActiveOrInactive($contactIds, $status)
    {
        DB::beginTransaction();

        $contacts = Contact::whereIn('id', $contactIds)->where('organization_id', request()->_current_user->current_organization_id)->get();
        $update = ['is_active' => $status == 'inactive' ? 0 : 1];
        foreach ($contacts as $row) {
            $row->update($update);
        };
/*        $total_contact = Contact::getTotalContactInOrganization(request()->_current_user->current_organization_id);
        $total_customers = Contact::getTotalCustomersInOrganization(request()->_current_user->current_organization_id);
        $total_vendors = Contact::getTotalVendorsInOrganization(request()->_current_user->current_organization_id);
        $active_contacts = Contact::getActiveContactsInOrganization(request()->_current_user->current_organization_id);
        $inactive_contacts = Contact::getInactiveContactsInOrganization(request()->_current_user->current_organization_id);
        SummaryFields::updateContact(request()->_current_user->current_organization_id,
            $total_contact, $total_customers, $total_vendors, $active_contacts, $inactive_contacts);*/
        DB::commit();

        return $contacts;
    }

    /**
     * Ready mail
     *
     * @param integer $contactId
     * @return mixed
     */
    public function readyMail($contactId)
    {
        $contact = Contact::where('id', $contactId)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();

        if (!$contact) {
            abort(404, "Contact not found.");
        }
        $contactPersons = ContactPerson::select('id', 'salutation', 'first_name', 'last_name', 'email')->whereNotNull('email')
            ->where('email','!=','')->where('contact_id', $contactId)->get();
        if($contact->email){
            $contactPersons[] = ['id'=>0,'email'=>$contact->email];
        }
        $contactPersons = $contactPersons->toArray();
        $keys = array_column($contactPersons, 'id');
        array_multisort($keys, SORT_ASC, $contactPersons);
        $end_date = Carbon::now();
        $end_date->hour = 23;
        $end_date->minute = 59;
        $end_date->second = 59;
        $fromTrait = $this->contactTransaction($contactId, $contact->created_at, $end_date);
        $org = Organization::where('id', request()->_current_user->current_organization_id)->with(['baseCurrency'])->first();
      $contactTemplate =($contact->contact_type == 'customer') ?  'emails.statementEmailTemplateCustomer': 'emails.statementEmailTemplate';
        return [
            'email' => $contact->email,
            'subject' => $contact->display_name . ' Statement',
            'body' => view($contactTemplate)->with([
                'contact'=>$contact,
                'statement' => $fromTrait,
                'from' => $contact->created_at,
                'to' => $end_date,
                'organization' => $org
            ])->render(),
            'defaultFileName' => $contact->display_name . ' Statement',
            'contact_persons' => $contactPersons
        ];
    }

    /**
     * Send mail
     *
     * @param integer $contactId
     * @param string $emails
     * @param null|string $subject
     * @param null|string $body
     * @param null|array $cc
     * @param null|array $files
     * @param null|string $start_date
     * @param null|string $end_Date
     * @param null|string $end_Date
     * @return string
     */
    public function sendMail($contactId, $emails, $subject = null, $body = null, $cc = null, $files = null, $defaultFileStatus, $start_date = null, $end_Date = null)
    {
        $contact = Contact::where('id', $contactId)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();

        if (!$contact) {
            abort(404, "Contact not found.");
        }

        $contactPdf = null;
        if($defaultFileStatus) {
            if($end_Date){
                $endingDate = $end_Date;
            }else{
                $endingDate = date('Y-m-d'). ' 23:59:59';
            }

            if($start_date == null){
                $start_date = $contact->created_at;
            }
            //dd($contact->created_at,$start_date,$endingDate);
            $fromTrait = $this->contactTransaction($contactId, $start_date, $endingDate);
            $contactPdf = \PDF::loadView('pdf.customerTransactionPdf', [
                'contact' => $contact,
                'date' => ['from' => $start_date, 'to' => $endingDate],
                'myOrganization' => Organization::where('id', $contact->organization_id)->first(),
                'statement' => $fromTrait['statement'],
                'openingBalance' => $fromTrait['openingBalance'],
                'totalAmount' => $fromTrait['totalAmount'],
                'totalPaid' => $fromTrait['totalPaid'],
                'totalDue' => $fromTrait['totalDue']
            ])->stream();
        }
        $organization = Organization::where('id', request()->_current_user->current_organization_id)->first();
        $allEmails = explode(",",$emails);

        $from = $organization->name;
        $replyTo['address'] = ($organization->primary_contact_email) ? $organization->primary_contact_email : request()->_current_user->email;
        $replyTo['name'] = $organization->name;

        foreach ($allEmails as $key => $email){
            $emailStatus = $this->checkEmailService->checkEmail($email);
            if($emailStatus['status']){
                Mail::to($email)->send(new MailWithPdfAndFiles(
                    $subject,
                    $cc ?: [],
                    str_replace(array('\r\n', '\r', '\n', '\t'), '', $body),
                    $contactPdf,
                    $contact->display_name . ' Statement',
                    $files,
                    $organization,
                    false,
                    $replyTo,
                    $from
                ));
            }
        }
        return 'Sent';
    }

    /**
     * Ready mail
     *
     * @param integer $contactId
     * @param string $start_date
     * @param string $end_date
     * @return mixed
     */
    public function readyStatementMail($contactId, $start_date, $end_date)
    {
        $contact = Contact::where('id', $contactId)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();

        if (!$contact) {
            abort(404, "Contact not found.");
        }
        $contactPersons = ContactPerson::select('id', 'salutation', 'first_name', 'last_name', 'email')->whereNotNull('email')
            ->where('email','!=','')->where('contact_id', $contactId)->get();
        if($contact->email){
            $contactPersons[] = ['id'=>0,'email'=>$contact->email];
        }
        $contactPersons = $contactPersons->toArray();
        $keys = array_column($contactPersons, 'id');
        array_multisort($keys, SORT_ASC, $contactPersons);
        $fromTrait = $this->contactTransaction($contactId, $start_date, $end_date);
        $org = Organization::where('id', request()->_current_user->current_organization_id)->with(['baseCurrency'])->first();
        return [
            'email' => $contact->email,
            'subject' => $contact->display_name . ' Statement',
            'body' => view('emails.statementEmailTemplate')->with([
                'contact'=>$contact,
                'statement' => $fromTrait,
                'from' => $start_date,
                'to' => $end_date,
                'organization' => $org
            ])->render(),
            'defaultFileName' => $contact->display_name . ' Statement',
            'contact_persons' => $contactPersons
        ];
    }

    /**
     * PDF
     *
     * @param integer $contactId
     * @param string $startingDate
     * @param string $requestEndingDate
     * @param string $type
     * @return mixed
     */
    public function pdf($contactId, $startingDate, $requestEndingDate,$type)
    {
        $contact = Contact::where('id', $contactId)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();

        if (!$contact) {
            abort(404, "Contact not found.");
        }

        //$startingDate = convertTimeToUtcZone($startingDate, request()->_current_organization->time_zone);
        //$requestEndingDate = convertTimeToUtcZone($requestEndingDate, request()->_current_organization->time_zone);
        //dd($startingDate,$requestEndingDate);
        $endingDate = Carbon::now();
        $endingDate->hour = 23;
        $endingDate->minute = 59;
        $endingDate->second = 59;
        $contactName = $contact->display_name;


        $fromTrait = $this->contactTransaction(
            $contactId,
            $startingDate ? $startingDate : $contact->created_at,
            $requestEndingDate ? $requestEndingDate : $endingDate);

        if($type=='pdf'){
            return \PDF::loadView('pdf.customerTransactionPdf', [
                'contact' => $contact,
                'date' => ['from' => $startingDate ? $startingDate : $contact->created_at,
                    'to' => $requestEndingDate ? $requestEndingDate : $endingDate],
                'myOrganization' => Organization::where('id', $contact->organization_id)->first(),
                'statement' => $fromTrait['statement'],
                'openingBalance' => $fromTrait['openingBalance'],
                'totalAmount' => $fromTrait['totalAmount'],
                'totalPaid' => $fromTrait['totalPaid'],
                'totalDue' => $fromTrait['totalDue']
            ])->download($contactName);
        }else{
            return [
                'body' => view('pdf.customerTransactionPdf')
                    ->with([
                        'contact' => $contact,
                        'date' => ['from' => $startingDate ? $startingDate : $contact->created_at,
                            'to' => $requestEndingDate ? $requestEndingDate : $endingDate],
                        'myOrganization' => Organization::where('id', $contact->organization_id)->first(),
                        'statement' => $fromTrait['statement'],
                        'openingBalance' => $fromTrait['openingBalance'],
                        'totalAmount' => $fromTrait['totalAmount'],
                        'totalPaid' => $fromTrait['totalPaid'],
                        'totalDue' => $fromTrait['totalDue']
                    ])->render()
            ];
        }
    }

    /**
     * Log activity
     *
     * @param Contact $contact
     * @param string $type
     * @param string $description
     */
    public function logActivity(Contact $contact, $type, $description)
    {
        $title = "Contact " . $type;
        $subject_id = $contact->id;
        $subject = 'contact';
        $model_name = "Contact";
        $this->activityLogService->store($title,$type,$subject_id,$subject,$description,$model_name);
    }

    /**
     * Get an unique display name
     *
     * @param string $displayName
     * @return string
     */
    public function checkForUniqueDisplayName($displayName)
    {
        if (!Contact::displayNameExists($displayName, request()->_current_user->current_organization_id)) {
            return $displayName;
        }

        return $displayName . "_" . str_random(5);
    }

    /**
     * @param $file
     * @param $subjectId
     * @param $module
     * @param $name
     * @return mixed
     */
    public function uploadAttachments($file, $subjectId, $module, $name)
    {
        $files = [];
        foreach ($file as $key=>$f){
            $files[$key]['file'] = $f;
            $files[$key]['size'] = filesize($f);
            $files[$key]['name'] = $f->getClientOriginalName();
        }
        return $this->attachmentService->store($files, $subjectId, $module, $name);
    }

    /**
     * @param $attachmentIds
     * @return mixed
     *
     */
    public function deleteAttachments($attachmentIds)
    {
        return $this->attachmentService->bulkDestroy($attachmentIds);
    }

    /**
     * update Contact note
     *
     * @param $data
     * @param $contactId
     */
    public function updateContactNote($data ,$contactId )
    {
        $contact = Contact::where('id', $contactId)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)->first();
        if (!$contact) {
            abort(404, "There are no Contacts registered by this id.");
        }
       $contacts = $contact->update(['note' => isset($data['note']) ? (is_array($data['note']) ? implode(', ', $data['note']) : ( (is_array(json_decode($data['note'], true))) ? implode(', ', json_decode($data['note'], true)) : str_replace("'", '', trim($data['note'], "[]")))) : null ]);
        return $contact;
    }

    /**
     * @param $file
     * @param $subjectId
     * @param $module
     * @param $organizationId
     * @param $userId
     * @return mixed
     */
    public function cloneAttachments($file, $subjectId, $module, $userId, $organizationId)
    {
        return $this->attachmentService->cloneAttachments($file, $subjectId, $module, $userId, $organizationId);
    }


    public function handleJournalEntry($contactId, $organizationId, $openingBalance, $oldBalance, $contactType,$action)
    {
        if(!config('constants.SHOW_OLD_ACCOUNTS')) {
            $accountsModulePermission = CheckChartsOfAccountsmodulePermission($organizationId,'accounts');
            $time_zone = request()->get('_current_organization')->time_zone;
            if($accountsModulePermission == true){
                if($action == 'store'){
                    if($openingBalance !== 0.0 && $openingBalance !== null){
                        $journalTrait = $this->ContactStoreJournal($contactId, $organizationId,$openingBalance,$contactType,$time_zone);
                        if($journalTrait['status'] == false){
                            abort(422,$journalTrait['message']);
                        }
                    }
                 }elseif($action == 'update'){
                     if($openingBalance !== $oldBalance){
                         $journalTrait = $this->ContactUpdateJournal($contactId, $organizationId, $openingBalance,$contactType, $time_zone);
                         if($journalTrait != null){
                             if($journalTrait['status'] == false){
                                 abort(422,$journalTrait['message']);
                             }
                         }
                     }
                 }elseif($action == 'delete'){
                    $this->ContactDeleteJournal($contactId,'contact',$organizationId);
                 }
             }
         }
    }
}
