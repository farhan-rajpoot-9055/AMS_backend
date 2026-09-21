<?php

namespace App\Services;

use App\Models\Contact\Contact;
use App\Models\Contact\ContactType;
use App\Models\Country;
use App\Models\Currency\Currency;
use App\Models\ImportExportLog;
use App\Models\Organization\Organization;
use App\Rules\Contact\PhoneNumberValidation;
use App\Rules\Contact\CountryValidation;
use App\Rules\Contact\StateValidation;
use App\Traits\CSVTraits;
use Illuminate\Support\Facades\Validator;

class ContactImportExportService
{
    use CSVTraits;

    private $importHelper;
    private $contactService;
    private $contactAddressService;
    private $activityLogService;

    public function __construct()
    {
        $this->importHelper = new ImportHelper();
        $this->contactService = new ContactService();
        $this->contactAddressService = new ContactAddressService();
        //$this->contactAddressService = new ContactAddressService();
        $this->activityLogService = new ActivityLogService();
    }

    /**
     * Contact export
     *
     * @param string $contactType
     * @param string $filter
     * @param null|string $startingDate
     * @param null|string $endingDate
     * @return string
     */
    public function export($contactType, $filter, $startingDate = null, $endingDate = null)
    {
        //dd($startingDate,$endingDate);
        $organizationId = request()->_current_user->current_organization_id;

        if($contactType == 'all'){
            $contacts = Contact::where('organization_id', $organizationId);
        }else{
            $contactTypeId = $contactType == 'supplier' ? 1 : 2;

            $contacts = Contact::where('contact_type_id', $contactTypeId)
                ->where('organization_id', $organizationId);
        }
        $importLog = ImportExportLog::createLog('export', $contactType, date("Y-m-d H:i:s"), null, 0,
            request()->_current_user->id, request()->_current_user->current_organization_id);
        //$startingDate = convertTimeToUtcZone($startingDate, request()->_current_organization->time_zone);
        //$endingDate = convertTimeToUtcZone($endingDate, request()->_current_organization->time_zone);

        if ($filter == 'custom') {
            $contacts = $contacts->whereBetween('created_at', [$startingDate, $endingDate]);
        }
        $countContacts = (clone $contacts)->count();
        if ($countContacts == 0) {
            if($contactType == 'supplier'){
                $message = 'No Supplier found to export.';
            }else{
                $message = 'No Customer found to export.';
            }
            $importLog->update(['end_time' => date("Y-m-d H:i:s"), 'description' => 'No Contact found to export.']);
            abort(422, $message);
        }
        $exportable = [];
        $contacts = $contacts->with([
            'contactAddresses' => function ($query) {
                $query->whereIn('address_type', ['billing', 'shipping'])
                    ->orderBy('address_type');
            },
            'currency' => function ($query) {
                $query->select(['id', 'currency_code']);
            }
        ])->chunkById(config('constants.CSV_CHUNK_RECORDS_LIMIT'), function($contacts) use(&$exportable){
            $exportable = array_merge($exportable,$this->getExportAbleContacts($contacts));
        });

        $this->activityLogService->store('Export Contacts', 'downloaded', request()->_current_user->id,'contact', 'Export Contacts', 'Contact');
        $importLog->update(['end_time' => date("Y-m-d H:i:s"), 'total_records' => count($exportable)]);
        return $this->arrayToCSV($exportable);
    }

    /**
     * Contact export Current View
     *
     * @param string $contactIds
     * @param string $contactType
     * @return string
     */
    public function exportCurrentView($contactIds,$contactType)
    {
        //dd($startingDate,$endingDate);
        $organizationId = request()->_current_user->current_organization_id;
        $importLog = ImportExportLog::createLog('export', $contactType, date("Y-m-d H:i:s"), null, 0,
            request()->_current_user->id, request()->_current_user->current_organization_id);
        if($contactType == 'all'){
            $contacts = Contact::where('organization_id', $organizationId);
        }else{
            $contactTypeId = $contactType == 'supplier' ? 1 : 2;

            $contacts = Contact::where('contact_type_id', $contactTypeId)
                ->where('organization_id', $organizationId);
        }
        $contacts = $contacts->whereIn('id',$contactIds)->get();

        if ($contacts->isEmpty()) {
            $importLog->update(['end_time' => date("Y-m-d H:i:s"), 'description' => 'No Contact found to export.']);
            abort(422, 'No Contact found to export ');
        }

        $contacts = $contacts->toArray();
        $exportable = $this->getExportAbleContacts($contacts);
        $this->activityLogService->store('Export Contacts', 'downloaded', request()->_current_user->id,'contact', 'Export Contacts', 'Contact');
        $importLog->update(['end_time' => date("Y-m-d H:i:s"), 'total_records' => count($exportable)]);
        return $this->arrayToCSV($exportable);
    }

