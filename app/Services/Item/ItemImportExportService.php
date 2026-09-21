<?php

namespace App\Services\Item;

use App\Models\Account\Account;
use App\Models\Contact\Contact;
use App\Models\ImportExportLog;
use App\Models\Item\Item;
use App\Models\Organization\Organization;
use App\Models\Tax;
use App\Rules\Item\CheckInventoryAccountTitle;
use App\Rules\Item\CheckPurchaseAccountTitle;
use App\Rules\Item\CheckSalesAccountTitle;
use App\Rules\Item\ChecksForGoodsItemType;
use App\Services\ActivityLogService;
use App\Services\ImportHelper;
use App\Services\Tax\TaxService;
use App\Traits\CSVTraits;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Models\Warehouse;

class ItemImportExportService
{
    use CSVTraits;

    private $importHelper;
    private $taxService;
    private $itemService;
    private $activityLogService;

    public function __construct()
    {
        $this->importHelper = new ImportHelper();
        $this->taxService = new TaxService();
        $this->itemService = new ItemService();
        $this->itemService = new ItemService();
        $this->activityLogService = new ActivityLogService();
    }

    /**
     * Export items
     *
     * @param string $filter
     * @param null|string $startingDate
     * @param null|string $endingDate
     * @return string
     */
    public function export($filter, $startingDate = null, $endingDate = null)
    {
//        dd('here');
        $orgId = request()->_current_user->current_organization_id;
        $importLog = ImportExportLog::createLog('export', 'items', date("Y-m-d H:i:s"), null, 0,
            request()->_current_user->id, request()->_current_user->current_organization_id);
        $items = Item::where('organization_id', $orgId);
        if ($filter == 'custom') {
            $items = $items->whereBetween('created_at', [$startingDate, $endingDate]);
        }
        $countItems = (clone $items)->count();
        if ($countItems == 0) {
            $importLog->update(['end_time' => date("Y-m-d H:i:s"), 'description' => 'No Items found to export.']);
            abort(422, 'There are no items to export.');
        }
        $exportable = [];
        $items->with([
            'vendor' => function ($query) {
                $query->select(['id', 'display_name', 'contact_type_id']);
            },
            'purchaseAccount' => function ($query) {
                $query->select(['id', 'title'])
                    ->setEagerLoads([]);
            },
            'salesAccount' => function ($query) {
                $query->select(['id', 'title'])
                    ->setEagerLoads([]);
            },
            'stocks' => function ($query) {
                $query->select(['id', 'opening_quantity', 'item_id'])
                    ->setEagerLoads([]);
            },
            'tax' => function ($query) {
                $query->select(['id', 'name', 'rate']);
            }
        ])->chunkById(config('constants.CSV_CHUNK_RECORDS_LIMIT'), function($items) use(&$exportable){
            $exportable = array_merge($exportable,$this->getExportAbleItems($items));
        });
        $this->activityLogService->store('Export Items', 'downloaded', $orgId,'item', 'Export Items', 'Item');
        $importLog->update(['end_time' => date("Y-m-d H:i:s"), 'total_records' => count($exportable)]);
        //var_dump($exportable);
        //dd('here');
        return $this->arrayToCSV($exportable);
    }

    /**
     * Export Current View items
     *
     * @param string $item_ids
     * @return string
     */
    public function exportCurrentView($item_ids)
    {
        $importLog = ImportExportLog::createLog('export', 'items', date("Y-m-d H:i:s"), null, 0,
            request()->_current_user->id, request()->_current_user->current_organization_id);
        $items = Item::where('organization_id', request()->_current_user->current_organization_id)->whereIn('id',$item_ids);


        $items = $items->with([
            'vendor' => function ($query) {
                $query->select(['id', 'display_name', 'contact_type_id']);
            },
            'purchaseAccount' => function ($query) {
                $query->select(['id', 'title'])
                    ->setEagerLoads([]);
            },
            'salesAccount' => function ($query) {
                $query->select(['id', 'title'])
                    ->setEagerLoads([]);
            },
            'stocks' => function ($query) {
                $query->select(['id', 'opening_quantity', 'item_id'])
                    ->setEagerLoads([]);
            },
            'tax' => function ($query) {
                $query->select(['id', 'name', 'rate']);
            }
        ])->get();

        if ($items->isEmpty()) {
            $importLog->update(['end_time' => date("Y-m-d H:i:s"), 'description' => 'No Items found to export.']);
            abort(422, 'There are no items to export.');
        }

        $exportable = $this->getExportAbleItems($items);

        $this->activityLogService->store('Export Items', 'downloaded', request()->_current_user->id,'item', 'Export Items', 'Item');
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
            //['label' => 'Item Type', 'required' => true],
            ['label' => 'Item Name', 'required' => true],
            ['label' => 'SKU', 'required' => true],
            ['label' => 'Unit', 'required' => false],
            ['label' => 'UPC', 'required' => false],
            ['label' => 'EAN', 'required' => false],
            ['label' => 'MPN', 'required' => false],
            ['label' => 'ISBN', 'required' => false],
            ['label' => 'Manufacturer', 'required' => false],
            ['label' => 'Package Weight', 'required' => false],
            ['label' => 'Package Length', 'required' => false],
            ['label' => 'Package Width', 'required' => false],
            ['label' => 'Package Height', 'required' => false],
            ['label' => 'Selling Price', 'required' => true],
            ['label' => 'Sales Account', 'required' => true],
            ['label' => 'Sales Description', 'required' => false],
            ['label' => 'Tax Name', 'required' => false],
            ['label' => 'Tax Rate', 'required' => false],
            ['label' => 'Purchase Price', 'required' => true],
            ['label' => 'Purchase Account', 'required' => true],
            ['label' => 'Purchase Description', 'required' => false],
            ['label' => 'Vendor', 'required' => false],
            //['label' => 'Inventory Type', 'required' => true],
            ['label' => 'Warehouse', 'required' => false],
            ['label' => 'Opening Stock Value', 'required' => false],
            ['label' => 'Reorder Level', 'required' => false],
            ['label' => 'Opening Stock', 'required' => false],
            ['label' => 'Description', 'required' => false],
            ['label' => 'Brand', 'required' => false],
            ['label' => 'Image URL', 'required' => false]
        ];

