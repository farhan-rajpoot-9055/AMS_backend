<?php

namespace App\Http\Controllers\Contact;

use App\Http\Controllers\Controller;
use App\Http\Requests;
use App\Http\Requests\Contact\ContactBulkActiveOrInactiveRequest;
use App\Http\Requests\Contact\ContactBulkDeleteRequest;
use App\Http\Requests\Contact\ContactCreateRequest;
use App\Http\Requests\Contact\ContactExportRequest;
use App\Http\Requests\Contact\ContactExportCurrentViewRequest;
use App\Http\Requests\Contact\ContactImportHeaderRequest;
use App\Http\Requests\Contact\ContactImportRequest;
use App\Http\Requests\Contact\ContactUpdateRequest;
use App\Http\Requests\SendMailRequest;
use App\Models\Contact\Contact;
use App\Models\Contact\ContactAddress;
use App\Models\Organization\Organization;
use App\Services\AttachmentService;
use App\Services\CheckLimitService;
use App\Services\ContactAddressService;
use App\Services\ContactImportExportService;
use App\Services\ContactService;
use App\Services\CurrencyService;
use App\Services\FilterPreferences\FilterPreferenceService;
use App\Services\TableSetting\TableSettingService;
use App\Traits\AttachmentLimitTrait;
use App\Traits\CSVTraits;
use App\Traits\TransactionTrait;
use App\Http\Requests\NotesUpdateRequest;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use JmesPath\Env;
use PDOException;
use App\Http\Requests\Attachment\AttachmentCreateRequest;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ContactController extends Controller
{
    use CSVTraits;
//    use TransactionTrait;
    use AttachmentLimitTrait;
    private $contactService;
    private $contactAddressService;
    private $contactImportExportService;
    private $currencyService;
    private $checkLimitService;
    protected $attachmentService;

    public function __construct()
    {
        $this->contactService = new ContactService;
        $this->contactAddressService = new ContactAddressService;
        $this->contactImportExportService = new ContactImportExportService;
        $this->currencyService = new CurrencyService;
        $this->checkLimitService = new CheckLimitService();
        $this->attachmentService = new AttachmentService();
    }

    /**
     * Get all contacts of an organization
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request)
    {
        try {
            $sortBy = $request->input('sort_by') ?: 'created_at';
            $orderBy = $request->input('order_by') ? strtolower($request->input('order_by')) : 'desc';
            $contactType = $request->input('contact_type') ? strtolower($request->input('contact_type')) : 'all';
            $search = $request->input('search') ? $request->input('search') : null;
            $searchByAlphabet = $request->input('searchByAlphabet') ? $request->input('searchByAlphabet') : null;
            $page = $request->input('page') ? (int)$request->input('page') : -1;

            return response()->json([
                'contacts' => $this->contactService->list($contactType, $sortBy, $orderBy, $request->input('view'), $search, $searchByAlphabet, $page),
                'base_currency' => $this->currencyService->getOrganizationBaseCurrency()
            ]);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    /**
     * Get all contacts of an organization
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getCustomers(Request $request)
    {
        try {
            $sortBy = $request->input('sort_by') ?: 'created_at';
            $orderBy = $request->input('order_by') ? strtolower($request->input('order_by')) : 'desc';
            $search = $request->input('search') ? $request->input('search') : null;
            $searchByAlphabet = $request->input('searchByAlphabet') ? $request->input('searchByAlphabet') : null;
            $status = $request->input('status') ? $request->input('status') : 'all';
            $page = $request->input('page') ? (int)$request->input('page') : -1;
            $CurrentBalanceFilter = $request->input('current_balance') ? $request->input('current_balance') : null;
            $CurrentBalanceStartRange = $request->input('start_range') ? $request->input('start_range') : 0;
            $CurrentBalanceEndRange = $request->input('end_range') ? $request->input('end_range') : 0;
            $screenResolution = $request->input('resolution');
            $isApplied = request()->is_applied;
            $organizationId = request()->_current_user->current_organization_id;
            $showOnboardScreen = Organization::getShowOnboardScreen($organizationId, 'customer');
            if($request->input('view')){
                $view = $request->input('view');
            }else{
                $view = (int)env('CONTACT_LISTING') ?: 30;
            }
            $tilesCount = $this->contactService->tilesCount('customer');
            return response()->json([
                'contacts' => $this->contactService->list('customer', $sortBy, $orderBy, $view, $search, $searchByAlphabet, $page, $status, $CurrentBalanceFilter, $CurrentBalanceStartRange, $CurrentBalanceEndRange, $isApplied),
                'in_active_count' => $tilesCount->inactive_count,
                'active_count' => $tilesCount->active_count,
                'base_currency' => $this->currencyService->getOrganizationBaseCurrency(),
                'table_setting' => with(new TableSettingService())->list('customer',$screenResolution),
                'filter_preference' => with(new FilterPreferenceService())->list('customer'),
                'show_onboard_screen' => $showOnboardScreen
            ]);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    /**
     * Get all contacts of an organization
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getSuppliers(Request $request)
    {
        try {
            $sortBy = $request->input('sort_by') ?: 'created_at';
            $orderBy = $request->input('order_by') ? strtolower($request->input('order_by')) : 'desc';
            $search = $request->input('search') ? $request->input('search') : null;
            $searchByAlphabet = $request->input('searchByAlphabet') ? $request->input('searchByAlphabet') : null;
            $page = $request->input('page') ? (int)$request->input('page') : -1;
            $status = $request->input('status') ? $request->input('status') : 'all';
            $CurrentBalanceFilter = $request->input('current_balance') ? $request->input('current_balance') : null;
            $CurrentBalanceStartRange = $request->input('start_range') ? $request->input('start_range') : 0;
            $CurrentBalanceEndRange = $request->input('end_range') ? $request->input('end_range') : 0;
            $screenResolution = $request->input('resolution');
            $isApplied = request()->is_applied;
            $organizationId = request()->_current_user->current_organization_id;
            $showOnboardScreen = Organization::getShowOnboardScreen($organizationId, 'vendor');
            if($request->input('view')){
                $view = $request->input('view');
            }else{
                $view = (int)env('CONTACT_LISTING') ?: 30;
            }
            $tilesCount = $this->contactService->tilesCount('supplier');
            return response()->json([
                'contacts' => $this->contactService->list('vendor', $sortBy, $orderBy, $view, $search, $searchByAlphabet, $page, $status, $CurrentBalanceFilter, $CurrentBalanceStartRange, $CurrentBalanceEndRange, $isApplied),
                'in_active_count' => $tilesCount->inactive_count,
                'active_count' => $tilesCount->active_count,
                'base_currency' => $this->currencyService->getOrganizationBaseCurrency(),
                'table_setting' => with(new TableSettingService())->list('supplier',$screenResolution),
                'filter_preference' => with(new FilterPreferenceService())->list('supplier'),
                'show_onboard_screen' => $showOnboardScreen
            ]);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    /**
     * Get required data to add new contact of an organization
     *
     * @return JsonResponse
     */
    public function create()
    {
        try {
           $status = $this->checkContactsLimits('create');
            if($status['status']) {
                return response()->json($this->contactService->getCreateData());
            } else {
                return response()->json($status, 400);
            }
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => __('response.catch')], 500);
        }
    }

    /**
     * Create a new contact and contact addresses for the contact if necessary
     *
     * @param ContactCreateRequest $request
     * @return JsonResponse
     */
    public function store(ContactCreateRequest $request)
    {
        try {
           $status = $this->checkContactsLimits('store');
            if($status['status']) {
                DB::beginTransaction();
                $contact = $this->contactService->store($request->all());
                if ($request->input('bill_attention')
                    || $request->input('bill_street')
                    || $request->input('bill_street_2')
                    || $request->input('bill_country_id')
                    || $request->input('bill_city')
                    || $request->input('bill_state')
                    || $request->input('bill_zip_code')
                    || $request->input('bill_fax')
                    || $request->input('bill_phone')
                ) {
                    $billAddress = [
                        'address_type' => 'billing',
                        'attention' => $request->input('bill_attention'),
                        'street' => $request->input('bill_street'),
                        'street_2' => $request->input('bill_street_2'),
                        'country_id' => $request->input('bill_country_id'),
                        'city' => $request->input('bill_city'),
                        'state' => $request->input('bill_state'),
                        'zip_code' => $request->input('bill_zip_code'),
                        'fax' => $request->input('bill_fax'),
                        'phone' => $request->input('bill_phone'),
                        'contact_id' => $contact['contact']->id,
                    ];

                    $this->contactAddressService->store($billAddress, $contact['contact']->id);
                }
                if($request->input('same_as_billing') && $request->input('same_as_billing') == "true"){
                    if ($request->input('bill_attention')
                        || $request->input('bill_street')
                        || $request->input('bill_street_2')
                        || $request->input('bill_country_id')
                        || $request->input('bill_city')
                        || $request->input('bill_state')
                        || $request->input('bill_zip_code')
                        || $request->input('bill_fax')
                        || $request->input('bill_phone')
                    ) {
                        $shipAddress = [
                            'address_type' => 'shipping',
                            'attention' => $request->input('bill_attention'),
                            'street' => $request->input('bill_street'),
                            'street_2' => $request->input('bill_street_2'),
                            'country_id' => $request->input('bill_country_id'),
                            'city' => $request->input('bill_city'),
                            'state' => $request->input('bill_state'),
                            'zip_code' => $request->input('bill_zip_code'),
                            'fax' => $request->input('bill_fax'),
                            'phone' => $request->input('bill_phone'),
                            'contact_id' => $contact['contact']->id,
                        ];
                        $this->contactAddressService->store($shipAddress, $contact['contact']->id);
                    }
                }else{
                    if ($request->input('ship_attention')
                        || $request->input('ship_street')
                        || $request->input('ship_street_2')
                        || $request->input('ship_country_id')
                        || $request->input('ship_city')
                        || $request->input('ship_state')
                        || $request->input('ship_zip_code')
                        || $request->input('ship_fax')
                        || $request->input('ship_phone')
                    ) {
                        $shipAddress = [
                            'address_type' => 'shipping',
                            'attention' => $request->input('ship_attention'),
                            'street' => $request->input('ship_street'),
                            'street_2' => $request->input('ship_street_2'),
                            'country_id' => $request->input('ship_country_id'),
                            'city' => $request->input('ship_city'),
                            'state' => $request->input('ship_state'),
                            'zip_code' => $request->input('ship_zip_code'),
                            'fax' => $request->input('ship_fax'),
                            'phone' => $request->input('ship_phone'),
                            'contact_id' => $contact['contact']->id
                        ];
                        $this->contactAddressService->store($shipAddress, $contact['contact']->id);
                    }
                }
                DB::commit();
                if($contact['type'] == "supplier"){
                    if(isset($request->is_cloned) && $request->is_cloned== true){
                        $message = "Supplier Cloned successfully.";
                    }else{
                        $message = "Supplier created successfully.";
                    }
                }else{
                    if(isset($request->is_cloned) && $request->is_cloned== true){
                        $message = "Customer Cloned successfully.";
                    }else{
                        $message = "Customer created successfully.";
                    }
                }
                return response()->json(
                    [
                        'message' => $message,
                        'data' => $contact['contact']
                    ]
                );
            } else {
                return response()->json($status, 400);
            }
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (PDOException $e) {
            DB::rollBack();
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => __('response.catch')], 500);
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => __('response.catch')], 500);
        }
    }

    /**
     * Get a specific contact of an organization
     *
     * @param integer $contactId
     * @return JsonResponse
     */
    public function show($contactId)
    {
        try {
            $organizationId = request()->_current_user->current_organization_id;

            $contact = $this->contactService->show((int)$contactId);
            $openingBalance = isset($contact->opening_balance) ? $contact->opening_balance : 0;
            $contact->transaction_summary = $this->contactService->transactionSummary(
                $contact->contact_type_id,
                $contactId,
                $organizationId,
                $openingBalance
            );
            $contact->unused_credits = $this->contactService->getCustomerCredits( $contact->contact_type_id, $contactId, $organizationId);

            return response()->json($contact);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }


    /**
     * Get a specific contact of an organization for editing
     *
     * @param integer $contactId
     * @return JsonResponse
     */
    public function edit($contactId)
    {
        try {
           $status = $this->checkContactsLimits('edit');
            if($status['status']) {
                return response()->json($this->contactService->getEditData((int)$contactId));
            } else {
                return response()->json($status, 400);
            }
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    /**
     * Get a specific contact of an organization for clone
     *
     * @param integer $contactId
     * @return JsonResponse
     */
    public function getCloneContactData($contactId)
    {
        try {
           $status = $this->checkContactsLimits('create');
            if($status['status']) {
                return response()->json($this->contactService->getEditData((int)$contactId,'clone'));
            } else {
                return response()->json($status, 400);
            }
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    /**
     * Update a specific warehouse of an organization
     *
     * @param ContactUpdateRequest $request
     * @param integer $contactId
     * @return JsonResponse
     */
    public function update(ContactUpdateRequest $request, $contactId)
    {
        try {
           $status = $this->checkContactsLimits('update');
            if($status['status']) {
                DB::beginTransaction();

                $contacts = $this->contactService->update($request->all(), (int)$contactId);
                $contact = Contact::find($contactId);

                if ($request->input('bill_attention')
                    || $request->input('bill_street')
                    || $request->input('bill_country_id') != 0
                    || $request->input('bill_city')
                    || $request->input('bill_state')
                    || $request->input('bill_zip_code')
                    || $request->input('bill_fax')
                    || $request->input('bill_phone')
                ) {
//                    ContactAddress::where('contact_id', $contactId)
//                        ->where('address_type', 'billing')
//                        ->where('organization_id', request()->_current_user->current_organization_id)
//                        ->delete();

                    $billAddress = [
                        'address_type' => 'billing',
                        'attention' => $request->input('bill_attention'),
                        'street' => $request->input('bill_street'),
                        'street_2' => $request->input('bill_street_2'),
                        'country_id' => ($request->input('bill_country_id') == 0) ? null : $request->input('bill_country_id'),
                        'city' => $request->input('bill_city'),
                        'state' => $request->input('bill_state'),
                        'zip_code' => $request->input('bill_zip_code'),
                        'fax' => $request->input('bill_fax'),
                        'phone' => $request->input('bill_phone'),
                        'contact_id' => $contact->id,
                    ];

                    $address = ContactAddress::where('contact_id', $contactId)->where('address_type','billing')->where('organization_id', request()->_current_user->current_organization_id)->first();
                    if($address){
                        $address->update($billAddress);
                    }
                }

                if ($request->input('same_as_billing') && $request->input('same_as_billing') == "true") {
                    if ($request->input('bill_attention')
                        || $request->input('bill_street')
                        || $request->input('bill_street_2')
                        || $request->input('bill_country_id')
                        || $request->input('bill_city')
                        || $request->input('bill_state')
                        || $request->input('bill_zip_code')
                        || $request->input('bill_fax')
                        || $request->input('bill_phone')
                    ) {
//                        ContactAddress::where('contact_id', $contactId)
//                            ->where('address_type', 'shipping')
//                            ->where('organization_id', request()->_current_user->current_organization_id)
//                            ->delete();
                        $shipAddress = [
                            'address_type' => 'shipping',
                            'attention' => $request->input('bill_attention'),
                            'street' => $request->input('bill_street'),
                            'street_2' => $request->input('bill_street_2'),
                            'country_id' => $request->input('bill_country_id'),
                            'city' => $request->input('bill_city'),
                            'state' => $request->input('bill_state'),
                            'zip_code' => $request->input('bill_zip_code'),
                            'fax' => $request->input('bill_fax'),
                            'phone' => $request->input('bill_phone'),
                            'contact_id' => $contact->id,
                        ];
                        $address = ContactAddress::where('contact_id', $contactId)->where('address_type','shipping')->where('organization_id', request()->_current_user->current_organization_id)->first();
                        if($address){
                            $address->update($shipAddress);
                        }
                    }
                } else {
                    if ($request->input('ship_attention')
                        || $request->input('ship_street')
                        || $request->input('ship_street_2')
                        || $request->input('ship_country_id')
                        || $request->input('ship_city')
                        || $request->input('ship_state')
                        || $request->input('ship_zip_code')
                        || $request->input('ship_fax')
                        || $request->input('ship_phone')
                    ) {
//                        ContactAddress::where('contact_id', $contactId)
//                            ->where('address_type', 'shipping')
//                            ->where('organization_id', request()->_current_user->current_organization_id)
//                            ->delete();
                        $shipAddress = [
                            'address_type' => 'shipping',
                            'attention' => $request->input('ship_attention'),
                            'street' => $request->input('ship_street'),
                            'street_2' => $request->input('ship_street_2'),
                            'country_id' => $request->input('ship_country_id'),
                            'city' => $request->input('ship_city'),
                            'state' => $request->input('ship_state'),
                            'zip_code' => $request->input('ship_zip_code'),
                            'fax' => $request->input('ship_fax'),
                            'phone' => $request->input('ship_phone'),
                            'contact_id' => $contact->id
                        ];
                        $address = ContactAddress::where('contact_id', $contactId)->where('address_type','shipping')->where('organization_id', request()->_current_user->current_organization_id)->first();
                        if($address){
                            $address->update($shipAddress);
                        }
                    }
                }

                DB::commit();

                if($contacts['typeUpdate'] == "supplier"){
                    $message = 'Supplier updated successfully.';
                }else{
                    $message = 'Customer updated successfully.';
                }
                return response()->json(
                    [
                        'message' => $message,
                    'contact' => $this->edit($contact->id)->original['contact']
                ]);
            } else {
                return response()->json($status, 400);
            }
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (PDOException $e) {
            DB::rollBack();
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => __('response.catch')], 500);
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    /**
     * Delete a specific contact of an organization
     *
     * @param integer $contactId
     * @return JsonResponse
     */
    public function destroy($contactId)
    {
        try {
//            for books only
           $status = $this->checkContactsLimits('destroy');
            if($status['status']) {
                DB::beginTransaction();

                $this->contactAddressService->destroyByContactId((int)$contactId);
               $contact = $this->contactService->destroy((int)$contactId);

                DB::commit();
                if($contact->contact_type_id == 1){
                    $message = 'Supplier deleted successfully.';
                }else{
                    $message = 'Customer deleted successfully.';
                }
                return response()->json(['message' => $message]);
            } else {
                return response()->json($status, 400);
            }
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (PDOException $e) {
            DB::rollBack();
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => __('response.catch')], 500);
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    /**
     * Delete contacts of an organization
     *
     * @param ContactBulkDeleteRequest $request
     * @return JsonResponse
     */
    public function bulkDestroy(ContactBulkDeleteRequest $request)
    {
        try {
           $status = $this->checkContactsLimits('destroy');
            if($status['status']) {
                return response()->json(['message' => $this->contactService->bulkDestroy($request->input('ids'))]);
            } else {
                return response()->json($status, 400);
            }
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    /**
     * Get transaction history
     *
     * @param integer $contactId
     * @return JsonResponse
     */
    public function transaction($contactId)
    {
        try {
            $status = request()->filter ? strtolower(request()->filter) : null;
            return response()->json($this->contactService->transaction((int)$contactId, $status));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    /**
     * Contact statement
     *
     * @param Request $request
     * @param integer $contactId
     * @return JsonResponse
     */
    public function statement(Request $request, $contactId)
    {
        try {
            $startingDate = $request->input('starting_date') ?
                //convertTimeToUtcZone($request->input('starting_date'), request()->get('_current_organization')->time_zone) : null;
                $request->input('starting_date') : null;
            $endingDate = $request->input('ending_date') ?
                //convertTimeToUtcZone($request->input('ending_date'), request()->get('_current_organization')->time_zone) : null;
                $request->input('ending_date') : null;
            return response()->json($this->contactService->statement((int)$contactId, $startingDate, $endingDate));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    /**
     * Contact mark as active
     *
     * @param integer $contactId
     * @return JsonResponse
     */
    public function markAsActive($contactId)
    {
        try {
            $this->contactService->markAsActiveOrInactive((int)$contactId, 'active');
            return response()->json(["message" => "Marked as active."]);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    /**
     * Contact mark as inactive
     *
     * @param integer $contactId
     * @return JsonResponse
     */
    public function markAsInactive($contactId)
    {
        try {
            $this->contactService->markAsActiveOrInactive((int)$contactId, 'inactive');
            return response()->json(["message" => "Marked as Inactive."]);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    /**
     * Bulk contact mark as active
     *
     * @param ContactBulkActiveOrInactiveRequest $request
     * @return JsonResponse
     */
    public function bulkMarkAsActive(ContactBulkActiveOrInactiveRequest $request)
    {
        try {
            $this->contactService->bulkMarkAsActiveOrInactive($request->input('ids'), 'active');
            return response()->json(["message" => "Marked as active."]);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    /**
     * Bulk contact mark as inactive
     *
     * @param ContactBulkActiveOrInactiveRequest $request
     * @return JsonResponse
     */
    public function bulkMarkAsInactive(ContactBulkActiveOrInactiveRequest $request)
    {
        try {
            $this->contactService->bulkMarkAsActiveOrInactive($request->input('ids'), 'inactive');
            return response()->json(["message" => "Marked as Inactive."]);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    /**
     * Export contacts
     *
     * @param ContactExportRequest $request
     * @return string CSV
     */
    public function export(ContactExportRequest $request)
    {
        try {
            return response()->json(
                $this->contactImportExportService->export(
                    $request->input('contact_type'),
                    $request->input('status'),
                    $request->input('starting_date'),
                    $request->input('ending_date')
                )
            );
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    /**
     * Export Current View contacts
     *
     * @param ContactExportCurrentViewRequest $request
     * @param $contactType
     * @return string CSV
     */
    public function exportCurrentView(ContactExportCurrentViewRequest $request)
    {
        try {
            $contactType =  $request->input('contact_type') ?  $request->input('contact_type') : 'all';
            return response()->json(
                $this->contactImportExportService->exportCurrentView(
                    $request->input('contact_ids'),$contactType
                )
            );
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }


    /**
     * Return CSV file headers and necessary labels
     *
     * @param ContactImportHeaderRequest $request
     * @return string JSON
     */
    public function importHeader(ContactImportHeaderRequest $request)
    {
        try {
            return response()->json($this->contactImportExportService->importHeader($request->file('file'), $request->input('importType')));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    /**
     * Import summary preview
     *
     * @param ContactImportRequest $request
     * @return string JSON
     */
    public function importPreview(ContactImportRequest $request)
    {
        //return $this->csvToArray($request->file('file'));
        try {
            return response()->json(
                $this->contactImportExportService->importPreview(
                    $this->csvToArray($request->file('file'), $request->input('importType')),
                    json_decode($request->input('map'), true),
                    $request->input('duplicate'),
                    $request->input('importType')
                )
            );
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    /**
     * Import CSV and save to database
     *
     * @param ContactImportRequest $request
     * @return string JSON
     */
    public function import(ContactImportRequest $request)
    {
        try {
            $status = $this->checkContactsLimits('import');
            if($status['status']) {
                DB::beginTransaction();

                $data = $this->contactImportExportService->import(
                    $this->csvToArray($request->file('file'), $request->input('importType')),
                    json_decode($request->input('map'), true),
                    $request->input('duplicate'),
                    $request->input('importType')
                );

                DB::commit();

                if ($data['imported'] == 0) {
                    abort(400, 'No contacts were imported.');
                }

                return response()->json([
                    'message' => 'Contacts imported successfully.',
                    'data' => $data
                ]);
            } else {
                return response()->json($status, 400);
            }
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (PDOException $e) {
            DB::rollBack();
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => __('response.catch')], 500);
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    /**
     * PDF generate
     *
     * @param integer $purchaseOrderId
     * @return \Illuminate\Http\JsonResponse
     */
    public function pdf(Request $request,$id)
    {
        try {
            if($request->get('download') == true){
                return response()->json('data:application/pdf;base64,'.base64_encode(
                        $this->contactService->pdf($id,
                            $request->input('starting_date') ? $request->input('starting_date') : null,
                            $request->input('ending_date') ? $request->input('ending_date') : null,
                            'pdf'
                        )));
            }else{
                return response()->json(base64_encode(
                    $this->contactService->pdf($id,
                        $request->input('starting_date') ? $request->input('starting_date') : null,
                        $request->input('ending_date') ? $request->input('ending_date') : null,
                        'pdf'
                    )));
            }
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    /**
     * Print generate
     *
     * @param integer $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function print(Request $request,$id)
    {
        try {
            return response()->json(
                $this->contactService->pdf($id,
                    $request->input('starting_date') ? $request->input('starting_date') : null,
                    $request->input('ending_date') ? $request->input('ending_date') : null,
                    'print'
                ));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    /**
     * Ready mail
     *
     * @param integer $contactId
     * @return JsonResponse
     */
    public function readyMail($contactId)
    {
        try {
            return response()->json($this->contactService->readyMail($contactId));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }
    }

    /**
     * Sent mail
     *
     * @param SendMailRequest $request
     * @param integer $contactId
     * @return JsonResponse
     */
    public function sendMail(SendMailRequest $request, $contactId)
    {
        try {
            $this->contactService->sendMail(
                $contactId,
                $request->input('email'),
                $request->input('subject'),
                $request->input('body'),
                $request->input('cc'),
                $request->input('files'),
                json_decode($request->input('defaultFileStatus'))
            );
            return response()->json('Sent',200);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    /**
     * Ready Statement mail
     *
     * @param integer $contactId
     * @param string $startingDate
     * @param string $endingDate
     * @return JsonResponse
     */
    public function readyStatementMail($contactId,$startingDate,$endingDate)
    {
        try {
            return response()->json($this->contactService->readyStatementMail($contactId,$startingDate,$endingDate));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }
    }

    /**
     * Sent Statement mail
     *
     * @param SendMailRequest $request
     * @param integer $contactId
     * @param string $startingDate
     * @param string $endingDate
     * @return JsonResponse
     */
    public function sendStatementMail(SendMailRequest $request, $contactId, $startingDate, $endingDate)
    {
        try {
            $this->contactService->sendMail(
                $contactId,
                $request->input('email'),
                $request->input('subject'),
                $request->input('body'),
                $request->input('cc'),
                $request->input('files'),
                $startingDate,
                $endingDate
            );
            return response()->json('Sent',200);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    /**
     * Get an unique display name
     *
     * @param string $displayName
     * @return JsonResponse
     */
    public function checkDisplayName($displayName)
    {
        try {
            return response()->json($this->contactService->checkForUniqueDisplayName($displayName));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    public function checkContactsLimits ($type)
    {
        $status = $this->checkLimitService->checkLimit('contact', $type);
        return $status;
    }

    /**
     * Update an item note
     *
     * @param Request $request
     * @param $id
     * @return JsonResponse
     */
    public function updateContactNote(NotesUpdateRequest $request, $id)
    {
        try {
            $contact = $this->contactService->updateContactNote($request->all(), (int)$id);
            if($contact->contact_type_id == 1){
                $message = 'Supplier note updated successfully.';
            }else{
                $message = 'Customer note updated successfully.';
            }
            return response()->json(['message' => $message]);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (PDOException $e) {
            DB::rollBack();
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }
    }

    /**
     * Create new Contact attachments
     *
     * @param AttachmentCreateRequest $request
     * @return JsonResponse
     */
    public function storeAttachments(AttachmentCreateRequest $request)
    {
        try {
            $subjectId = $request->input('subjectId');
            $countAttachments = $this->checkAttachmentLimit($subjectId, 'contact', request()->get('_current_user')->current_organization_id);
            if(!$countAttachments['status']){
                abort(403,$countAttachments['message']);
            }
            $files = $request->input('files');
            $size = filesize($files[0]);
            $file_original_name = $files[0]->getClientOriginalName();
            $name = ($request->input('name'))  ? $request->input('name') : null;
            $contact= Contact::where('id',$subjectId)->first();
            $file = [
                'file' => $files[0],
                'size' => $size,
                'name' => $file_original_name
            ];
            if(config('constants.IMS_DATA_EDIT') == false) {
                if ($contact->platform_type == 'ims') {
                    abort(403, "you cannot upload attachment against IMS Contact");
                }
            }
            return response()->json([
                'message' => 'Attachment uploaded successfully.',
                'data' => $this->attachmentService->store([$file], $subjectId, 'contact', $name)
            ]);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (PDOException $e) {
            DB::rollBack();
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }
    }


    /**
     * delete Contact attachment
     * api: delete/ contacts/attachment/{attachment_id}
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function destroyAttachment($id)
    {
        try {
            $this->attachmentService->destroy((int)$id);
            return response()->json(['message' => 'Contact Attachment deleted successfully.']);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    /**
     * delete Contact all attachment
     * api: delete/ contactss/attachment/delete_all/{contact_id}
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function destroyAllAttachments($id)
    {
        try {
            $this->attachmentService->destroyAll((int)$id, 'contact');
            return response()->json(['message' => 'Contact all attachments deleted successfully.']);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    /**
     * download contacts attachment
     * api: get/ contactss/{attachment_id}/download-attachment
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function downloadAttachment($id)
    {
        try {
            return response()->json($this->attachmentService->downloadFile((int)$id));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    /**
     * download contacts attachment
     * api: get/ contactss/{contacts_id}/download-all
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function downloadAllAttachments($id)
    {
        try {
            return response()->json($this->attachmentService->downloadAllFiles((int)$id, 'contact'));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }
}