    /**
     * Return CSV file headers and necessary labels
     *
     * @param string $csvFile
     * @param string $importType
     * @return array
     */
    public function importHeader($csvFile, $importType = "seebiz")
    {
        $labelFields = [
            ['label' => 'Salutation', 'required' => false],
            ['label' => 'First Name', 'required' => true],
            ['label' => 'Last Name', 'required' => false],
            ['label' => 'Display Name', 'required' => true],
            ['label' => 'Company Name', 'required' => false],
            ['label' => 'Contact Type', 'required' => true],
            ['label' => 'Department', 'required' => false],
            ['label' => 'Designation', 'required' => false],
            ['label' => 'Website', 'required' => false],
            ['label' => 'Currency Code', 'required' => true],
            ['label' => 'Work Phone', 'required' => false],
            ['label' => 'Mobile', 'required' => false],
            ['label' => 'Email', 'required' => false],
            ['label' => 'License no', 'required' => false],
            ['label' => 'Billing Attention', 'required' => false],
            ['label' => 'Billing Street', 'required' => false],
            ['label' => 'Billing City', 'required' => false],
            ['label' => 'Billing State', 'required' => false],
            ['label' => 'Billing Zip Code', 'required' => false],
            ['label' => 'Billing Country', 'required' => false],
            ['label' => 'Billing Fax', 'required' => false],
            ['label' => 'Billing Phone', 'required' => false],
            ['label' => 'Shipping Attention', 'required' => false],
            ['label' => 'Shipping Street', 'required' => false],
            ['label' => 'Shipping City', 'required' => false],
            ['label' => 'Shipping State', 'required' => false],
            ['label' => 'Shipping Zip Code', 'required' => false],
            ['label' => 'Shipping Country', 'required' => false],
            ['label' => 'Shipping Fax', 'required' => false],
            ['label' => 'Shipping Phone', 'required' => false],
            ['label' => 'Facebook', 'required' => false],
            ['label' => 'Twitter', 'required' => false],
            ['label' => 'Instagram', 'required' => false],
            ['label' => 'Skype', 'required' => false],
            ['label' => 'Note', 'required' => false]/*,
            ['label' => 'Status', 'required' => false]*/
        ];
        $csvHeaders = $this->csvHeaderRow($csvFile);
        $status = $this->checkFileTypeMethod($importType,$csvHeaders);
        if($status){
            return [
                'csvHeaders' => $csvHeaders,
                'labelFields' => $labelFields
            ];
        }else{
            abort(422, 'The uploaded file is not as per standard format. Kindly read the instructions & try again.
             If you still face issues, then contact our support team.');
        }
    }

    public function checkFileTypeMethod($importType,$headers){
        /*
         file type               total_headers
        'quickbookr customer' | 6
        'quickbookr supplier' | 6
        'quickbookc customer' | 11
        'quickbookc supplier' | 12
        'zoho vendor'         | 42
        'zoho customer'       | 45
        'seebiz'              | 34
        */
        $status = true;
        $quickBookExportCSVHeaders = ['Customer', 'Supplier', 'Company', 'Street Address', 'City', 'State', 'Country', 'Postal code', 'Phone', 'Email', 'Attachments', 'Open Balance', 'Notes'];
        $quickBookReportCSVHeaders = ['Customer', 'Supplier', 'Phone Numbers', 'Email', 'Full Name', 'Billing Address', 'Shipping Address', 'Address', 'Account No.'];
        $seebizExportCSVHeaders = ['Salutation', 'First Name', 'Last Name', 'Display Name', 'Company Name', 'Contact Type', 'Department', 'Designation', 'Website', 'Currency Code', 'Work Phone', 'Mobile', 'Email', 'License no',
            'Billing Attention', 'Billing Street', 'Billing City', 'Billing State', 'Billing Zip Code', 'Billing Country', 'Billing Fax', 'Billing Phone', 'Shipping Attention',
            'Shipping Street', 'Shipping City', 'Shipping State', 'Shipping Zip Code', 'Shipping Country', 'Shipping Fax', 'Shipping Phone', 'Facebook', 'Twitter', 'Skype', 'Instagram', 'Note'];
        $zohoExportCSVHeaders = ['Created Time', 'Last Modified Time', 'Contact ID', 'Contact Type', 'Customer Sub Type', 'Contact Name', 'Display Name', 'Company Name', 'Salutation', 'First Name', 'Last Name',
            'EmailID', 'Phone', 'MobilePhone', 'Skype Identity', 'Facebook', 'Twitter', 'Department', 'Designation', 'Price List', 'Payment Terms', 'Currency Code', 'Notes', 'Website', 'Contact Address ID',
            'Billing Attention', 'Billing Address', 'Billing Street2', 'Billing City', 'Billing State', 'Billing Country', 'Billing Code', 'Billing Phone', 'Billing Fax', 'Shipping Attention', 'Shipping Address',
            'Shipping Street2', 'Shipping City', 'Shipping State', 'Shipping Country', 'Shipping Code', 'Shipping Phone', 'Shipping Fax', 'Source', 'Last Sync Time', 'Status'];
        switch($importType){
            case 'zoho':
                $count = 0;
                foreach($headers as $single_header){
                    if(in_array($single_header,$zohoExportCSVHeaders)){
                        $count++;
                    }else{
                        continue;
                    }
                }
                $status = (count($headers) >= 45 ||  count($headers) >= 42) ? true : false;
                break;
            case 'quickbookr':
                $count = 0;
                foreach($headers as $single_header){
                    if(in_array($single_header,$quickBookReportCSVHeaders)){
                        $count++;
                    }else{
                        continue;
                    }
                }
                $status = ($count >= 6) ? true : false;
                break;
            case 'quickbookc':
                $count = 0;
                foreach($headers as $single_header){
                    if(in_array($single_header,$quickBookExportCSVHeaders)){
                        $count++;
                    }else{
                        continue;
                    }
                }
                $status = ($count >= 11 || $count >= 12) ? true : false;
                break;
            case 'seebiz':
                $count = 0;
                foreach($headers as $single_header){
                    if(in_array($single_header,$seebizExportCSVHeaders)){
                        $count++;
                    }else{
                        continue;
                    }
                }
                $status = ($count >= 34) ? true : false;
                break;
            default:
                $status = false;
        }
        return $status;
    }

    /**
     * Required CSV columns
     *
     * @return array
     */
    private function requiredColumns()
    {
        return ['First Name', 'Contact Type', 'Display Name', 'Currency Code'];
    }

    /**
     * Import summary preview
     *
     * @param array $csvData
     * @param array $csvMap
     * @param string $duplicatation
     * @return array
     */
    public function importPreview($csvData, $csvMap, $duplicatation, $importType = "seebiz")
    {
        //return $csvData;
        //$csvMap = iconv('UTF-8', 'UTF-8//IGNORE', $csvMap);
        //$csvData = iconv('UTF-8', 'UTF-8//IGNORE', $csvData);
        $organizationId = request()->_current_user->current_organization_id;
        //request()->_current_user->current_organization_limits->contacts_limit
        $contacts = Contact::where(['organization_id'=>$organizationId])->get()->count();
        if($contacts === null){
            $contacts = 0;
        }

//        $availableLimit = request()->_current_user->current_organization_limits->contacts_limit - $contacts;
        $limit = request()->_current_user->current_organization_limits->contacts_limit;
        $availableLimit = (($limit != null) ? $limit : 0) - $contacts;

        if($limit === null){
            $availableLimit = "unlimited";
        }
        //dd($csvMap);
        $requiredColumns = $this->requiredColumns();
        $mapHelper = $this->importHelper->mapHelper($csvMap);
        //dd($mapHelper);
        $map = $mapHelper['map'];
        $unmappedFields = $mapHelper['unmappedFields'];
        $this->importHelper->requiredColumnsCheckWithDetails($requiredColumns, $unmappedFields);
        //dd($csvData);
        $row = 2;
        $counter = 0;
        $errorContacts = [];
        $displayNames = [];
        $emails = [];
        $wrongContacts = 0;
        $wrongRecords = [];

        foreach ($csvData as $conkey => $contact) {
            if($conkey == "totalWrongs"){
              $wrongContacts = $contact;
              //continue;
            }

            if($conkey == "wrongRecords"){
              $wrongRecords = $contact;
              //continue;
            }
            //$contact = trim($contact);
            //$contact = mb_convert_encoding($contact, "UTF-8", "auto");
            $importable = true;
            //var_dump($map);
            //dd("exit");
            if(!is_array($contact) || empty($contact)){
              continue;
            }
            $contactArray = $this->importHelper->makeDataUsingMap($map, $contact, $importType);
            //dd($contactArray);

          $validation = Validator::make($contactArray, [
            'First Name' => 'required|string|max:100',
            'Display Name' => 'required|string|max:100'
          ]);

          if($importType == 'seebiz'){
              $validation = Validator::make($contactArray, [
                  'Contact Type' => [
                      'required',
                      function ($attribute, $value, $fail) {
                          if (!ContactType::contactTypeExists($value)) {
                              $fail($attribute . ' field is not correct.');
                          }
                      }
                  ],
              ]);
          }

          if ($validation->fails()) {
            collect($validation->errors())->each(function ($item) use (&$errorContacts, &$row) {
              $errorContacts[$row][] = $item[0];
            });

            $importable = false;
          }

            /*$validation = Validator::make($contactArray, [
                'First Name' => 'required|string|max:100',
                'Display Name' => 'required|string|max:100',
                'Company Name' => 'string|max:200',
                'Contact Type' => [
                    'required',
                    function ($attribute, $value, $fail) {
                        if (!ContactType::contactTypeExists($value)) {
                            $fail($attribute . ' field is not correct.');
                        }
                    }
                 ],
                'Department' => 'nullable|string|max:50',
                'Designation' => 'nullable|string|max:50',
                'Website' => [
                    'nullable',
                    'string',
                    'regex:/[-a-zA-Z0-9@:%._+~#=]{2,256}\.[a-z]{2,6}\b([-a-zA-Z0-9@:%_+.~#?&\/=]*)/'
                ],
                'Currency Code' => [
                    'required',
                    function ($attribute, $value, $fail) {
                        if (!Currency::currencyCodeExists($value, request()->_current_user->current_organization_id)) {
                            $fail($attribute . ' field is not correct.');
                        }
                    }
                ],
                'Work Phone' => [
                    'nullable',
                    'string',
                    new PhoneNumberValidation()
                ],
                'Mobile' => [
                    'nullable',
                    'string',
                    new PhoneNumberValidation()
                ],
                'Email' => 'nullable|email',
                'Facebook' => 'nullable|string|max:100',
                'Twitter' => 'nullable|string|max:100',
                'Instagram' => 'nullable|string|max:100',
                'Skype' => 'nullable|string|max:50',
                'Note' => 'nullable|string|max:255',

                'Billing Attention' => 'nullable|string|max:100',
                'Billing Street' => 'nullable|string|max:200',
                'Billing City' => 'nullable|string|max:100',
                'Billing State' => [
                    'nullable',
                    'string',
                    new StateValidation()
                ],
                'Billing Zip Code' => 'nullable|string|max:50',
                'Billing Fax' => 'nullable|string|max:50',
                'Billing Phone' => [
                    'nullable',
                    'string',
                    new PhoneNumberValidation()
                ],
                'Billing Country' => [
                  'nullable',
                  'string',
                  new CountryValidation()
                ],

                'Shipping Attention' => 'nullable|string|max:100',
                'Shipping Street' => 'nullable|string|max:200',
                'Shipping City' => 'nullable|string|max:100',
                'Shipping State' => [
                    'nullable',
                    'string',
                    new StateValidation()
                ],
                'Shipping Zip Code' => 'nullable|string|max:50',
                'Shipping Fax' => 'nullable|string|max:50',
                'Shipping Phone' => [
                    'nullable',
                    'string',
                    new PhoneNumberValidation()
                ],
                'Shipping Country' => [
                    'nullable',
                    'string',
                    new CountryValidation()
                ],
            ]);

            if ($validation->fails()) {
                collect($validation->errors())->each(function ($item) use (&$errorContacts, &$row) {
                    $errorContacts[$row][] = $item[0];
                });

                $importable = false;
            }*/

            //dd($contactArray);
            //exit();
            if(!isset($contactArray['Display Name'])){
              continue;
            }
            switch ($duplicatation) {
                case 'skip':
                    if (Contact::displayNameExists($contactArray['Display Name'], $organizationId)
                        || in_array($contactArray['Display Name'], $displayNames)) {
                        $errorContacts[$row][] = 'Display Name field is not unique';
                        $importable = false;
                    }

                    /*if (
                        (isset($contactArray['Email']) && $contactArray['Email'] != '') &&
                        (Contact::emailExists($contactArray['Email'], $organizationId) || in_array($contactArray['Email'], $emails))
                    ) {
                        $errorContacts[$row][] = 'Email field is not unique';
                        $importable = false;
                    }*/
                    break;

                case 'overwrite':
                    if (in_array($contactArray['Display Name'], $displayNames)) {
                        $errorContacts[$row][] = 'Display Name field is not unique';
                        $importable = false;
                    }

                    /*if (
                        (isset($contactArray['Email']) && $contactArray['Email'] != '') &&
                        in_array($contactArray['Email'], $emails)
                    ) {
                        $errorContacts[$row][] = 'Email field is not unique';
                        $importable = false;
                    }*/
                    break;
            }
            /*if(strlen($contactArray['First Name']) == 0) {
                $importable = false;
            }*/
            if ($importable) {
                $counter++;
                $displayNames[] = $contactArray['Display Name'];
                if(isset($contactArray['Email'])){
                  $emails[] = $contactArray['Email'];
                }else if(isset($contactArray['EmailID'])){
                  $emails[] = $contactArray['EmailID'];
                }
            }

            $row++;
        }

        $limitError = null;
        if($availableLimit !== "unlimited") {
            if ($counter > $availableLimit && $availableLimit != 0) {
                $limitError = 'You are exceeding contact limit of your package, you can add only ' . $availableLimit . ' more contacts using your current package';
            }
        }

        $formattedErrors = [];

        foreach ($errorContacts as $key => $value) {
            $formattedErrors[] = [
                'csvRow' => $key,
                'errors' => $value
            ];
        }
        return [
            'readyToBeImported' => $counter,
            'recordsSkipped' => $formattedErrors,
            'unmappedFields' => $unmappedFields,
            'limitError' => $limitError,
            'wrongContacts' => $wrongContacts,
            'wrongRecords' => $wrongRecords
        ];
    }

    /**
     * Import contact and contact address
     *
     * @param array $csvData
     * @param array $csvMap
     * @param string $duplicatation
     * @return array
     */
    public function import($csvData, $csvMap, $duplicatation, $importType = "seebiz")
    {
        $importLog = ImportExportLog::createLog('import', 'contacts', date("Y-m-d H:i:s"), null, 0,
            request()->_current_user->id, request()->_current_user->current_organization_id);
        $organizationId = request()->_current_user->current_organization_id;
        $organization = Organization::where('id',$organizationId)->first();
        $orgCountry = ($organization->country_id) ? $organization->country_id : null;
        $requiredColumns = $this->requiredColumns();
        $mapHelper = $this->importHelper->mapHelper($csvMap);
        $map = $mapHelper['map'];
        $unmappedFields = $mapHelper['unmappedFields'];
        $this->importHelper->requiredColumnsCheck($requiredColumns, $unmappedFields);
        //var_dump($csvData);
        //var_dump($map);
        //exit();
        $row = 2;
        $counter = 0;
        $errorContacts = [];
        $displayNames = [];
        $emails = [];
        $countries = Country::selectRaw('id, LOWER(country_name) as country_name')->get();
        $wrongContacts = 0;
        $wrongRecords = [];

        foreach ($csvData as $conkey => $contact) {
            if($conkey == "totalWrongs"){
                $wrongContacts = $contact;
                //continue;
            }

            if($conkey == "wrongRecords"){
                $wrongRecords = $contact;
                //continue;
            }
            if(!is_array($contact) || empty($contact)){
              continue;
            }
            $importable = true;
            $contactArray = $this->importHelper->makeDataUsingMap($map, $contact, $importType);

            $validation = Validator::make($contactArray, [
              'First Name' => 'required|string|max:100',
              'Display Name' => 'required|string|max:100'
            ]);

            if ($validation->fails()) {
              $errorContacts[] = $validation->errors() . ' for row ' . $row;
              $importable = false;
            }
            /*$validation = Validator::make($contactArray, [
                'First Name' => 'required|string|max:100',
                'Display Name' => 'required|string|max:100',
                'Company Name' => 'string|max:200',
                'Contact Type' => [
                    'required',
                    function ($attribute, $value, $fail) {
                        if (!ContactType::contactTypeExists($value)) {
                            $fail($attribute . ' field is not correct.');
                        }
                    }
                ],
                'Department' => 'nullable|string|max:50',
                'Designation' => 'nullable|string|max:50',
                'Website' => [
                    'nullable',
                    'string',
                    'regex:/[-a-zA-Z0-9@:%._+~#=]{2,256}\.[a-z]{2,6}\b([-a-zA-Z0-9@:%_+.~#?&\/=]*)/'
                ],
                'Currency Code' => [
                    'required',
                    function ($attribute, $value, $fail) {
                        if (!Currency::currencyCodeExists($value, request()->_current_user->current_organization_id)) {
                            $fail($attribute . ' field is not correct.');
                        }
                    }
                ],
                'Work Phone' => [
                    'nullable',
                    'string',
                    new PhoneNumberValidation()
                ],
                'Mobile' => [
                    'nullable',
                    'string',
                    new PhoneNumberValidation()
                ],
                'Email' => 'nullable|email',
                'Facebook' => 'nullable|string|max:100',
                'Twitter' => 'nullable|string|max:100',
                'Instagram' => 'nullable|string|max:100',
                'Skype' => 'nullable|string|max:50',
                'Note' => 'nullable|string|max:255',

                'Billing Attention' => 'nullable|string|max:100',
                'Billing Street' => 'nullable|string|max:200',
                'Billing City' => 'nullable|string|max:100',
                'Billing State' => [
                    'nullable',
                    'string',
                    new StateValidation()
                ],
                'Billing Zip Code' => 'nullable|string|max:50',
                'Billing Fax' => 'nullable|string|max:50',
                'Billing Phone' => [
                    'nullable',
                    'string',
                    new PhoneNumberValidation()
                ],
                'Billing Country' => [
                    'nullable',
                    'string',
                    new CountryValidation()
                ],

                'Shipping Attention' => 'nullable|string|max:100',
                'Shipping Street' => 'nullable|string|max:200',
                'Shipping City' => 'nullable|string|max:100',
                'Shipping State' => [
                    'nullable',
                    'string',
                    new StateValidation()
                ],
                'Shipping Zip Code' => 'nullable|string|max:50',
                'Shipping Fax' => 'nullable|string|max:50',
                'Shipping Phone' => [
                    'nullable',
                    'string',
                    new PhoneNumberValidation()
                ],
                'Shipping Country' => [
                    'nullable',
                    'string',
                    new CountryValidation()
                ],
            ]);

            if ($validation->fails()) {
                $errorContacts[] = $validation->errors() . ' for row ' . $row;
                $importable = false;
            }*/
            //dd($contactArray);
            //exit();
            if(!isset($contactArray['Display Name'])){
              continue;
            }
            switch ($duplicatation) {
                case 'skip':
                    if (Contact::displayNameExists($contactArray['Display Name'], $organizationId)
                        || in_array($contactArray['Display Name'], $displayNames)) {
                        $errorContacts[] = 'Display Name field is not unique for row ' . $row;
                        $importable = false;
                    }

                    /*if (
                        (isset($contactArray['Email']) && $contactArray['Email'] != '') &&
                        (Contact::emailExists($contactArray['Email'], $organizationId) || in_array($contactArray['Email'], $emails))
                    ) {
                        $errorContacts[] = 'Email field is not unique for row ' . $row;
                        $importable = false;
                    }*/
                    break;

                case 'overwrite':
                    if (in_array($contactArray['Display Name'], $displayNames)) {
                        $errorContacts[] = 'Display Name field is not unique for row ' . $row;
                        $importable = false;
                    }

                    /*if (
                        (isset($contactArray['Email']) && $contactArray['Email'] != '') &&
                        in_array($contactArray['Email'], $emails)
                    ) {
                        $errorContacts[] = 'Email field is not unique for row ' . $row;
                        $importable = false;
                    }*/
                    break;
            }

            if ($importable) {
                //var_dump($contactArray);
                $isActive = !empty($contactArray['Status']) && strtolower($contactArray['Status']) == 'inactive' ? 0 : 1;
                $contactId = null;
                //dd($contactArray['Email']);
                if(!isset($contactArray['Email']) && isset($contactArray['EmailID'])){
                  $contactArray['Email'] = $contactArray['EmailID'];
                }

                $contactImport = [
                    'salutation' => isset($contactArray['Salutation']) ? $contactArray['Salutation'] : '',
                    'first_name' => $contactArray['First Name'],
                    'last_name' => isset($contactArray['Last Name']) ? $contactArray['Last Name'] : '',
                    'display_name' => $contactArray['Display Name'],
                    'company_name' => isset($contactArray['Company Name']) ? $contactArray['Company Name'] : '',
                    'contact_type_id' => (isset($contactArray['Contact Type']) && $contactArray['Contact Type']) ? ContactType::where('contact_type', $contactArray['Contact Type'])->first()->id : ContactType::where('contact_type', 'customer')->first()->id,
                    'department' => isset($contactArray['Department']) ? $contactArray['Department'] : '',
                    'designation' => isset($contactArray['Designation']) ? $contactArray['Designation'] : '',
                    'website' => isset($contactArray['Website']) ? $contactArray['Website'] : '',
                    /*'currency_id' => Currency::where('currency_code', $contactArray['Currency Code'])
                        ->where('organization_id', $organizationId)->first()->id,*/
                    'currency_id' => Currency::where('organization_id', $organizationId)->first()->id,
                    //'work_phone' => isset($contactArray['Work Phone']) ? convertToPhoneNumber($contactArray['Work Phone']) : '',
                    'work_phone' => isset($contactArray['Work Phone']) ? ((is_numeric($contactArray['Work Phone']))?number_format($contactArray['Work Phone'], 0, '', ''): $contactArray['Work Phone']) : '',
                    //'mobile' => isset($contactArray['Mobile']) ? convertToPhoneNumber($contactArray['Mobile']) : '',
                    'mobile' => isset($contactArray['Mobile']) ? ((is_numeric($contactArray['Mobile']))?number_format($contactArray['Mobile'], 0, '', ''): $contactArray['Mobile']) : '',
                    'email' => isset($contactArray['Email']) ? $contactArray['Email'] : '',
                    'license_no' => isset($contactArray['License no']) ? $contactArray['License no'] : '',
                    'skype' => isset($contactArray['Skype']) ? $contactArray['Skype'] : '',
                    'facebook' => isset($contactArray['Facebook']) ? $contactArray['Facebook'] : '',
                    'twitter' => isset($contactArray['Twitter']) ? $contactArray['Twitter'] : '',
                    'instagram' => isset($contactArray['Instagram']) ? $contactArray['Instagram'] : '',
                    'note' => isset($contactArray['Note']) ? $contactArray['Note'] : '',
                    'is_active' => $isActive
                ];

                $displayName = Contact::where('display_name', $contactArray['Display Name'])
                    ->where('organization_id', $organizationId)
                    ->first();

                if ($duplicatation == 'overwrite' && $displayName) {
                    $contactId = $displayName->id;
                    $this->contactService->update($contactImport, $contactId);
                    $this->contactAddressService->forceDeleteBillingAndShippingAddress($contactId);
                } else {
                    //$contactId = ($this->contactService->store($contactImport))->id;
                    $contactId = ($this->contactService->storeImport($contactImport))->id;
                }

                $contactBillingAddressImport = [
                    'attention' => isset($contactArray['Billing Attention']) ? $contactArray['Billing Attention'] : '',
                    'street' => isset($contactArray['Billing Street']) ? $contactArray['Billing Street'] : '',
                    'city' => isset($contactArray['Billing City']) ? $contactArray['Billing City'] : '',
                    'state' => isset($contactArray['Billing State']) ? $contactArray['Billing State'] : '',
                    'zip_code' => isset($contactArray['Billing Zip Code']) ? $contactArray['Billing Zip Code'] : '',
                    'fax' => isset($contactArray['Billing Fax']) ? ((is_numeric($contactArray['Billing Fax']))?number_format($contactArray['Billing Fax'], 0, '', ''): $contactArray['Billing Fax']) : '',
                    //'phone' => isset($contactArray['Billing Phone']) ? convertToPhoneNumber($contactArray['Billing Phone']) : '',
                    'phone' => isset($contactArray['Billing Phone']) ? ((is_numeric($contactArray['Billing Phone']))?number_format($contactArray['Billing Phone'], 0, '', ''): $contactArray['Billing Phone']) : '',
                    'address_type' => 'billing'
                ];

                $billingCountryId = null;
                if (!empty($contactArray['Billing Country'])) {
                    $country = $countries->where('country_name', strtolower($contactArray['Billing Country']))->first();

                    if ($country) {
                        $billingCountryId = $country->id;
                    }
                }
                $contactBillingAddressImport['country_id'] = ($billingCountryId) ? $billingCountryId : $orgCountry;
                $this->contactAddressService->store($contactBillingAddressImport, $contactId);

                $contactShippingAddressImport = [
                    'attention' => isset($contactArray['Shipping Attention']) ? $contactArray['Shipping Attention'] : '',
                    'street' => isset($contactArray['Shipping Street']) ? $contactArray['Shipping Street'] : '',
                    'city' => isset($contactArray['Shipping City']) ? $contactArray['Shipping City'] : '',
                    'state' => isset($contactArray['Shipping State']) ? $contactArray['Shipping State'] : '',
                    'zip_code' => isset($contactArray['Shipping Zip Code']) ? $contactArray['Shipping Zip Code'] : '',
                    'fax' => isset($contactArray['Shipping Fax']) ? ((is_numeric($contactArray['Shipping Fax']))?number_format($contactArray['Shipping Fax'], 0, '', ''): $contactArray['Shipping Fax']) : '',
                    //'phone' => isset($contactArray['Shipping Phone']) ? convertToPhoneNumber($contactArray['Shipping Phone']) : '',
                    'phone' => isset($contactArray['Shipping Phone']) ? ((is_numeric($contactArray['Shipping Phone']))?number_format($contactArray['Shipping Phone'], 0, '', ''): $contactArray['Shipping Phone']) : '',
                    'address_type' => 'shipping'
                ];

                $shippingCountryId = null;
                if (!empty($contactArray['Shipping Country'])) {
                    $country = $countries->where('country_name', strtolower($contactArray['Shipping Country']))->first();

                    if ($country) {
                        $shippingCountryId = $country->id;
                    }
                }

                $contactShippingAddressImport['country_id'] = ($shippingCountryId) ? $shippingCountryId : $orgCountry;
                $this->contactAddressService->store($contactShippingAddressImport, $contactId);

                $counter++;
                $displayNames[] = $contactArray['Display Name'];
                if(isset($contactArray['Email'])){
                  $emails[] = $contactArray['Email'];
                }
            }

            $row++;
        }

        $this->activityLogService->store('Import Contacts', 'uploaded', request()->_current_user->id,'contact', 'Import Contacts', 'Contact');
        $importLog->update(['end_time' => date("Y-m-d H:i:s"), 'total_records' => $counter]);
        return [
            'imported' => $counter,
            'errors' => $errorContacts,
            'unmappedFields' => $unmappedFields
        ];
    }

    public function getExportAbleContacts($contacts){
        $exportable = [];

        foreach ($contacts as $contact) {
            $data['Created Time'] = $contact['created_at'];
            $data['Last Modified Date'] = $contact['updated_at'];
            $data['Salutation'] = $contact['salutation'];
            $data['First Name'] = $contact['first_name'];
            $data['Last Name'] = $contact['last_name'];
            $data['Display Name'] = $contact['display_name'];
            $data['Company Name'] = $contact['company_name'];
            $data['Contact Type'] = ($contact['contact_type'] == 'vendor') ? 'supplier' : $contact['contact_type'];
            $data['Department'] = $contact['department'];
            $data['Designation'] = $contact['designation'];
            $data['Website'] = $contact['website'];
            $data['Currency Code'] = !empty($contact['currency']) ? $contact['currency']['currency_code'] : '';
            $data['Work Phone'] = str_replace(array("+1", '(', ')', '-'), array('', '', '', ' '), $contact['work_phone']);
            $data['Mobile'] = str_replace(array("+1", '(', ')', '-'), array('', '', '', ' '), $contact['mobile']);
            $data['Email'] = $contact['email'];

            if (empty($contact['contact_addresses'][0])) {
                $data['Billing Attention'] = $data['Billing Street'] = $data['Billing City'] =
                $data['Billing State'] = $data['Billing Zip Code'] = $data['Billing Country'] =
                $data['Billing Fax'] = $data['Billing Phone'] = '';
            } else {
                $data['Billing Attention'] = ($contact['contact_addresses'][0]['attention']) ? $contact['contact_addresses'][0]['attention'] : "";
                $data['Billing Street'] = ($contact['contact_addresses'][0]['street']) ? $contact['contact_addresses'][0]['street'] : "";
                $data['Billing City'] = ($contact['contact_addresses'][0]['city']) ? $contact['contact_addresses'][0]['city'] : "";
                $data['Billing State'] = ($contact['contact_addresses'][0]['state']) ? $contact['contact_addresses'][0]['state'] : "";
                $data['Billing Zip Code'] = ($contact['contact_addresses'][0]['zip_code']) ? $contact['contact_addresses'][0]['zip_code'] : "";
                $data['Billing Country'] = ($contact['contact_addresses'][0]['country_name']) ? $contact['contact_addresses'][0]['country_name'] : "";
                $data['Billing Fax'] = str_replace(array("+1", '(', ')', '-'), array('', '', '', ' '), $contact['contact_addresses'][0]['fax']);
                $data['Billing Phone'] = str_replace(array("+1", '(', ')', '-'), array('', '', '', ' '), $contact['contact_addresses'][0]['phone']);
            }

            if (empty($contact['contact_addresses'][1])) {
                $data['Shipping Attention'] = $data['Shipping Street'] = $data['Shipping City'] =
                $data['Shipping State'] = $data['Shipping Zip Code'] = $data['Shipping Country'] =
                $data['Shipping Fax'] = $data['Shipping Phone'] = '';
            } else {
                $data['Shipping Attention'] = ($contact['contact_addresses'][1]['attention']) ? $contact['contact_addresses'][1]['attention'] : "";
                $data['Shipping Street'] = ($contact['contact_addresses'][1]['street']) ? $contact['contact_addresses'][1]['street'] : "";
                $data['Shipping City'] = ($contact['contact_addresses'][1]['city']) ? $contact['contact_addresses'][1]['city'] : "";
                $data['Shipping State'] = ($contact['contact_addresses'][1]['state']) ? $contact['contact_addresses'][1]['state'] : "";
                $data['Shipping Zip Code'] = ($contact['contact_addresses'][1]['zip_code']) ? $contact['contact_addresses'][1]['zip_code'] : "";
                $data['Shipping Country'] = ($contact['contact_addresses'][1]['country_name']) ? $contact['contact_addresses'][1]['country_name'] : "";
                $data['Shipping Fax'] = str_replace(array("+1", '(', ')', '-'), array('', '', '', ' '), $contact['contact_addresses'][1]['fax']);
                $data['Shipping Phone'] = str_replace(array("+1", '(', ')', '-'), array('', '', '', ' '), $contact['contact_addresses'][1]['phone']);
            }

            $data['Facebook'] = $contact['facebook'];
            $data['Twitter'] = $contact['twitter'];
            $data['Instagram'] = $contact['instagram'];
            $data['Skype'] = $contact['skype'];
            $data['Note'] = str_replace(["\r\n","\n"],"<br>",$contact['note']);
            $data['Status'] = $contact['is_active'] == 0 ? 'Inactive' : 'Active';

            $exportable[] = $data;
        }
        return $exportable;
    }
}