        $data = $this->csvHeaderRow($csvFile);
        foreach($data as $key => $field){
            $pos = strpos($field, "\r");
            //var_dump($pos);
            if($pos !== false){
                //var_dump($field);
                $torn_apart = explode("\r", $field);
                array_splice($data, $key, 0, $torn_apart[0]);
                array_splice($data, $key+1, 0, $torn_apart[1]);
            }
        }
        $status = $this->checkFileTypeMethod($importType,$data);
        if($status){
            return [
                'csvHeaders' => $data,
                'labelFields' => $labelFields
            ];
        }
        else{
            abort(422, 'The uploaded file is not as per standard format. Kindly read the instructions & try again.
             If you still face issues, then contact our support team.');
        }
    }

    public function checkFileTypeMethod($importType,$headers){
        /*
         file type     total_headers
        'quickbookr' | 13
        'quickbookc' | 9
        'zoho'       | 37
        'seebiz'     | 24
        */
        $status = true;
        $quickBookExportCSVHeaders = ['Product/Service Name', 'Sales Description', 'SKU', 'Type', 'Sales Price / Rate', 'Income Account', 'Purchase Description', 'Purchase Cost', 'Expense Account'];
        $quickBookReportCSVHeaders = ['Product/Service Name', 'Sales Description', 'SKU', 'Type', 'Sales Price / Rate', 'Income Account', 'Purchase Description', 'Purchase Cost', 'Expense Account',
            'Quantity On Hand', 'Reorder Point', 'Inventory Asset Account', 'Quantity as-of Date'];
        $seebizExportCSVHeaders = ['Item Name', 'SKU', 'Description', 'Image URL', 'Unit', 'UPC', 'EAN', 'MPN', 'ISBN', 'Manufacturer', 'Brand', 'Selling Price', 'Sales Account',
            'Sales Description', 'Tax Name', 'Tax Rate', 'Purchase Price', 'Purchase Account', 'Purchase Description', 'Vendor', 'Warehouse', 'Opening Stock Value', 'Reorder Level', 'Opening Stock'];
        $zohoExportCSVHeaders = ['Item ID', 'Item Name', 'Sales Description', 'Selling Price', 'Sales Account', 'is_returnable_item', 'Is Returnable Item', 'Brand', 'Manufacturer', 'Package Weight', 'Package Length',
            'Package Width', 'Package Height', 'Tax Name', 'Tax Percentage', 'Tax Type', 'Product Type', 'Source', 'Reference ID', 'Last Sync Time', 'Status', 'Unit', 'SKU', 'UPC', 'EAN', 'ISBN',
            'Part Number', 'Purchase Price', 'Purchase Account', 'Purchase Description', 'Inventory Account', 'Reorder Level', 'Preferred Vendor', 'Opening Stock', 'Opening Stock Value',
            'Stock On Hand', 'Is Combo Product', 'Item Type'];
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
                $status = ($count >= 37) ? true : false;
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
                $status = ($count >= 13) ? true : false;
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
                $status = ($count >= 9) ? true : false;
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
                $status = ($count >= 24) ? true : false;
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
        return [
            'Item Name', 'SKU', 'Unit', 'Selling Price', 'Sales Account', 'Purchase Price', 'Purchase Account'
        ];
        /*return [
          'Item Name', 'SKU', 'Unit', 'Item Type', 'Inventory Type',
          'Selling Price', 'Sales Account', 'Purchase Price', 'Purchase Account'
        ];*/
    }

    /**
     * Import summary preview
     *
     * @param array $csvData
     * @param array $csvMap
     * @param string $duplicatation
     * @return array
     */
    public function importPreview($csvData, $csvMap, $duplication, $importType = "seebiz")
    {
        $organizationId = request()->_current_user->current_organization_id;
        $itemsAdded = Item::where(['organization_id'=>$organizationId])->get()->count();
        if($itemsAdded === null){
            $itemsAdded = 0;
        }
//        dd(request()->_current_user->current_organization_limits->items_limit - $itemsAdded);
        $limit = request()->_current_user->current_organization_limits->items_limit;
        $availableLimit = (($limit != null) ? $limit : 0) - $itemsAdded;

        if($limit === null){
            $availableLimit = "unlimited";
        }

        //dd($csvData);
        //dd($csvMap);
        $requiredColumns = $this->requiredColumns();
        $mapHelper = $this->importHelper->mapHelper($csvMap);
        //dd($mapHelper);
        $map = $mapHelper['map'];
        $unmappedFields = $mapHelper['unmappedFields'];
        $this->importHelper->requiredColumnsCheckWithDetails($requiredColumns, $unmappedFields);

        $row = 2;
        $counter = 0;
        $errors = [];
        $skuArray = [];
        $wrongContacts = 0;
        $wrongRecords = [];

        foreach ($csvData as $ikey => $item) {
            if($ikey == "totalWrongs"){
                $wrongContacts = $item;
                //continue;
            }

            if($ikey == "wrongRecords"){
                $wrongRecords = $item;
                //continue;
            }
            $importable = true;

            if(!is_array($item) || empty($item)){
                continue;
            }

            $itemArray = $this->importHelper->makeDataUsingMap($map, $item, $importType);
            if(!isset($itemArray['Item Name']) || empty($itemArray['Item Name'])){
                $errors[$row][] = 'Item Name field is not defined';
                $importable = false;
                //                continue;
            }

            if(!isset($itemArray['SKU'])){
                $importable = false;
//                continue;
            }
            $itemArray['Item Type'] = 'goods';
            $itemArray['Inventory Type'] = 'inventory';

            if (!in_array(strtolower($itemArray['Item Type']), ['goods', 'service'])) {
                $errors[$row][] = 'Item Type field is not correct';
                $importable = false;
            }

            if(isset($itemArray['Selling Price'])){
                $itemArray['Selling Price'] = preg_replace('/[^0-9\.]/', '', $itemArray['Selling Price']);
                if(!is_numeric($itemArray['Selling Price'])){
                    $itemArray['Selling Price'] = 0;
                }
            }

            if(isset($itemArray['Sales Price / Rate'])){
                $itemArray['Selling Price'] = preg_replace('/[^0-9\.]/', '', $itemArray['Sales Price / Rate']);
                if(!is_numeric($itemArray['Selling Price'])){
                    $itemArray['Selling Price'] = 0;
                }
            }

            if(isset($itemArray['Purchase Price'])){
                $itemArray['Purchase Price'] = preg_replace('/[^0-9\.]/', '', $itemArray['Purchase Price']);
                if(!is_numeric($itemArray['Purchase Price'])){
                    $itemArray['Purchase Price'] = 0;
                }
            }

            if(isset($itemArray['Purchase Cost'])){
                $itemArray['Purchase Price'] = preg_replace('/[^0-9\.]/', '', $itemArray['Purchase Cost']);
                if(!is_numeric($itemArray['Purchase Price'])){
                    $itemArray['Purchase Price'] = 0;
                }
            }

            if(isset($itemArray['Sales Account'])){
                if (!Account::findItemSalesAccount($itemArray['Sales Account'], $organizationId)) {
                    $itemArray['Sales Account'] = Account::returnItemSalesAccount($organizationId)->title;
                    //$errors[$row][] = 'Sales account field not valid';
                    //$importable = false;
                }
            }

            if(isset($itemArray['Income Account'])){
                if (!Account::findItemSalesAccount($itemArray['Income Account'], $organizationId)) {
                    $itemArray['Sales Account'] = Account::returnItemSalesAccount($organizationId)->title;
                    //$errors[$row][] = 'Sales account field not valid';
                    //$importable = false;
                }else{
                    $itemArray['Sales Account'] = $itemArray['Income Account'];
                }
            }

            if(isset($itemArray['Purchase Account'])){
                if (!Account::findItemPurchaseAccount($itemArray['Purchase Account'], $organizationId)) {
                    $itemArray['Purchase Account'] = Account::returnItemPurchaseAccount($organizationId)->title;
                    //$errors[$row][] = 'Purchase account field not valid';
                    //$importable = false;
                }
            }

            if(isset($itemArray['Expense Account'])){
                if (!Account::findItemPurchaseAccount($itemArray['Expense Account'], $organizationId)) {
                    $itemArray['Purchase Account'] = Account::returnItemPurchaseAccount($organizationId)->title;
                    //$errors[$row][] = 'Purchase account field not valid';
                    //$importable = false;
                }else{
                    $itemArray['Purchase Account'] = $itemArray['Expense Account'];
                }
            }

            if(isset($itemArray['Inventory Account'])){
                if (!Account::findItemInventoryAccount($itemArray['Inventory Account'], $organizationId)) {
                    $itemArray['Inventory Account'] = Account::returnItemInventoryAccount($organizationId)->title;
                }
            }else{
                $itemArray['Inventory Account'] = Account::returnItemInventoryAccount($organizationId)->title;
            }

            if(Item::skuExists($itemArray['SKU'], $organizationId) || in_array($itemArray['SKU'], $skuArray)){
                /*if($duplication != 'skip'){
                  $itemArray['SKU'] = null;
                  $sku = $this->itemService->skuGenerate();
                  $itemArray['SKU'] = $sku["sku"];
                }*/
            }else if(empty($itemArray['SKU'])){
                $itemArray['SKU'] = null;
                $sku = $this->itemService->skuGenerate();
                $itemArray['SKU'] = $sku["sku"];
            }

            $validation = Validator::make($itemArray, [
                'Item Type' => [
                    'required',
                    function ($attribute, $value, $fail) {
                        if (!in_array(strtolower($value), ['goods', 'service'])) {
                            $fail($attribute . ' field is invalid.');
                        }
                    },
//                    new ChecksForGoodsItemType($itemArray)
                ],
                'Inventory Type' => [
                    'required',
                    function ($attribute, $value, $fail) {
                        if (!in_array(strtolower($value), ['inventory', 'noninventory'])) {
                            $fail($attribute . ' field is invalid.');
                        }
                    },
                ],
                'Selling Price' => 'required|numeric',
                'Sales Account' => [
                    'required',
                    'string',
                    new CheckSalesAccountTitle()
                ],
                'Purchase Price' => 'required|numeric',
                'Purchase Account' => [
                    'required',
                    'string',
                    new CheckPurchaseAccountTitle()
                ],
                'Inventory Account' => [
                    'required',
                    'string',
                    new CheckInventoryAccountTitle()
                ],
                'Image URL' => [
                    'nullable',
                    'url'
                ]
            ]);

            if ($validation->fails()) {
                $errors[] = $validation->errors() . ' for row ' . $row;
                $importable = false;
            }

            switch ($duplication) {
                case 'skip':
                    if (Item::skuExists($itemArray['SKU'], $organizationId) || in_array($itemArray['SKU'], $skuArray)) {
                        $errors[$row][] = 'SKU field is not unique';
                        $importable = false;
                    }
                    break;

                case 'overwrite':
                    if (in_array($itemArray['SKU'], $skuArray)) {
                        $errors[$row][] = 'SKU field is not unique';
                        $importable = false;
                    }
                    break;
            }

            /*if (!is_numeric($itemArray['Selling Price'])) {
                $errors[$row][] = 'Selling price field is not numeric';
                $importable = false;
            }

            if (!is_numeric($itemArray['Purchase Price'])) {
                $errors[$row][] = 'Purchase price field is not numeric';
                $importable = false;
            }*/

            if(isset($itemArray['Warehouse']) && $itemArray['Warehouse'] != '') {
                if (!Warehouse::findWarehouseByTitle($itemArray['Warehouse'], $organizationId)) {
                    $errors[$row][] = 'Warehouse name is incorrect';
                    $importable = false;
                }
            }

            if (strtolower($itemArray['Item Type']) == 'goods') {
                if (!in_array(strtolower($itemArray['Inventory Type']), ['inventory', 'noninventory'])) {
                    $errors[$row][] = 'inventory type field is not valid';
                    $importable = false;
                } else {
                    if (strtolower($itemArray['Inventory Type'] == 'inventory')) {
//                        dd($itemArray['Opening Stock Value']);
                        if (!isset($itemArray['Opening Stock Value'])
                            || $itemArray['Opening Stock Value'] == ''
                            || !is_numeric($itemArray['Opening Stock Value'])) {
                            /*$errors[$row][] = 'Opening Stock Value field is not found/numeric';
                            $importable = false;*/
                            $itemArray['Opening Stock Value'] = 0;
                        }

                        if (!empty($itemArray['Reorder Level']) && !is_numeric($itemArray['Reorder Level'])) {
                            $errors[$row][] = 'Reorder level field is not numeric';
                            $importable = false;
                        }

                        if (!isset($itemArray['Opening Stock'])
                            || $itemArray['Opening Stock'] == ''
                            || !is_numeric($itemArray['Opening Stock'])) {
                            /*$errors[$row][] = 'Opening Stock field is not found/numeric';
                            $importable = false;*/
                            $itemArray['Opening Stock'] = 0;
                        }
                    }
                }
            }

            if (isset($itemArray['Image URL'])) {
                if ((trim($itemArray['Image URL']) != '') && !filter_var($itemArray['Image URL'], FILTER_VALIDATE_URL)) {
                    $errors[$row][] = 'Invalid Image URL';
                    $importable = false;
                }
            }

            if ($importable) {
                $counter++;
                $skuArray[] = $itemArray['SKU'];
            }
            //var_dump($itemArray);
            //var_dump($errors);
            $row++;
        }

        $limitError = null;
        if($availableLimit !== "unlimited") {
            if($counter > $availableLimit && $availableLimit != 0){
                $limitError = 'You are exceeding items limit of your package, you can add only '. $availableLimit. ' more items using your current package';
            }
        }

        $formattedErrors = [];

        foreach ($errors as $key => $value) {
            $formattedErrors[] = [
                "csvRow" => $key,
                "errors" => $value
            ];
        }

        //dd($formattedErrors);

        return [
            "readyToBeImported" => $counter,
            "recordsSkipped" => $formattedErrors,
            "unmappedFields" => $unmappedFields,
            'limitError' => $limitError,
            'wrongContacts' => $wrongContacts,
            'wrongRecords' => $wrongRecords
        ];
    }

    /**
     * Import items
     *
     * @param array $csvData
     * @param array $csvMap
     * @param string $duplicatation
     * @return array
     */
    public function import($csvData, $csvMap, $duplication, $importType = "seebiz")
    {
        $importLog = ImportExportLog::createLog('import', 'items', date("Y-m-d H:i:s"), null, 0,
            request()->_current_user->id, request()->_current_user->current_organization_id);
        $organizationId = request()->_current_user->current_organization_id;
        $requiredColumns = $this->requiredColumns();
        $mapHelper = $this->importHelper->mapHelper($csvMap);
        $map = $mapHelper['map'];
        $unmappedFields = $mapHelper['unmappedFields'];
        $this->importHelper->requiredColumnsCheck($requiredColumns, $unmappedFields);

        $row = 2;
        $counter = 0;
        $errors = [];
        $skuArray = [];
        $wrongContacts = 0;
        $wrongRecords = [];
        //dd($csvData);

        foreach ($csvData as $ikey => $item) {
            $importable = true;
            if($ikey == "totalWrongs"){
                $wrongContacts = $item;
                //continue;
            }

            if($ikey == "wrongRecords"){
                $wrongRecords = $item;
                //continue;
            }

            if(!is_array($item) || empty($item)){
                continue;
            }

            $itemArray = $this->importHelper->makeDataUsingMap($map, $item, $importType);
            if(!isset($itemArray['Item Name']) || empty($itemArray['Item Name'])){
                $importable = false;
                continue;
            }

            if(!isset($itemArray['SKU'])){
                $importable = false;
                continue;
            }
            //dd($itemArray);
            $itemArray['Item Type'] = 'goods';
            $itemArray['Inventory Type'] = 'inventory';
            //var_dump($counter);

            if(isset($itemArray['Product/Service Name'])){
                $itemArray['Item Name'] = $itemArray['Product/Service Name'];
            }

            /*if(isset($itemArray['Product/Service Name'])){
              $itemArray['Unit'] = (int) preg_replace('/\D/', '', $itemArray['Product/Service Name']);
            }*/

            if(!isset($itemArray['Unit']) || empty($itemArray['Unit'])){
                $itemArray['Unit'] = "piece";
            }

            if(isset($itemArray['Selling Price'])){
                $itemArray['Selling Price'] = preg_replace('/[^0-9\.]/', '', $itemArray['Selling Price']);
                if(!is_numeric($itemArray['Selling Price'])){
                    $itemArray['Selling Price'] = 0;
                }
            }

            if(isset($itemArray['Sales Price / Rate'])){
                $itemArray['Selling Price'] = preg_replace('/[^0-9\.]/', '', $itemArray['Sales Price / Rate']);
                if(!is_numeric($itemArray['Selling Price'])){
                    $itemArray['Selling Price'] = 0;
                }
            }

            if(isset($itemArray['Purchase Price'])){
                $itemArray['Purchase Price'] = preg_replace('/[^0-9\.]/', '', $itemArray['Purchase Price']);
                if(!is_numeric($itemArray['Purchase Price'])){
                    $itemArray['Purchase Price'] = 0;
                }
            }

            if(isset($itemArray['Purchase Cost'])){
                $itemArray['Purchase Price'] = preg_replace('/[^0-9\.]/', '', $itemArray['Purchase Cost']);
                if(!is_numeric($itemArray['Purchase Price'])){
                    $itemArray['Purchase Price'] = 0;
                }
            }

            if(isset($itemArray['Sales Account'])){
                if (!Account::findItemSalesAccount($itemArray['Sales Account'], $organizationId)) {
                    $itemArray['Sales Account'] = Account::returnItemSalesAccount($organizationId)->title;
                   // dd('Sales Account -> '.$itemArray['Sales Account']);
                    //$errors[$row][] = 'Sales account field not valid';
                    //$importable = false;
                }
            }

            if(isset($itemArray['Income Account'])){
                if (!Account::findItemSalesAccount($itemArray['Income Account'], $organizationId)) {
                    $itemArray['Sales Account'] = Account::returnItemSalesAccount($organizationId)->title;
                    //dd(' if Income Account -> '.$itemArray['Income Account']);

                    //$errors[$row][] = 'Sales account field not valid';
                    //$importable = false;
                }else{
                    $itemArray['Sales Account'] = $itemArray['Income Account'];
                    //dd('else Income Account -> '.$itemArray['Income Account']);

                }
            }

            if(isset($itemArray['Purchase Account'])){
                if (!Account::findItemPurchaseAccount($itemArray['Purchase Account'], $organizationId)) {
                    $itemArray['Purchase Account'] = Account::returnItemPurchaseAccount($organizationId)->title;
                    //dd(' if Purchase Account -> '.$itemArray['Purchase Account']);

                    //$errors[$row][] = 'Purchase account field not valid';
                    //$importable = false;
                }
            }

            if(isset($itemArray['Expense Account'])){
                if (!Account::findItemPurchaseAccount($itemArray['Expense Account'], $organizationId)) {
                    $itemArray['Purchase Account'] = Account::returnItemPurchaseAccount($organizationId)->title;
                    //dd(' if Expense Account -> '.$itemArray['Expense Account']);

                    //$errors[$row][] = 'Purchase account field not valid';
                    //$importable = false;
                }else{
                    $itemArray['Purchase Account'] = $itemArray['Expense Account'];
                    //dd(' else Purchase Account -> '.$itemArray['Expense Account']);

                }
            }

            if(isset($itemArray['Inventory Account'])){
                if (!Account::findItemInventoryAccount($itemArray['Inventory Account'], $organizationId)) {
                    $itemArray['Inventory Account'] = Account::returnItemInventoryAccount($organizationId)->title;
                    //dd(' if Inventory Account -> '.$itemArray['Inventory Account']);

                }
            }else{
                $itemArray['Inventory Account'] = Account::returnItemInventoryAccount($organizationId)->title;
                //dd(' else Inventory Account -> '.$itemArray['Inventory Account']);

            }

            if(Item::skuExists($itemArray['SKU'], $organizationId) || in_array($itemArray['SKU'], $skuArray)) {
                /*$itemArray['SKU'] = null;
                $sku = $this->itemService->skuGenerate();
                $itemArray['SKU'] = $sku["sku"];*/
            }else if(empty($itemArray['SKU'])){
                $itemArray['SKU'] = null;
                $sku = $this->itemService->skuGenerate();
                $itemArray['SKU'] = $sku["sku"];
            }

            $validation = Validator::make($itemArray, [
                'Item Type' => [
                    'required',
                    function ($attribute, $value, $fail) {
                        if (!in_array(strtolower($value), ['goods', 'service'])) {
                            $fail($attribute . ' field is invalid.');
                        }
                    },
//                    new ChecksForGoodsItemType($itemArray)
                ],
                'Inventory Type' => [
                    'required',
                    function ($attribute, $value, $fail) {
                        if (!in_array(strtolower($value), ['inventory', 'noninventory'])) {
                            $fail($attribute . ' field is invalid.');
                        }
                    },
                ],
                'Selling Price' => 'required|numeric',
                'Sales Account' => [
                    'required',
                    'string',
                    new CheckSalesAccountTitle()
                ],
                'Purchase Price' => 'required|numeric',
                'Purchase Account' => [
                    'required',
                    'string',
                    new CheckPurchaseAccountTitle()
                ],
                'Image URL' => [
                    'nullable',
                    'url'
                ]
            ]);

            if ($validation->fails()) {
                $errors[] = $validation->errors() . ' for row ' . $row;
                $importable = false;
            }

            switch ($duplication) {
                case 'skip':
                    $valSKU = Item::skuExists($itemArray['SKU'], $organizationId);
                    $inArray = in_array($itemArray['SKU'], $skuArray);
                    //var_dump($valSKU);
                    //var_dump($inArray);
                    if ($valSKU || $inArray) {
                        $errors[] = 'SKU is not unique for row ' . $row;
                        $importable = false;
                    }
                    break;

                case 'overwrite':
                    if (in_array($itemArray['SKU'], $skuArray)) {
                        $errors[] = 'SKU is not unique for row ' . $row;
                        $importable = false;
                    }
                    break;
            }
            //dd($itemArray);

            if ($importable) {
                $taxId = !empty($itemArray['Tax Name'])
                    ? $this->getTaxId(
                        $itemArray['Tax Name'],
                        !empty($itemArray['Tax Rate']) ? $itemArray['Tax Rate'] : null
                    )
                    : null;

                $itemImport = [
                    'name' => $itemArray['Item Name'],
                    'type' => strtolower($itemArray['Item Type']),
                    'sku' => $itemArray['SKU'],
                    'unit' => $itemArray['Unit'],
                    'upc' => !empty($itemArray['UPC']) ? ((is_numeric($itemArray['UPC']))?number_format($itemArray['UPC'], 0, '', ''): $itemArray['UPC']) : null,
                    'mpn' => !empty($itemArray['MPN']) ? ((is_numeric($itemArray['MPN']))?number_format($itemArray['MPN'], 0, '', ''): $itemArray['MPN']) : null,
                    'ean' => !empty($itemArray['EAN']) ? ((is_numeric($itemArray['EAN']))?number_format($itemArray['EAN'], 0, '', ''): $itemArray['EAN']) : null,
                    'isbn' => !empty($itemArray['ISBN']) ? ((is_numeric($itemArray['ISBN']))?number_format($itemArray['ISBN'], 0, '', ''): $itemArray['ISBN']) : null,
                    'purchase_unit_price' => $itemArray['Purchase Price'],
                    'purchase_account_id' => Account::findItemPurchaseAccount($itemArray['Purchase Account'], $organizationId)->id,
                    'purchase_description' => !empty($itemArray['Purchase Description']) != '' ? $itemArray['Purchase Description'] : null,
                    'sales_unit_price' => $itemArray['Selling Price'],
                    'sales_account_id' => Account::findItemSalesAccount($itemArray['Sales Account'], $organizationId)->id,
                    'sales_description' => !empty($itemArray['Sales Description']) != '' ? $itemArray['Sales Description'] : null,
                    'inventory_account_id' => Account::findItemInventoryAccount($itemArray['Inventory Account'], $organizationId)->id,
                    'taxable' => 1,
                    //'vendor_id' => !empty($itemArray['Possible Vendor']) ? $this->getVendorId($itemArray['Possible Vendor']) : null,
                    'vendor_id' => !empty($itemArray['Vendor']) ? $this->getVendorId($itemArray['Vendor']) : null,
                    'inventory_type' => $itemArray['Inventory Type'],
                    'is_active' => 1,
                    'tax_id' => $taxId,
                    'manufacturer' => !empty($itemArray['Manufacturer']) ? $itemArray['Manufacturer'] : null,
                    'weight' => !empty($itemArray['Package Weight']) ? $itemArray['Package Weight'] : null,
                    'dimensions' => (!empty($itemArray['Package Length']) || !empty($itemArray['Package Width']) || !empty($itemArray['Package Height'])) ? (!empty($itemArray['Package Length']) ? $itemArray['Package Length']:0)." x ".(!empty($itemArray['Package Width']) ? $itemArray['Package Width']:0)." x ".(!empty($itemArray['Package Height']) ? $itemArray['Package Height']:0)  : null,
                    'description' => !empty($itemArray['Description']) ? $itemArray['Description'] : null,
                    'brand' => !empty($itemArray['Brand']) ? $itemArray['Brand'] : null,
                    'import_images' => !empty($itemArray['Image URL']) ? [$itemArray['Image URL']] : [],
                ];

                if (strtolower($itemArray['Item Type']) == 'goods' && strtolower($itemArray['Inventory Type'] == 'inventory')) {
                    /*if(isset($itemArray['Purchase Cost']) && isset($itemArray['Quantity On Hand'])){
                      $itemImport['opening_stock_value'] = preg_replace('/[^0-9\.]/', '', $itemArray['Purchase Cost']*$itemArray['Quantity On Hand']);
                    }else*/
                    if(isset($itemArray['Opening Stock Value']) && isset($itemArray['Opening Stock'])){
                        $itemImport['opening_stock_value'] = (float) preg_replace('/[^0-9\.]/', '', $itemArray['Opening Stock Value']);
                        if($itemImport['opening_stock_value'] > 0 && (float) $itemArray['Opening Stock'] > 0){
                            //$itemImport['opening_stock_value'] = (float) ($itemImport['opening_stock_value']/(float)$itemArray['Opening Stock']);
                            $itemImport['opening_stock_value'] = (float) ($itemImport['opening_stock_value']);
                        }else{
                            $itemImport['opening_stock_value'] = 0;
                        }
                    }else{
                        $itemImport['opening_stock_value'] = 0;
                    }
                    if(isset($itemArray['Reorder Point'])){
                        $itemImport['reorder_level'] = !empty($itemArray['Reorder Point']) ? $itemArray['Reorder Point'] : null;
                    }else{
                        $itemImport['reorder_level'] = !empty($itemArray['Reorder Level']) ? $itemArray['Reorder Level'] : null;
                    }
                    $itemImport['warehouses'][0]['id'] = Organization::find(
                        request()->_current_user->current_organization_id
                    )->primary_warehouse_id;
                    if(isset($itemArray['Warehouse']) && $itemArray['Warehouse'] != ''){
                        $newWareHouse = null;
                        $newWareHouse = Warehouse::findWarehouseByTitle($itemArray['Warehouse'], $organizationId);
                        if($newWareHouse != null){
                            $itemImport['warehouses'][0]['id'] = $newWareHouse->id;
                        }
                    }
                    if(isset($itemArray['Quantity On Hand'])){
                        $itemImport['warehouses'][0]['opening_stock'] = !empty($itemArray['Quantity On Hand']) ? (int) $itemArray['Quantity On Hand'] : 0;
                    }else{
                        $itemImport['warehouses'][0]['opening_stock'] = (isset($itemArray['Opening Stock'])) ? (int) $itemArray['Opening Stock'] : 0;
                    }
                }

                $sku = Item::where('sku', $itemArray['SKU'])
                    ->where('organization_id', $organizationId)
                    ->first();
                //dd($itemImport);
                if ($duplication == 'overwrite' && $sku) {
                    $this->itemService->update($itemImport, $sku->id);
                } else {
                    $this->itemService->storeImport($itemImport, true);
                }

                $counter++;
                $skuArray[] = $itemArray['SKU'];
            }

            $row++;
        }

        $this->activityLogService->store('Import Items', 'uploaded', request()->_current_user->id,'item', 'Import Items', 'Item');
        $importLog->update(['end_time' => date("Y-m-d H:i:s"), 'total_records' => $counter]);
        return [
            'imported' => $counter,
            'errors' => $errors,
            'unmappedFields' => $unmappedFields
        ];
    }

    /**
     * Get vendor id by display name
     *
     * @param string $displayName
     * @return integer|null
     */
    private function getVendorId($displayName)
    {
        $vendor = Contact::getVendorByDisplayName($displayName, request()->_current_user->current_organization_id);

        return $vendor ? $vendor->id : null;
    }

    /**
     * get tax id by tax name and tax rate
     *
     * @param string $taxName
     * @param double $taxRate
     * @return integer|null
     */
    private function getTaxId($taxName, $taxRate)
    {
        if (!$taxRate) {
            $tax = Tax::where('name', $taxName)
                ->where('organization_id', request()->_current_user->current_organization_id)
                ->first();

            return $tax ? $tax->id : null;
        }

        $tax = Tax::where('name', $taxName)
            ->where('rate', $taxRate)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();

        return $tax ? $tax->id : ($this->taxService->store([
            'name' => $taxName,
            'rate' => $taxRate,
        ]))->id;
    }

    private function getExportAbleItems($items){
        $exportable = [];
        foreach ($items as $item) {
            $data['Created At'] = $item['created_at'];
            $data['Last Updated at'] = $item['updated_at'];
            $data['Product Type'] = $item['type'];
            $data['Product Name'] = $item['name'];
            $data['SKU'] = $item['sku'];
            $data['Unit'] = !empty($item['unit']) ? $item['unit'] : '';
            $data['UPC'] = !empty($item['upc']) ? $item['upc'] : '';
            $data['EAN'] = !empty($item['ean']) ? $item['ean'] : '';
            $data['MPN'] = !empty($item['mpn']) ? $item['mpn'] : '';
            $data['ISBN'] = !empty($item['isbn']) ? $item['isbn'] : '';
            $data['Manufacturer'] = !empty($item['manufacturer']) ? $item['manufacturer'] : '';
            $data['Selling Price'] = $item['sales_unit_price'];
            $data['Sales Account'] = $item['salesAccount']['title'];
            $data['Sales Description'] = str_replace(["\r\n","\n"],"<br>", $item['sales_description']);
            $data['Tax Name'] = !empty($item['tax']) ? $item['tax']['name'] : '';
            $data['Tax Rate'] = !empty($item['tax']) ? $item['tax']['rate'] : '';
            $data['Purchase Price'] = $item['purchase_unit_price'];
            $data['Purchase Account'] = $item['purchaseAccount']['title'];
            $data['Purchase Description'] = str_replace(["\r\n","\n"],"<br>", $item['purchase_description']);
            $data['Supplier'] = !empty($item['vendor']) ? $item['vendor']['display_name'] : '';
            $data['Inventory Type'] = $item['inventory_type'];
            $data['Opening Stock Value'] = !empty($item['opening_stock_value']) ? $item['opening_stock_value'] : '';
            $data['Reorder Level'] = $item['reorder_level'] != null ? $item['reorder_level'] : '';
            $data['Opening Stock'] = !empty($item['stocks']) ? collect($item['stocks'])->sum('opening_quantity') : '';
            $data['Status'] = $item['is_active'] ? 'Active' : 'Inactive';
            $exportable[] = $data;
        }
        return $exportable;
    }
}
