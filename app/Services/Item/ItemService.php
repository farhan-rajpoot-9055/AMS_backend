<?php

namespace App\Services\Item;

use App\Models\Account\Account;
use App\Models\Account\AccountGroup;
use App\Models\ActivityLog;
use App\Models\Attachment;
use App\Models\Bill\Bill;
use App\Models\Bill\BillItemDetail;
use App\Models\Category\Category;
use App\Models\Contact\Contact;
use App\Models\Currency\Currency;
use App\Models\Estimates\Estimates;
use App\Models\Invoice\Invoice;
use App\Models\Invoice\InvoiceItemDetail;
use App\Models\Item\Item;
use App\Models\Item\RawItem;
use App\Models\Item\RawItemsAssociation;
use App\Models\Journal\Journal;
use App\Models\Journal\JournalEntries;
use App\Models\Item\ItemAdjustmentDetail;
use App\Models\Item\ItemGroupTax;
use App\Models\Item\ItemPrimaryImage;
use App\Models\ItemGroup\ItemAttributeOption;
use App\Models\ItemGroup\ItemGroup;
use App\Models\Organization\Organization;
use App\Models\Organization\OrganizationUser;
use App\Models\PurchaseOrder\PurchaseOrder;
use App\Models\PurchaseOrder\PurchaseOrderItemDetail;
use App\Models\SalesOrder\SalesOrder;
use App\Models\SalesOrder\SalesOrderItemDetail;
use App\Models\SalesReturn\CreditNoteDetails;
use App\Models\SalesReturn\CreditNotes;
use App\Models\SalesReturn\ReturnReceiveDetails;
use App\Models\SalesReturn\SaleReturn;
use App\Models\SalesReturn\SalesReturnDetails;
use App\Models\Stock;
use App\Models\SyncItem\ItemAssociation;
use App\Models\TableSettings\UserTableSetting;
use App\Models\Tax;
use App\Models\TaxGroup;
use App\Models\TaxGroupDetails;
use App\Models\User;
use App\Models\Warehouse;
use App\Observers\SalesReturn\SaleReturnObserver;
use App\Services\Account\AccountService;
use App\Services\ActivityLogService;
use App\Services\AttachmentService;
use App\Services\Category\CategoryService;
use App\Services\CurrencyService;
use App\Services\Ecom\WoocomService;
use App\Services\FilterPreferences\FilterPreferenceService;
use App\Services\NumberPreferenceService;
use App\Services\PreferenceService;
use App\Services\TableSetting\TableSettingService;
use App\Services\Tax\TaxService;
use App\Services\WarehouseService;
use App\Traits\WoocomApiTraits;
use App\Traits\JournalTrait\ItemJournalTrait;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Seebiz\SummaryFieldsEnhancer\SummaryFieldsEnhancer as SummaryFields;
use Illuminate\Support\Facades\Response as Download;

use App\Models\NumberPreference;
use App\Models\LastSkuRecord;

class ItemService
{
    private $preferenceService;
    private $currencyService;
    private $accountService;
    private $taxService;
    private $warehouseService;
    private $itemUnitService;
    private $activityLogService;
    private $attachmentService;
    private $numberPreferenceService;
    use ItemJournalTrait;

    public function __construct()
    {
        $this->preferenceService = new PreferenceService();
        $this->currencyService = new CurrencyService();
        $this->accountService = new AccountService();
        $this->taxService = new TaxService();
        $this->warehouseService = new WarehouseService();
        $this->warehouseService = new WarehouseService();
        $this->itemUnitService = new ItemUnitService();
        $this->activityLogService = new ActivityLogService();
        $this->attachmentService = new AttachmentService();
        $this->numberPreferenceService = new NumberPreferenceService();
    }

    /**
     * Item list
     *
     * @param string $sortBy
     * @param string $orderBy
     * @param string $stockStatus
     * @param null $view
     * @param mixed $search
     * @param null $page
     * @return array
     */
    public function list($sortBy = 'created_at', $orderBy = 'desc', $stockStatus = 'all', $type = 'all', $status = 'all', $category_id = 'all', $view = null, $search = null, $page = null, $resolution, $isApplied)
    {
        $clearFilter = null;
        $userId = request()->get('_current_user')->id;
        $org_id = request()->get('_current_user')->current_organization_id;
        $moduleName = 'item';
        if ($isApplied == null) {
            $userFilterPref = UserFilterPreference($moduleName);
            $category_id = $userFilterPref['category_id'];
            $stockStatus = $userFilterPref['stock_status'];
            $type = $userFilterPref['type'];
            $status = $userFilterPref['status'];
        }
        // check Modules permissions
        $CheckModulesPermission = CheckModulesPermission( $userId , $org_id , $moduleName);
        $items = Item::where('items.organization_id', request()->get('_current_user')->current_organization_id);

        $items = $items->select('items.*','categories.name as category');
        $items = $items->leftjoin('categories' , function ($join) use ($orderBy) {
            $join->on('items.category_id','=','categories.id');
        });

        if($sortBy === 'category'){
            $items = $items->orderBy('categories.name',$orderBy);
        }

        $items = $items->with(['stocks' => function ($query) {
            $query->setEagerLoads([]);
        }
        ]);

        if( $CheckModulesPermission['data']->platform_type == config('app.platformtype_name')){ // books
            $items = $items->WhereJsonContains('items.platform_type',config('app.platformtype_name')); // books
        }
        elseif($CheckModulesPermission['data']->platform_type == 'ims,books'){
            $items = $items->where(function($query){
                $query->WhereJsonContains('items.platform_type',config('app.ims')) //ims
                ->orWhereJsonContains('items.platform_type',config('app.platformtype_name')); // books
            });

        }
        $stockPreference = $this->preferenceService->getStockPreference();
        $baseCurrency = $this->currencyService->getOrganizationBaseCurrency();
        // bulk filter implemented on item listing.
        switch ($stockStatus) {
            case 'lowstock':
                $items = $items->whereIn('items.id', Item::lowStockItemIds($stockPreference->preferences));
                break;
            case 'outofstock':
                $items = $items->whereIn('items.id', Item::outOfStockItemIds($stockPreference->preferences));
                break;
        }

        switch ($type) {
            case 'inventory':
                $items = $items->where('items.type', 'goods')->where('inventory_type', 'inventory');
                break;
            case 'noninventory':
                $items = $items->where('items.type', 'goods')->where('inventory_type', 'noninventory');
                break;
        }

        switch ($status) {
            case 'active':
                $items = $items->where('items.is_active', 1);
                break;
            case 'inactive':
                $items = $items->where('items.is_active', 0);
                break;
        }
        if (isset($category_id) && $category_id != 'all') {
            if($category_id == 0){
                $items = $items->whereNull('items.category_id');
            }else{
                $items = $items->where('items.category_id', $category_id);
            }
        }

        if($search) {
            //$items = $items->whereIn('id', Item::searchIds($search));
            $search = addslashes($search);
            $search = str_replace("%","\%",$search);
            $items =  $items->where(function($query) use ($search){
                $query->where('items.name', 'like', '%' .$search. '%')
                    ->orWhere('sku', 'like', '%' .$search. '%')
                    ->orWhere('upc', 'like', '%' .$search. '%')
                    ->orWhere('mpn', 'like', '%' .$search. '%')
                    ->orWhere('ean', 'like', '%' .$search. '%')
                    ->orWhere('isbn', 'like', '%' .$search. '%')
                    ->orWhere('manufacturer', 'like', '%' .$search. '%')
                    ->orWhere('brand', 'like', '%' .$search. '%');
            })
                ->orderByRaw('CASE
                WHEN items.name LIKE "'.$search.'" THEN 1
                WHEN items.name LIKE "'.$search.'%" THEN 2
                WHEN items.name LIKE "%'.$search.'%" THEN 3
                WHEN sku LIKE "'.$search.'%" THEN 4
                WHEN sku LIKE "%'.$search.'%" THEN 5
                ELSE 6
                END');
        }
        if($sortBy == 'category') {
            if ($view) {
                $items = $items->get();
                $itemData = $items->toArray();
                $items = GetCustomPagination($itemData, $page, $view);
            } else {
                $items = $items->get();
            }
        }

        if($sortBy != 'quantity_on_hand' && $sortBy != 'category'){
            $items->orderBy($sortBy, $orderBy);
        }
        $stockPref = $stockPreference->preferences->physical ? 'physical_stock' : 'accounting_stock';
        //dd($stockPref);
        if($sortBy == 'sales_unit_price' || $sortBy == 'reorder_level') {
            $items = $view ?
                //$items->orderByRaw("CAST(".$sortBy." AS UNSIGNED), ".$sortBy." ".$orderBy)->paginate($view) :
                $items->orderBy($sortBy, $orderBy)->paginate($view) :
                $items->orderBy($sortBy, $orderBy)->get();
            //$items->orderByRaw("CAST(".$sortBy." AS UNSIGNED), ".$sortBy." ".$orderBy)->get();
            foreach ($items as $item) {
                $item['physical_stock'] = $item['inventory_type'] === 'inventory' ? $item['stocks']->sum('physical_quantity') : null;
                $item['accounting_stock'] = $item['inventory_type'] === 'inventory' ? $item['stocks']->sum('accounting_quantity') : null;
                $item['quantity_on_hand'] = $this->getQuantityonHand($stockPref,$item);
            }
        }else if($sortBy != 'stock' && $sortBy != 'quantity_on_hand' && $sortBy != 'category') {
            $items = $view ?
                $items->orderByRaw("CAST(items.".$sortBy." AS UNSIGNED), items.".$sortBy." ".$orderBy)->paginate($view) :
                //$items->orderBy($sortBy, $orderBy)->paginate($view) :
                //$items->orderBy($sortBy, $orderBy)->get();
                $items->orderByRaw("CAST(".$sortBy." AS UNSIGNED), ".$sortBy." ".$orderBy)->get();
            foreach ($items as $item) {
                $item['physical_stock'] = $item['inventory_type'] === 'inventory' ? $item['stocks']->sum('physical_quantity') : null;
                $item['accounting_stock'] = $item['inventory_type'] === 'inventory' ? $item['stocks']->sum('accounting_quantity') : null;
                $item['quantity_on_hand'] = $this->getQuantityonHand($stockPref,$item);
            }
        }

        if($sortBy == 'stock' || $sortBy == 'quantity_on_hand'){
            if($view){
                $items = $items->get();
                foreach ($items as $key => $item) {
                    $physical_quantity = 0;
                    $accounting_quantity = 0;
                    foreach ($item['stocks'] as  $stock){
                        $physical_quantity = $physical_quantity + $stock['physical_quantity'];
                        $accounting_quantity = $accounting_quantity + $stock['accounting_quantity'];
                    }
                    $items[$key]['physical_stock'] = $item['inventory_type'] === 'inventory' ? $physical_quantity : null;
                    $items[$key]['accounting_stock'] = $item['inventory_type'] === 'inventory' ? $accounting_quantity : null;
                    $item['quantity_on_hand'] = $this->getQuantityonHand($stockPref,$item);
                }
                $itemData = $items->toArray();
                $keys = array_column($itemData, $stockPref);
                ($orderBy == 'desc') ?
                    array_multisort($keys, SORT_DESC, $itemData) :
                    array_multisort($keys, SORT_ASC, $itemData);
                $items = GetCustomPagination($itemData, $page, $view);
            }else {
                $items = $items->get();
                foreach ($items['data'] as $item) {
                    $item['physical_stock'] = $item['inventory_type'] === 'inventory' ? $item['stocks']->sum('physical_quantity') : null;
                    $item['accounting_stock'] = $item['inventory_type'] === 'inventory' ? $item['stocks']->sum('accounting_quantity') : null;
                    $item['quantity_on_hand'] = $this->getQuantityonHand($stockPref,$item);
                }
                $orderBy == 'desc' ? array_values($items->sortByDesc($stockPref)->toArray()) :
                    array_values($items->sortBy($stockPref)->toArray());
            }
        }
        //out of stock count
        $OutOfStock = Item::outOfStockItemIds($stockPreference->preferences);
        $outOfStockCount = $OutOfStock->count;
        //low stock count
        $lowStock =  Item::lowStockItemIds($stockPreference->preferences);
        $lowStockCount = $lowStock->count;
        $tableSetting = with(new TableSettingService())->list('item',$resolution);
        //Filter Preference Code Starts from here
        $filterPreference = with(new FilterPreferenceService())->list('item');
        $showOnboardScreen = Organization::getShowOnboardScreen($org_id, 'item');

//        if($filter != 'all' || $type != 'all' || $status != 'all' || $category_id != 'all'){
//            $clearFilter = true;
//
//        }else{
//            $clearFilter = false;
//        }
        return [
            "stock_preference" => $stockPreference,
            "out_of_stock" => $outOfStockCount,
            "low_stock" => $lowStockCount,
            "base_currency" => $baseCurrency,
            "items" => $items,
//            'clear_filter' => $clearFilter,
            'table_setting' =>$tableSetting,
            'filter_preference' => $filterPreference,
            "images_bucket" => env('AWS_S3_BUCKET'),
            "show_onboard_screen" => $showOnboardScreen
        ];
    }

    private function getQuantityonHand($stockPref,$item){
        if($item['inventory_type'] === 'inventory') {
            if ($stockPref == 'physical_stock') {
                return $qoh = ($item['physical_stock']) ? $item['physical_stock'] : 0;
            } elseif ($item['accounting_stock']) {
                return $qoh = ($item['accounting_stock']) ? $item['accounting_stock'] : 0;
            } else {
                return $qoh = '-';
            }
        }
        else{
            return '-';
        }
    }

    /**
     * Returns the necessary data for item create
     *
     * @return array
     */
    public function getCreateData()
    {
        return $this->getItemFormData();
    }

    /**
     * Store item
     *
     * @param array $data
     * @return mixed
     */
    public function store($data, $import = false)
    {
        $primaryImageIndex = isset($data['primary_index']) ? $data['primary_index'] : null;
        $date = date('Y-m-d H:i:s');

        if(isset($data['sku'])){
            $skuExists = Item::skuExists($data['sku'], request()->get('_current_user')->current_organization_id);
            if($skuExists){
                abort(422, 'SKU already exist.');
            }
        }

        $uploadedImages = [];
        $base64Images = [];
        if(!empty($data['base84Image'])){
            $base64Images = $this->uploadImages($data['base84Image']);
            $uploadedImages = array_merge($uploadedImages,$base64Images);
        }

        if (!empty($data['upload_images'])) {
            $uploadedImages = $this->uploadImagesToS3($data['upload_images'],null,$import);
        }else{
            $primaryImageIndex = null;
        }

        if (!empty($data['images'])) {
            $uploadedImages = array_merge($uploadedImages, $data['images']);
        }

        if ($import) {
            if (isset($data['import_images']))
            {
                $contents = array();
                if(count($data['import_images']) > 0 ){
                    $contents[0] = file_get_contents($data['import_images'][0]);
                    $imageInfo = getimagesize($data['import_images'][0]);
                    if (isset($imageInfo['mime'])) {
                        $ext = explode("/",$imageInfo['mime']);
                        $uploadedImages = $this->uploadImagesToS3($contents,$ext[1],$import);
                    }else{
                        $uploadedImages = [];
                    }
                }else{
                    $uploadedImages = [];
                }
            }else{
                $uploadedImages = [];
            }
        }
        $item_group_id = isset($data['item_group_id']) ? $data['item_group_id'] : null;
//        $item_group = ItemGroup::where('id',$item_group_id)->first();

//        $accountGroupPurchase = AccountGroup::where('type', 'purchase')
//            ->where('organization_id', request()->get('_current_user')->current_organization_id)
//            ->with('accounts')
//            ->orderBy('name', 'asc')
//            ->first();
//
//        $accountGroupSales = AccountGroup::where('type', 'sales')
//            ->where('organization_id', request()->get('_current_user')->current_organization_id)
//            ->with('accounts')
//            ->orderBy('name', 'desc')
//            ->first();
        if(isset($data['tax_type']) && $data['tax_type'] == 'group'){
            $tax_group_id = isset($data['tax_id']) ? $data['tax_id'] : null;
            $tax_id = null;
        }else{
            $tax_group_id = null;
            $tax_id = !empty($data['tax_id']) && $data['tax_id'] != 'null' ? $data['tax_id'] : null;
        };
        $taxPerMeasurement = false;
        if(isset($data['tax_per_measurement']) && $data['tax_per_measurement'] === 'true'){
            $taxPerMeasurement = true;
        }
        DB::beginTransaction();
        $makeData = [
            'name' => $data['name'],
            'sku' => isset($data['sku']) && $data['type'] == 'goods' ? $data['sku'] : null,
            'unit' => isset($data['unit']) && $data['type'] == 'goods' ? str_split($data['unit'],15)[0] : null,
            'upc' => isset($data['upc']) ? $data['upc'] : '',
            'mpn' => isset($data['mpn']) ? $data['mpn'] : '',
            'ean' => isset($data['ean']) ? $data['ean'] : '',
            'isbn' => isset($data['isbn']) ? $data['isbn'] : '',
            'dimensions' => isset($data['dimensions']) ? $data['dimensions'] : '',
            'weight' => isset($data['weight']) ? $data['weight'] : '',
            'type' => strtolower($data['type']),
            'purchase_unit_price' => isset($data['purchase_unit_price']) ? $data['purchase_unit_price'] : 0,
            'purchase_description' => isset($data['purchase_description']) ? $data['purchase_description'] : null,
            'clone_status' => isset($data['clone_status']) ? $data['clone_status'] : 0,
            'sales_unit_price' => isset($data['sales_unit_price']) ? $data['sales_unit_price'] : 0,
            'sales_description' => isset($data['sales_description']) ? $data['sales_description'] : null,
            'manufacturer' => isset($data['manufacturer']) ? $data['manufacturer'] : '',
            'images' => !empty($uploadedImages) ? json_encode($uploadedImages) : null,
            'is_active' => (isset($item_group) && $item_group->is_active == 0) ? 0 : 1,
//            'inventory_type' => $data['type'] == 'service' ? 'noninventory' : $data['inventory_type'],
            'inventory_type' => isset($data['inventory_type']) ? $data['inventory_type'] : 'inventory',
            'purchase_account_id' => $data['purchase_account_id'],
            'sales_account_id' => $data['sales_account_id'],
            'inventory_account_id' => isset($data['inventory_account_id']) ? $data['inventory_account_id'] : null ,
//            'tax_id' => !empty($data['tax_id']) ? $data['tax_id'] : null,
            //Start only for books
//            'tax_id' =>  !empty($data['tax_id']) ? $data['tax_id'] : null,
            'tax_type' =>  !empty($data['tax_type']) ? $data['tax_type'] : null,
            'tax_group_id' => $tax_group_id,
            'tax_id' => $tax_id,
            //End only for books
            //Start only for books or expense
            'platform_type' => config('app.platform_type'),
            //End only for books or expense
            'vendor_id' => isset($data['vendor_id']) ? $data['vendor_id'] : null,
            'created_by' => request()->get('_current_user')->id,
            'organization_id' => request()->get('_current_user')->current_organization_id,
            'description' => isset($data['description']) ? $data['description'] : null,
            'brand' => isset($data['brand']) ? $data['brand'] : '',
            'item_group_id' => (isset($data['item_group_id']) && $data['item_group_id'] > 0) ? $data['item_group_id'] : 0,
            'group_variant' => (isset($data['variant'])) ? $data['variant'] : null,
            'auto_added' => 0,
            'manual_updated' => 0,
            'category_id' => (isset($data['category_id']) && $data['category_id'] != 0 && $data['category_id'] != "null" && $data['category_id'] != "undefined" ) ? $data['category_id'] : null,
            'notes' => isset($data['notes']) ? $data['notes'] : null,
            'tax_per_measurement' => $taxPerMeasurement,
            'pack_quantity' => isset($data['pack_quantity']) ? $data['pack_quantity'] : null,
            'volume_per_piece' => isset($data['volume_per_piece']) ? $data['volume_per_piece'] : null,
            'created_at' => convertTimeToUserZone($date, request()->get('_current_organization')->time_zone),
            'updated_at' => convertTimeToUserZone($date, request()->get('_current_organization')->time_zone)
        ];

        if (isset($data['unit']) && $data['type'] == 'goods') {
            $this->itemUnitService->store(['name' => str_split($data['unit'],15)[0]]);
        }
//        Expense Reason Handel inventory Type from backend
        $data['inventory_type'] = 'inventory';
        if ($data['type'] == 'goods' && $data['inventory_type'] == 'inventory') {
            //$makeData['opening_stock_value'] = collect($data['warehouses'])->sum('opening_stock') == 0 ? 0 : (!empty($data['opening_stock_value']) ? preg_replace('/[^0-9\.]/', '', $data['opening_stock_value']) : 0);
            $makeData['opening_stock_value'] = (!empty($data['opening_stock_value'])) ? (float) preg_replace('/[^0-9\.]/', '', $data['opening_stock_value']) : 0;
            $makeData['reorder_level'] = !empty($data['reorder_level']) ? $data['reorder_level'] : null;
            $item = Item::create($makeData);
            $itemId = $item->id;

            if(isset($primaryImageIndex) && $primaryImageIndex != null){
                $imageData = [
                    'image_path' => $uploadedImages[$primaryImageIndex],
                    'item_id' => $itemId
                ];
                $this->set_primary_image($imageData);
            }
            // for if user set aattachmentslready uploaded image as default 05-01-2024
            if(isset($data['primary_url']) && $data['primary_url'] != null){
                $imageData = [
                    'image_path' => $data['primary_url'],
                    'item_id' => $itemId
                ];
                $this->set_primary_image($imageData);
            }
            $this->upgradeLastSkuRecord($item);
            //return $data['warehouses'] ;
            //Tax Group in Books and Expense
            if(isset($data['tax_type']) && $data['tax_type'] == "group"){
                $organizationId = request()->_current_user->current_organization_id;
                $taxGroupExists = TaxGroupDetails::where('tax_group_id',$data['tax_id']);
                $tax_arr = $taxGroupExists->pluck('tax_id')->toArray();
                $tax_ids_implode = implode(",",$tax_arr);
                foreach($tax_arr as $taxObj){
                    $taxRates[] = Tax::where('id',$taxObj)->pluck('rate')->first();
                }
                $tax_rates_implode = implode(",",$taxRates);

                $makeGroupTax = [
                    'item_id' => $item->id,
                    'group_tax_id' => $data['tax_id'],
                    'extra_taxes' => $tax_ids_implode,
                    'taxes_ratio' => $tax_rates_implode,
                    'organization_id' => request()->get('_current_user')->current_organization_id,
                    'platform_type' => config('app.platform_type'),

                ];
                $itemGroupTax = ItemGroupTax::create($makeGroupTax);
            }
            //Tax Group in Books and Expense

            //commented for books untill track inventory is not handled from frontend
            if (isset($data['warehouses'])) {
                $itemWarehouseTotalQuantity = 0;

                foreach ($data['warehouses'] as $warehouse) {
                    $openingStock = isset($warehouse['opening_stock']) ? (int)$warehouse['opening_stock'] : 0;
                    $itemWarehouseTotalQuantity += $openingStock;
                    $dataWarehouse = array();
                    $dataWarehouse[] = $warehouse;
                    $this->storeInStock($item->id, $dataWarehouse);
                }

                // Now $dataWarehouseTotalQuantity contains the total opening stock
            }
            $stockAvailableForItem = Item::getItemAvailableForSaleStock($item->id,request()->get('_current_user')->current_organization_id);
            //BMS-5522 this event dispatchers is used to restrict activity log entry for updating item while storing an item
            $dispatcher = Item::getEventDispatcher();
            Item::unsetEventDispatcher();
            $item->update(['available_for_sale_stock' => $stockAvailableForItem]);
            Item::setEventDispatcher($dispatcher);

            $itemTotalAmount = $itemWarehouseTotalQuantity * formatNumber($data['opening_stock_value'], 'price');
            $this->handleJournalEntry($itemId, request()->_current_user->current_organization_id, $itemTotalAmount, isset($data['vendor_id']) ? $data['vendor_id'] : null, 'store', $data);
            // code from here should be removed when track inventory is handled from frontend
//            $organizationId = request()->_current_user->current_organization_id;
//            $organization = Organization::where('id',$organizationId)->first();
//            $warehouse = Warehouse::where('id',$organization->primary_warehouse_id)->first();
//            $dataWarehouse = array();
//            $dataWarehouse[] = $warehouse;
//            $this->storeInStock($item->id, $dataWarehouse);
            // code to here should be removed when track inventory is handled from frontend
        }
        else {
            $item = Item::create($makeData);
            $this->upgradeLastSkuRecord($item);
        }

        /*if(!config('constants.SHOW_OLD_ACCOUNTS')) {
            $item->update(['inventory_account_id' => isset($data['inventory_account_id']) ? $data['inventory_account_id'] : null ]);
        }*/

        if(isset($data['item_group_id']) && $data['item_group_id'] > 0 && isset($data['attributes'])){
            foreach($data['attributes'] as $attr){
                $attribute = json_decode($attr, true);
                foreach($attribute['item_attribute_option'] as $opt){
                    if($opt['id'] == $attribute['attributeOptionValue']){
//                        for books
//                        if(isset($opt['type']) && $opt['type'] == 'new_option'){
//                            ItemAttributeOption::create([
//                                'name' => $opt['name'],
//                                'item_attribute_id' => $attribute['id'],
//                                'item_group_id' => $data['item_group_id'],
//                                'organization_id' => request()->get('_current_user')->current_organization_id,
//                            ]);
//                        }
                    }
                }
            }
        }

        if (!empty($data['clone_attachments'])){
            $this->cloneAttachments($data['clone_attachments'], $item->id, 'item', request()->get('_current_user')->id, request()->get('_current_user')->current_organization_id);
        }

        if (!empty($data['attachments'])) {
            $this->uploadAttachments($data['attachments'], $item->id, 'item',null);
        }

        if(isset($data['raw_items']) && !empty($data['raw_items'])){
            if(isset($data['raw_items']) && !empty($data['raw_items'])){
                $this->storeRawItemAssociation($data,$item->id);
            }
        }
        DB::commit();
        $item = $item->load('stocks');
        $item = $item->load('tax');
////        $item = $item->load('attachments');
        return $item;
    }

    /**
     * Product marketing content (name, SKU, price, description, image url)
     * for the frontend to use when sharing a product via WhatsApp. Read-only,
     * makes no external calls.
     *
     * @param $id
     * @return array
     */
    public function getWhatsappShareContent($id)
    {
        $organizationId = request()->get('_current_user')->current_organization_id;
        if (!Item::doesItemExist($id, $organizationId)) {
            abort(404, 'There are no items registered by this id');
        }
        $item = Item::where('id', $id)
            ->where('organization_id', $organizationId)
            ->with('itemPrimaryImage')
            ->first();

        $imageUrl = null;
        $images = $item->images;
        if (!empty($images)) {
            $diskName = GetDiskNameByPlatformTypeById($organizationId);
            if (in_array($diskName, ['s3_books', 's3_ims', 's3_expense', 'public'], true)) {
                try {
                    $imageUrl = Storage::disk($diskName)->url($images[0]);
                } catch (\Throwable $e) {
                    $imageUrl = null;
                }
            }
        }

        return [
            'id' => $item->id,
            'name' => $item->name,
            'sku' => $item->sku,
            'price' => $item->sales_unit_price,
            'description' => $item->description,
            'image_url' => $imageUrl,
        ];
    }

    /**
     * Fetch item info by id
     *
     * @param $id
     * @param $type
     * @return mixed
     */
    public function show($id ,$type = null)
    {
        $organizationId = request()->get('_current_user')->current_organization_id;
        if (!Item::doesItemExist($id, $organizationId)) {
            abort(404, 'There are no items registered by this id');
        }
        $itemInfo = Item::where('id', $id)
            ->where('organization_id', $organizationId);

        $itemInfo = $itemInfo->with([
            'vendor' => function ($query) {
                $query->select(['id', 'display_name', 'contact_type_id']);
            },
            'purchaseAccount' => function ($query) {
                $query->select(['id', 'title']);
            },
            'salesAccount' => function ($query) {
                $query->select(['id', 'title']);
            },
            'inventoryAccount' => function ($query) {
                $query->select(['id', 'title']);
            },
            /*'itemCreatedBy' => function ($query) {
                $query->select(['id', 'name', 'email', 'phone']);
            },*/
            'itemPrimaryImage', 'stocks', 'tax','raw_items'
        ])->first();

//        if(!config('constants.SHOW_OLD_ACCOUNTS')) {
        //checking if item is from ims platform then replace its accounts ids and object according to account Associated with ims and bms accounts
//            if ($itemInfo->platform_type === "ims") {
        $accountIds = ["purchase_account_id" => $itemInfo->purchase_account_id, "sales_account_id" => $itemInfo->sales_account_id];
        foreach ($accountIds as $key => $accountId) {
            $account = Account::where(['id'=>$accountId,'organization_id'=>$organizationId])->whereNull('account_category_id')->first();
            if($account){
                $checkAccount = CheckItemPlatformAndChangeItsAccount($organizationId, $accountId);
                if ($checkAccount) {
                    $accountIds[$key] = $checkAccount['id'];
                }
            }
        }
        if (isset($itemInfo->purchaseAccount)) {
            unset($itemInfo->purchaseAccount);
        }
        if (isset($itemInfo->salesAccount)) {
            unset($itemInfo->salesAccount);
        }
//                if (isset($itemInfo->inventoryAccount)) {
//                    unset($itemInfo->inventoryAccount);
//                }
        $itemInfo->purchase_account_id = $accountIds['purchase_account_id'];
        $purchaseAccount = Account::where('id', $accountIds['purchase_account_id'])->first();
        $itemInfo->purchase_account = $purchaseAccount;

        $itemInfo->sales_account_id = $accountIds['sales_account_id'];
        $salesAccount = Account::where('id', $accountIds['sales_account_id'])->first();
        $itemInfo->sales_account = $salesAccount;

//                $itemInfo->inventory_account_id = $accountIds['inventory_account_id'];
//                $inventoryAccount = Account::where('id', $accountIds['inventory_account_id'])->first();
//                $itemInfo->inventory_account = $inventoryAccount;
//            }
//        }

        $openingStock = 0;
        $accountingStock = 0;
        $physicalStock = 0;
        if($itemInfo->stocks) {
            foreach($itemInfo->stocks as $stock) {
                $openingStock += $stock->opening_quantity;
                $accountingStock += $stock->accounting_quantity;
                $physicalStock += $stock->physical_quantity;
            }
        }
        $saleOrdersExclude = SalesOrder::whereIn('status', ['draft', 'void', 'canceled'])->get();
        $saleOrdersExcludeFinal = array();
        foreach($saleOrdersExclude as $val){
            $saleOrdersExcludeFinal[] = $val->id;
        }
        // get all purchase_order ids(dropshipped and po status is draft)
        $purchaseOrdersDraftDropshipped = PurchaseOrder::where('status', 'draft')->where('type', 'dropship')->get();
        $purchaseOrdersDraftDropshippedFinal = array();
        foreach($purchaseOrdersDraftDropshipped as $val){
            $purchaseOrdersDraftDropshippedFinal[] = $val->id;
        }

        // get all po ids where type is dropshipped and po has fully billed
        $purchaseOrdersInclude = PurchaseOrder::where(["status"=>"issued", "bill_status"=>"billed", "type"=>"dropship"])->get();
        $purchaseOrdersIncludeFinal = array();
        foreach($purchaseOrdersInclude as $val){
            $findDraft = false;
            $billDetails = BillItemDetail::where(["purchase_order_id"=>$val->id, 'organization_id' => $organizationId])
                ->with('bill')->get();
            if(count($billDetails) > 0){
                foreach ($billDetails as $bd){
                    if($bd->bill->getOriginal('status') == 'draft'){
                        $findDraft = true;
                        break;
                    }
                }
            }
            if($findDraft || count($billDetails) == 0){
                continue;
            }
            $purchaseOrdersIncludeFinal[] = $val->id;
        }
        // get all invoices which are not count in item stock
        $invoicesExclude = Invoice::whereIn('status', ['sent', 'paid', 'partially paid', 'canceled'])
            ->where('organization_id', $organizationId)->get();
        $invoicesExcludeFinal = array();
        foreach($invoicesExclude as $val){
            $invoicesExcludeFinal[] = $val->id;
        }

        // item quantity sum from sales_order_item_details where so is in 'draft', 'void', 'canceled' status
        $stockQuantity = SalesOrderItemDetail::where(['item_id' => $id, 'organization_id' => $organizationId])->whereNotIn('sales_order_id', $saleOrdersExcludeFinal)->sum('quantity') ?? 0;
        // item packed sum from sales_order_item_details where so is in 'draft', 'void', 'canceled' status
        $stockPacked = SalesOrderItemDetail::where(['item_id' => $id, 'organization_id' => $organizationId])->whereNotIn('sales_order_id', $saleOrdersExcludeFinal)->sum('packed') ?? 0;
        // item shipped sum from sales_order_item_details where so is in 'draft', 'void', 'canceled' status
        $stockShipped = SalesOrderItemDetail::where(['item_id' => $id, 'organization_id' => $organizationId])->whereNotIn('sales_order_id', $saleOrdersExcludeFinal)->sum('shipped') ?? 0;
        // item dropshipped sum from sales_order_item_details where so is in 'draft', 'void', 'canceled' status
        $stockDropShipped = (int) SalesOrderItemDetail::where(['item_id' => $id, 'organization_id' => $organizationId])->whereNotIn('sales_order_id', $saleOrdersExcludeFinal)->sum('dropshipped') ?? 0;
        // item (draft) dropshipped sum from purchase_order_item_details where po is in 'draft' status
        $draftStockDropShipped = (int) PurchaseOrderItemDetail::where(['item_id' => $id, 'organization_id' => $organizationId])->whereIn('purchase_order_id', $purchaseOrdersDraftDropshippedFinal)->sum('quantity') ?? 0;
        // item dropshipped sum from purchase_order_item_details where po is in has billed fully
        $issueStockDropShipped = (int) PurchaseOrderItemDetail::where(['item_id' => $id, 'organization_id' => $organizationId])->whereIn('purchase_order_id', $purchaseOrdersIncludeFinal)->sum('billed_quantity') ?? 0;
        $stockNotShipped = $stockPacked - $stockShipped;
        if($stockDropShipped > 0){
            $stockDropShipped = $stockDropShipped - $draftStockDropShipped;
        }
        $stockInvoiced = (int) SalesOrderItemDetail::where(['item_id' => $id, 'organization_id' => request()->get('_current_user')->current_organization_id])->whereNotIn('sales_order_id', $saleOrdersExcludeFinal)->sum('invoiced') ?? 0;
//       books only
        $draftStockInvoiced = (int) InvoiceItemDetail::where(['item_id' => $id, 'organization_id' => request()->get('_current_user')->current_organization_id])->whereNotIn('sales_order_id', $saleOrdersExcludeFinal)->whereNotIn('invoice_id', $invoicesExcludeFinal)->sum('quantity') ?? 0;
        //$paidInvoiced = (int) InvoiceItemDetail::where(['item_id' => $id, 'organization_id' => request()->get('_current_user')->current_organization_id])->whereNotIn('sales_order_id', $saleOrdersExcludeFinal)->whereNotIn('invoice_id', $invoicesExcludeFinal)->sum('quantity') ?? 0;
        $stockInvoiced = $stockInvoiced - $draftStockInvoiced;
        $itemInfo->oppeningStock = $openingStock;
        $itemInfo->accountingStock = [
            'stock_on_hand' => $accountingStock + $stockDropShipped - $issueStockDropShipped ?? 0,
            'committed_stock' => ($stockQuantity - $stockInvoiced + ($stockDropShipped - $issueStockDropShipped)) ?? 0,
            'available_sale_stock' => ($accountingStock + ($stockDropShipped - $issueStockDropShipped) - ($stockQuantity - $stockInvoiced)) ?? 0,
            //'quantity' => $stockQuantity,
            //'invoiced' => $stockInvoiced,
        ];
        $itemInfo->physicalStock = [
            'stock_on_hand' => $physicalStock ?? 0,
            'committed_stock' => ($stockQuantity - $stockShipped - $stockDropShipped) ?? 0,
            'available_sale_stock' => ($physicalStock - ($stockQuantity - $stockShipped - $stockDropShipped)) ?? 0,
            //'quantity' => $stockQuantity,
            // 'shipped' => $stockShipped,
        ];
        $itemInfo->itemGroup = null;
        /*        if($itemInfo->item_group_id > 0){
                    $itemInfo->itemGroup = ItemGroup::where(['id'=>$itemInfo->item_group_id,'organization_id'=>request()->get('_current_user')->current_organization_id])
                        ->select('id','name')->first();
                }*/
        $itemInfo->transactionInfo = Item::doesItemHaveOngoingTransactions($id, request()->get('_current_user')->current_organization_id);
        $itemInfo->role_type = 'user';
        $itemInfo->to_be_shipped = Item::toBeShipped($itemInfo->id);
        $itemInfo->to_be_received = Item::toBeReceived($itemInfo->id);
        $itemInfo->base_currency_symbol = Currency::find(request()->get('_current_organization')->base_currency_id)->symbol;
        $itemInfo->available_stock = ($stockPreference = $this->preferenceService->getStockPreference()->preferences->physical) ? $itemInfo->physicalStock['available_sale_stock'] : $itemInfo->accountingStock['available_sale_stock'];
        //this check is applied to prevent getting attachments while cloning an item after instruction by PM
        if($type === 'clone'){
            $itemInfo->attachments = [];
        }else{
            $itemInfo->attachments = Attachment::getAttachments($organizationId,$id,'item');
        }
        return $itemInfo;
    }

    /**
     * Get form data required for item edit
     *
     * @param $itemId
     * @return array
     */
    public function getEditData($itemId, $type='edit')
    {
        $organizationId = request()->get('_current_user')->current_organization_id;
        //this check is applied to prevent getting attachments while cloning an item after instruction by PM
        if($type == 'clone') {
            $item = $this->show($itemId,'clone');
        }else{
            $item = $this->show($itemId);
        }
        // check if item category is exist or not
        if($item->category_id && $item->category_id != 0){
            $category = Category::exists($item->category_id,$organizationId);
            if(!$category){
                $item->category_id = null;
            }
        }else{
            $item->category_id = null;
        }
        if($type == 'clone'){
            $updatedSku=$this->skuGenerate();
            $sku= $updatedSku['sku'];
            return array_merge(
                [
                    'item_details' => $item,
                    'clone_sku' => $sku
                ],
                $this->getItemFormData()
            );
        }else {
            if(config('constants.IMS_DATA_EDIT') == false){
                if($item->platform_type == 'ims'){
                    abort(403,"you cannot update IMS item");
                }
            }
            return array_merge(
                [
                    'item_details' => $item
                ],
                $this->getItemFormData()
            );
        }

    }

    /**
     * Update an item
     *
     * @param $data
     * @param $itemId
     */
    public function update($data, $itemId)
    {
        $primaryImageIndex = isset($data['primary_index']) ? $data['primary_index'] : '';
        $primaryImageUrl = isset($data['primary_url']) ? $data['primary_url'] : '';
        $organizationId = request()->_current_user->current_organization_id;
        $editableItem = Item::where('id', $itemId)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->first();
        $previouseOpeningValue = $editableItem->opening_stock_value;
        $diskName = GetDiskNameByPlatformTypeById($organizationId);
        $editableAttachments = Attachment::where('model','item')->where('subject_id',$itemId)->pluck('attachment')->toArray();
        if (!$editableItem) {
            abort('404', "There are no items registered by this id.");
        }

        $newInventoryType = $data['inventory_type'] == 'inventory' && $data['type'] == 'goods' ?
            'inventory' : 'noninventory';

        if ($newInventoryType != $editableItem->inventory_type &&
            Item::doesItemHaveOngoingTransactions($itemId, request()->get('_current_user')->current_organization_id)) {
            abort(422, "Inventory type cannot be changed for Items having transactions.");
        }

        if(isset($data['sku'])){
            $skuExists = Item::where(['sku' => $data['sku'], 'organization_id' => request()->get('_current_user')->current_organization_id])
                ->where('id', '!=' , $itemId)
                ->where('organization_id', '=' , request()->get('_current_user')->current_organization_id)
                ->first();
            if($skuExists){
                abort(422, 'SKU already exist.');
            }
        }

        $base64Images = [];
        if(!empty($data['base84Image'])){
            $base64Images = $this->uploadImages($data['base84Image']);
        }

        $uploadImages = [];
        if (!empty($data['upload_images'])) {
            $uploadImages = $this->uploadImagesToS3($data['upload_images'],null,false);
        }else{
            $primaryImageIndex = null;
        }

        $uploadedImages = array_merge($uploadImages,$base64Images);

        if (!empty($data['images'])) {
            if (!empty($editableItem->images)) {
                $deletableImages = array_diff($editableItem->images, $data['images']);
                if($editableItem->item_group_id == 0){
                    foreach ($deletableImages as $imageToDelete) {
                        Storage::disk($diskName)->delete($imageToDelete);
                    }
                }
            }
            $uploadedImages = array_merge($uploadedImages, $data['images']);
        }

        if(isset($data['sku'])){
            $skuExists = Item::where(['sku' => $data['sku'], 'organization_id' => request()->get('_current_user')->current_organization_id])
                ->where('id', '!=' , $itemId)
                ->where('organization_id', '=' , request()->get('_current_user')->current_organization_id)
                ->first();
            if($skuExists){
                abort(422, 'SKU already exist.');
            }
        }


        DB::beginTransaction();

        if(isset($data['tax_type']) && $data['tax_type'] == 'group'){
            $tax_group_id = isset($data['tax_id']) ? $data['tax_id'] : null;
            $tax_id = null;
        }else{
            $tax_group_id = null;
            $tax_id = !empty($data['tax_id']) && $data['tax_id'] != 'null' ? $data['tax_id'] : null;
        };

        if(isset($data['category_id']) && $data['category_id'] != "null" && $data['category_id'] != "undefined"   && !empty($data['category_id'])){
            $cat_id = $data['category_id'];
        }else{
            $cat_id = NULL;
        }
        $taxPerMeasurement = false;
        if(isset($data['tax_per_measurement']) && $data['tax_per_measurement'] === 'true'){
            $taxPerMeasurement = true;
        }

        $makeData = [
            'name' => $data['name'],
            'sku' => isset($data['sku']) && $data['type'] == 'goods' ? $data['sku'] : null,
            'unit' => isset($data['unit']) && $data['type'] == 'goods' ? str_split($data['unit'],15)[0] : null,
            'upc' => isset($data['upc']) ? $data['upc'] : '',
            'mpn' => isset($data['mpn']) ? $data['mpn'] : '',
            'ean' => isset($data['ean']) ? $data['ean'] : '',
            'isbn' => isset($data['isbn']) ? $data['isbn'] : '',
            'dimensions' => isset($data['dimensions']) ? $data['dimensions'] : '',
            'weight' => isset($data['weight']) ? $data['weight'] : '',
            'type' => strtolower($data['type']),
            'purchase_unit_price' => $data['purchase_unit_price'],
            'purchase_description' => isset($data['purchase_description']) ? $data['purchase_description'] : null,
            'sales_unit_price' => $data['sales_unit_price'],
            'sales_description' => isset($data['sales_description']) ? $data['sales_description'] : null,
            'manufacturer' => isset($data['manufacturer']) ? $data['manufacturer'] : '',
            'images' => !empty($uploadedImages) ? json_encode($uploadedImages) : null,
            'is_active' => $editableItem->is_active,
//            'inventory_type' => $data['type'] == 'service' ? 'noninventory' : $data['inventory_type'],
            'inventory_type' => isset($data['inventory_type']) ? $data['inventory_type'] : 'inventory',
            'reorder_level' => null,
            'opening_stock_value' => isset($data['opening_stock_value']) ? $data['opening_stock_value'] : null,
            'purchase_account_id' => $data['purchase_account_id'],
            'sales_account_id' => $data['sales_account_id'],
            'tax_type' => isset($data['tax_type']) ? $data['tax_type'] : null,
            'tax_group_id' => $tax_group_id,
            'tax_id' => $tax_id,
            'vendor_id' => isset($data['vendor_id']) ? $data['vendor_id'] : null,
            'created_by' => request()->get('_current_user')->id,
            'organization_id' => request()->get('_current_user')->current_organization_id,
            'description' => isset($data['description']) ? $data['description'] : null,
            'brand' => isset($data['brand']) ? $data['brand'] : '',
            'manual_updated' => 1,
            'category_id' => $cat_id,
            'notes' => isset($data['notes']) ? $data['notes'] : null,
            'tax_per_measurement' => $taxPerMeasurement,
            'pack_quantity' => isset($data['pack_quantity']) ? $data['pack_quantity'] : null,
            'volume_per_piece' => isset($data['volume_per_piece']) ? $data['volume_per_piece'] : null,
        ];

        if (isset($data['unit']) && $data['type'] == 'goods') {
            $this->itemUnitService->store(['name' => str_split($data['unit'],15)[0]]);
        }

        if(isset($primaryImageIndex) && $primaryImageIndex!= null){
            $imageData = [
                'image_path' => $uploadedImages[$primaryImageIndex],
                'item_id' => $itemId
            ];
            $this->set_primary_image($imageData);
        }
        // for if user set already uploaded image as default 05-01-2024
        if(isset($data['primary_url']) && $data['primary_url'] != null){
            $imageData = [
                'image_path' => $data['primary_url'],
                'item_id' => $itemId
            ];
            $this->set_primary_image($imageData);
        }

        if ($data['type'] == 'goods' && $data['inventory_type'] == 'inventory') {
            $makeData['opening_stock_value'] = collect($data['warehouses'])->sum('opening_stock') == 0
                ? 0 : (!empty($data['opening_stock_value']) ? $data['opening_stock_value'] : 0);
            $makeData['reorder_level'] = isset($data['reorder_level']) ? $data['reorder_level'] : null;
            $newWarehouse = array();
            $previousQuantity = 0;
            $itemWarehouseTotalQuantity = 0;
            foreach ($data['warehouses'] as $warehouse) {
                $previousItemStockForWarehouse = Stock::where('item_id', $itemId)
                    ->where('warehouse_id', $warehouse['id'])
                    ->first();
                $openingStock = isset($previousItemStockForWarehouse->opening_quantity) ? (int)$previousItemStockForWarehouse->opening_quantity : 0;
                $previousQuantity += $openingStock;
                if($previousItemStockForWarehouse != null){
                    $newWarehouse[] = $previousItemStockForWarehouse->id;
                    if ($warehouse['opening_stock'] != $previousItemStockForWarehouse->opening_quantity) {
                        $openingStocks = isset($warehouse['opening_stock']) ? (int)$warehouse['opening_stock'] : 0;
                        $itemWarehouseTotalQuantity += $openingStocks;
                        Stock::where('id', $previousItemStockForWarehouse->id)
                            ->update([
                                'opening_quantity' => $warehouse['opening_stock'],
                                'physical_quantity' =>
                                    $previousItemStockForWarehouse->physical_quantity -
                                    $previousItemStockForWarehouse->opening_quantity +
                                    $warehouse['opening_stock'],
                                'accounting_quantity' =>
                                    $previousItemStockForWarehouse->accounting_quantity -
                                    $previousItemStockForWarehouse->opening_quantity +
                                    $warehouse['opening_stock']
                            ]);
                    }else{
                        $openingStocks = isset($warehouse['opening_stock']) ? (int)$warehouse['opening_stock'] : 0;
                        $itemWarehouseTotalQuantity += $openingStocks;
                    }
                }else{
                    $dataWarehouse = array();
                    $dataWarehouse[] = $warehouse;
                    $stock = $this->storeInStock($itemId, $dataWarehouse);
                    $newWarehouse[] = $stock->id;
                }
            }
            $newOpeningStockValue = isset($data['opening_stock_value']) ? formatNumber($data['opening_stock_value'], 'price') : null;
            // dd($previouseOpeningValue, $previousQuantity, $newOpeningStockValue, $itemWarehouseTotalQuantity);
            $addedWarehouseStocks = Stock::where(['item_id'=>$itemId])->get();
            foreach ($addedWarehouseStocks as $existStock){
                if(array_search($existStock->id, $newWarehouse) === false){
                    $existStock->delete();
                }
            }

            $stockQty = Item::getItemAvailableForSaleStock($editableItem->id,request()->get('_current_user')->current_organization_id);
            $dispatcher = Item::getEventDispatcher();
            Item::unsetEventDispatcher();
            $editableItem->update(['available_for_sale_stock' => $stockQty]);
            Item::setEventDispatcher($dispatcher);



//            $stock = $this->show($editableItem->id);
//            $stockQty = ($stock && $stock->physicalStock['available_sale_stock']) ? $stock->physicalStock['available_sale_stock'] : 0;
//            $this->itemStockUpdateEcomChannel->updateItemStockOnWocomFromItemUpdate($editableItem->id,
//                request()->get('_current_user')->current_organization_id,
//                request()->get('_current_user')->id,
//                $stockQty);
//            $this->itemStockUpdateEcomChannel->updateItemStockOnShopifyFromItemUpdate($editableItem->id,
//                request()->get('_current_user')->current_organization_id,
//                request()->get('_current_user')->id,
//                $stockQty);
            $itemTotalAmount = $newOpeningStockValue * $itemWarehouseTotalQuantity;
            // dd($itemTotalAmount, $previouseOpeningValue, $newOpeningStockValue, $previousQuantity, $itemWarehouseTotalQuantity);
            if($previouseOpeningValue != $newOpeningStockValue || $previousQuantity != $itemWarehouseTotalQuantity){
                $this->handleJournalEntry($itemId, request()->_current_user->current_organization_id, $itemTotalAmount, isset($data['vendor_id']) ? $data['vendor_id'] : null, 'update', $data);
            }
        }

        $editableItem->update($makeData);
        if(!config('constants.SHOW_OLD_ACCOUNTS')) {
            $editableItem->update(['inventory_account_id' => isset($data['inventory_account_id']) ? $data['inventory_account_id'] : null ]);
        }
        $this->upgradeLastSkuRecord($editableItem);

        // check if item image is set to be primary image and it is deleted while update item images
        $this->checkItemPrimaryImages($uploadedImages,$itemId,request()->get('_current_user')->current_organization_id);

//        if(!isset($data['prev_attachments']) || !isset($data['attachments'])){
//            foreach ($editableAttachments as $attachmentToBeDelete){
//                Attachment::where('attachment',$attachmentToBeDelete)
//                    ->where('model','item')->where('organization_id',$organizationId)
//                    ->forceDelete('id');
//
//                Storage::disk($diskName)->delete($attachmentToBeDelete);
//            }
//        }
//        if(isset($data['prev_attachments']) && !empty($data['prev_attachments'])){
//            $deletableAttachments = array_diff($editableAttachments, $data['prev_attachments']);
//            if($deletableAttachments != null){
//                foreach ($deletableAttachments as $attachmentToDelete){
//                    Attachment::where('attachment',$attachmentToDelete)
//                        ->where('model','item')->where('organization_id',$organizationId)
//                        ->forceDelete('id');
//
//                    Storage::disk($diskName)->delete($attachmentToDelete);
//                }
//            }
//        }
        if(isset($data['is_attachment_deleted']) && $data['is_attachment_deleted'] == true ){
            if(isset($data['deleted_attachments']) && !empty($data['deleted_attachments'])){
                $this->deleteAttachments($data['deleted_attachments']);
            }
        }

        if (!empty($data['attachments'])) {
            $this->uploadAttachments($data['attachments'], $itemId, 'item', null);
        }
        if (isset($data['raw_items']) && !empty($data['raw_items'])) {
            $rawItems = RawItemsAssociation::where('item_id', $itemId)->get();
            if (count($rawItems) > 0) {
                foreach ($rawItems as $rawItem) {
                    $rawItem->delete();
                }
            }
            $this->storeRawItemAssociation($data, $itemId);
        }
        DB::commit();
    }

    /**
     * Delete an item
     *
     * @param $itemId
     */
    public function destroy($itemId)
    {
        $organizationId = request()->get('_current_user')->current_organization_id;
        $diskName = GetDiskNameByPlatformTypeById($organizationId);
        $item = Item::where('id', $itemId)->where('organization_id', $organizationId)->first();
        if(config('constants.IMS_DATA_EDIT') == false) {
            if ($item->platform_type == 'ims') {
                abort(403, "you cannot Delete IMS item");
            }
        }

        if (!$item) {
            abort(404, "There are no items registered by this id.");
        }
        if (Item::doesItemHaveOngoingTransactions($itemId, $organizationId)) {
            abort(422, "Items having transactions can not be deleted.");
        }
        // $old_item = $item;

        if(Item::doesItemHaveAdjustment($itemId, $organizationId)){
            abort(422, "Items having item adjustments can not be deleted.");
        }

        $attachments = Attachment::where('subject_id', $itemId)->where('model','item')->get();
        if($attachments != null){
            foreach ($attachments as $attachment){
                Storage::disk($diskName)->delete($attachment->attachment);
                $attachment->forceDelete();
            }
        }
        /*$itemAssociation = ItemAssociation::where(['item_id'=>$itemId,'organization_id'=>$organizationId,'status'=>1])->get();
        if(count($itemAssociation) > 0){
            abort(422, "Item is link with market place stores can not be deleted.");
        }*/

        DB::beginTransaction();
        /*        ItemAssociation::where(['item_id'=>$itemId,'organization_id'=>$organizationId])->get()->each(function ($association){
                    $association->delete();
                });*/
        Stock::where('item_id', $itemId)->where('organization_id', $organizationId)->delete();
        $item->delete();
        $this->handleJournalEntry($itemId, request()->_current_user->current_organization_id, null, null, 'delete', null);
        DB::commit();
    }

    /**
     * bulk delete items
     *
     * @param $deletableIds
     * @return array
     */
    public function bulkDestroy($deletableIds)
    {
        $organizationId = request()->get('_current_user')->current_organization_id;
        DB::beginTransaction();
        $count = 0;
        foreach ($deletableIds as $itemId) {
            if (Item::doesItemHaveOngoingTransactions($itemId, $organizationId)) {
                continue;
            }
            if (Item::doesItemHaveAdjustment($itemId, $organizationId)) {
                continue;
            }
            /*  $itemAssociation = ItemAssociation::where(['item_id'=>$itemId,'organization_id'=>$organizationId,'status'=>1])->get();
              if(count($itemAssociation) > 0){
                  continue;
              }*/
            $item = Item::where('id', $itemId)->where('organization_id', $organizationId)->first();
            if(config('constants.IMS_DATA_EDIT') == false) {
                if ($item->platform_type == 'ims') {
                    continue;
                }
            }
            Item::where('id', $itemId)->where('organization_id', $organizationId)->delete();
            Stock::where('item_id', $itemId)->where('organization_id', $organizationId)->delete();
            $this->handleJournalEntry($itemId, request()->_current_user->current_organization_id, null, null, 'delete', null);
            /*ItemAssociation::where(['item_id'=>$itemId,'organization_id'=>$organizationId])->get()->each(function ($association){
                $association->delete();
            });*/
            $count++;
        }
        DB::commit();
        if($count == 0) {
            abort(422, 'Cannot delete items that have ongoing transactions or having item adjustments or items from IMS.');
        }
        if (count($deletableIds) != $count) {
            return ["message" => "Successfully deleted your selected items that have no ongoing transactions. Could not delete the rest."];
        }
        return ["message" => "Successfully deleted all of your selected Items."];
    }

    /**
     * Returns the item form data
     *
     * @return array
     */
    public function adjustmentDetails($id)
    {
        $itemAdjustments = ItemAdjustmentDetail::with('itemAdjustment')
            ->where(['item_id' => $id, 'organization_id'=> request()->get('_current_user')->current_organization_id])
            ->orderBy('created_at','desc')->take(20)->get();

        return $itemAdjustments;
    }

    /**
     * Get transaction history
     *
     * @param $id
     * @param null|string $stockStatus
     * @param null|string $status
     * @return array
     */
    public function transaction($id, $stockStatus = 'estimates', $status = 'all',$view = null, $page = null)
    {
        $organizationId = request()->_current_user->current_organization_id;

        if (!Item::exists($id, $organizationId)) {
            abort(404, 'Item ID not found.');
        }
        $item = Item::find($id);
        $statuses = 0;
        $result = 0;
        $baseCurrency = $this->currencyService->getOrganizationBaseCurrency();
        $salesPerson = CheckUserRole(request()->_current_user);
        switch ($stockStatus) {
            case 'purchase_orders':
                $result = $this->getItemPurchaseOrders($item, $page, $view, $status, $organizationId);
                $statuses=[
                    ['id' => 'all', 'name' => 'All'],
                    ['id' => 'issued', 'name' => 'Issued'],
                    ['id' => 'draft', 'name' => 'Draft'],
                    ['id' => 'cancelled', 'name' => 'Cancelled'],
                    ['id' => 'closed', 'name' => 'Closed']
                ];
                break;
            case 'sales_orders':
                $result = $this->getItemSalesOrders($item, $page, $view, $status, $organizationId, $salesPerson);
                $statuses=[
                    ['id' => 'all', 'name' => 'All'],
                    ['id' => 'void', 'name' => 'Void'],
                    ['id' => 'onhold', 'name' => 'On Hold'],
                    ['id' => 'draft', 'name' => 'Draft'],
                    ['id' => 'cancelled', 'name' => 'Cancelled'],
                    ['id' => 'closed', 'name' => 'Closed'],
                    ['id' => 'confirmed', 'name' => 'Confirmed']
                ];
                break;
            case 'estimates':
                $result = $this->getItemEstimates($item, $page, $view, $status, $organizationId, $salesPerson);
                $statuses=[
                    ['id' => 'all', 'name' => 'All'],
                    ['id' => 'accepted', 'name' => 'Accepted'],
                    ['id' => 'sent', 'name' => 'Sent'],
                    ['id' => 'draft', 'name' => 'Draft'],
                    ['id' => 'rejected', 'name' => 'Rejected'],
                    ['id' => 'closed', 'name' => 'Closed'],
                    ['id' => 'invoiced', 'name' => 'Invoiced'],
                    ['id' => 'expired', 'name' => 'Expired']
                ];
                break;
            case 'invoices':
                $result = $this->getItemInvoice($item, $page, $view, $status, $organizationId, $salesPerson);
                $statuses=[
                    ['id' => 'all', 'name' => 'All'],
                    ['id' => 'paid', 'name' => 'Paid'],
                    ['id' => 'draft', 'name' => 'Draft'],
                    ['id' => 'partially paid', 'name' => 'Partially Paid'],
                    ['id' => 'sent', 'name' => 'Sent'],
                    ['id' => 'void', 'name' => 'Void'],
                    ['id' => 'overdue', 'name' => 'Overdue']
                ];
                break;
            case 'bills':
                $result = $this->getItemBills($item, $page, $view, $status, $organizationId);
                $statuses=[
                    ['id' => 'all', 'name' => 'All'],
                    ['id' => 'paid', 'name' => 'Paid'],
                    ['id' => 'draft', 'name' => 'Draft'],
                    ['id' => 'partially paid', 'name' => 'Partially Paid'],
                    ['id' => 'open', 'name' => 'Open'],
                    ['id' => 'overdue', 'name' => 'Overdue'],
                    ['id' => 'void', 'name' => 'Void']
                ];
                break;
            case 'credit_notes':
                $result = $this->getItemCNs($item, $page, $view, $status, $organizationId);
                //dd($result);
                $statuses=[
                    ['id' => 'all', 'name' => 'All'],
                    ['id' => 'draft', 'name' => 'Draft'],
                    ['id' => 'open', 'name' => 'Open'],
                    ['id' => 'partially applied', 'name' => 'PRTL Applied'],
                    ['id' => 'consumed', 'name' => 'Consumed']
                ];
                break;
            case 'sales_returns':
                $result = $this->getItemSR($item, $page, $view, $status, $organizationId);
                $statuses=[
                    ['id' => 'all', 'name' => 'All'],
                    ['id' => 'draft', 'name' => 'Draft'],
                    ['id' => 'confirmed', 'name' => 'Confirmed'],
                    ['id' => 'receiving', 'name' => 'PRTL Received'],
                    ['id' => 'closed', 'name' => 'Received']
                ];
                break;
        }
        return [
            'transactions' => $result,
            'last_page' => -1,
            'base_currency' => $baseCurrency,
            //'statuses' => $statuses,
        ];
    }

    /**
     * Update item image
     *
     * @param array $data
     * @param integer $id
     * @return mixed array
     */
    public function itemImageUpdate($data, $id)
    {
        $editableItem = Item::find($id);
        // get total count of images
        if(count($editableItem->images) >= 5){
            abort(422,'Only allowed quantity (i.e 5 images) are allowed to be uploaded');
        }
        $organizationId = request()->_current_user->current_organization_id;
        $diskName = GetDiskNameByPlatformTypeById($organizationId);
        $uploadedImages = [];
        if (!empty($data['upload_images'])) {
            $images = $editableItem['images'];
            $uploadedImages = $this->uploadImagesToS3($data['upload_images'],null,false);
            $uploadedImages = array_merge($uploadedImages, $images);
        }

        $base64Images = [];
        if(!empty($data['base84Image'])){
            $base64Images = $this->uploadImages($data['base84Image']);
            $uploadedImages = array_merge($uploadedImages, $base64Images);
        }

        if (!empty($data['images'])) {
            if (!empty($editableItem->images)) {
                $deletableImages = array_diff($editableItem->images, $data['images']);

                foreach ($deletableImages as $imageToDelete) {
                    if (!App::environment('testing')) {
                        Storage::disk($diskName)->delete($imageToDelete);
                    }
                }
            }
            $uploadedImages = array_merge($uploadedImages, $data['images']);
        }
        DB::beginTransaction();
        $editableItem->update([
            'images' => !empty($uploadedImages) ? json_encode($uploadedImages) : null
        ]);
        DB::commit();
        $itemImages = Item::select('images')->where('id', $id)->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->first();
        return $itemImages;
    }

    /**
     * mark single item as either active or inactive depending on status
     *
     * @param $itemId
     * @return mixed
     */
    public function markAsActiveOrInactive($itemId, $status)
    {
        $item = Item::where('id', $itemId)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->first();

        if (!$item) {
            abort(404, "There are no items registered by this id.");
        }

        if($item->is_active == 1 && $status == 'active'){
            abort(400, "Item is Already Active");
        }

        if($item->is_active == 0 && $status == 'inactive'){
            abort(400, "Item is Already Inactive");
        }

        $item->update(['is_active' => $status == 'active' ? 1 : 0]);
        return ['message' => 'Marked as '.$status.'.'];
    }

    /**
     * mark selected items as either active or inactive
     *
     * @param array $item_ids
     * @param string $status
     *
     * @return mixed
     */
    public function bulkMarkAsActiveOrInactive($item_ids, $status)
    {
        $count = 0;
        $totalIMSItems = 0;
        $totalItems = count($item_ids);
        $items = Item::whereIn('id', $item_ids)->where('organization_id', request()->get('_current_user')->current_organization_id)->get();
        $productStatus = ($status == 'inactive') ? 'In-Active' : 'Active';
        $status = ($status == 'inactive') ? 0 : 1;
        foreach($items as $row){
            /*if($row->platform_type == "ims"){
                $totalIMSItems++;
                continue;
            }else*/
            if($row->is_active == $status){
                continue;
            }else{
                $row->update(['is_active' => $status]);
                $count++;
            }
        }
        if($count == 0 && $totalItems == $totalIMSItems) {
            //abort(400, 'Due to lock status of IMS products or product already in '.$productStatus.' status, they can not be updated.');
            abort(400, 'IMS Products can not be Updated.');
        }
        if($count == 0){
            abort(400, 'The already '.$productStatus.' Products can not be Updated.');
        }
        $string = ($status == 1) ? 'activating' : 'inactivating';
        if($count != $totalItems) {
            //return ['message' => 'Operation of '.$string.' selected BMS products is successfully executed. Due to lock status of IMS products or product already in '.$productStatus.' status, they can not be updated.'];
            return ['message' => 'Operation of '.$string.' selected products is successfully executed. Products already in '.$productStatus.' status, they can not be updated.'];
        }
        return ['message' => 'Operation of '.$string.' all selected products is successfully executed.'];
    }

    /**
     * generate sku
     *
     * @return array
     */
    public function skuGenerate()
    {
        $organizationId = request()->get('_current_user')->current_organization_id;
        $userId = request()->get('_current_user')->id;
        $checkOrganizationStatus = GetSharedOrganization($userId, $organizationId );
        /*if($checkOrganizationStatus == true){
            $generatedSku = 'IMS';
        }elseif ($checkOrganizationStatus == false){
            $generatedSku = 'BMS';
        }*/

        //$preference = NumberPreference::where('type', 'sku')->where('organization_id', $organizationId)->first();
        $preference = $this->numberPreferenceService->getSkuPreference();
        if(isset($preference)) {
            $preference->preferences = is_String($preference->preferences) ? json_decode($preference->preferences) : $preference->preferences;
            if (!isset($preference->terms)) {
                $preference->terms = "auto";
            }
        }else{
            $preference = new NumberPreference();
            if($checkOrganizationStatus == true){
                $preference->preferences = (object) array('skuFormat' => 'IMS', 'startFrom' => 100, 'startFromLocked' => 0);
            }elseif ($checkOrganizationStatus == false){
                $preference->preferences = (object) array('skuFormat' => 'BMS', 'startFrom' => 100, 'startFromLocked' => 0);
            }
//             $preference->preferences = (object) array('skuFormat' => 'IMS', 'startFrom' => 100, 'startFromLocked' => 0);
//            $preference->preferences = (object) array('skuFormat' => 'BMS', 'startFrom' => 100, 'startFromLocked' => 0);
            $preference->terms = "auto";
        }
        $generatedSku = $preference->preferences->skuFormat.'-'.Str_random(8);
        $auto_serial = 0;
        $last_serial = 0;
        $lastRecord = LastSkuRecord::where('organization_id', $organizationId)->first();
        if(isset($lastRecord)){
            if(isset($lastRecord->auto_serial) && !empty($lastRecord->auto_serial)){
                $autoSerial = explode("-", $lastRecord->auto_serial);
                if(isset($autoSerial[1]) && is_numeric($autoSerial[1])){
                    $auto_serial = $autoSerial[1] + 1;
                }
            }

            if(isset($lastRecord->last_serial) && !empty($lastRecord->last_serial)){
                $lastSerial = explode("-", $lastRecord->last_serial);
                if(isset($lastSerial[1]) && is_numeric($lastSerial[1])) {
                    $last_serial = $lastSerial[1] + 1;
                }
            }
        }

        $lastEnteredItem = Item::select('id','sku')
            ->where('organization_id', $organizationId)
            ->OrderBy("id", "desc")
            ->first();


        $lastValue = null;
        if(isset($lastEnteredItem)){
            $tempExtractor = explode("-", $lastEnteredItem->sku);
            if(count($tempExtractor) > 2){
                if(is_numeric($tempExtractor[2])){
                    $lastValue = $tempExtractor[2];
                }
            }else if(count($tempExtractor) > 1){
                if(is_numeric($tempExtractor[1])){
                    $lastValue = $tempExtractor[1];
                }
            }else{
                if(is_numeric($tempExtractor[0])){
                    $lastValue = $tempExtractor[0];
                }
            }
        }

        if($preference->terms === "auto"){
            //echo "auto";
            if($lastValue !== null){
                if($auto_serial === 0 && isset($preference->preferences->startFrom)){
                    $generatedSku = $preference->preferences->skuFormat.'-'.$preference->preferences->startFrom;
                }else if($auto_serial !== 0){
                    if($checkOrganizationStatus == true){
                        $generatedSku = $preference->preferences->skuFormat.'-'.$auto_serial;
                    }elseif ($checkOrganizationStatus == false){
                        $generatedSku =$preference->preferences->skuFormat.'-'.$auto_serial;
                    }

                    // $generatedSku = $preference->preferences->skuFormat.'-'.$auto_serial;
//                    $generatedSku ='BMS'.'-'.$auto_serial;
                }else{
                    $generatedSku = $preference->preferences->skuFormat.'-100';
                }
            }else if($auto_serial === 0 && isset($preference->preferences->startFrom)){
                $generatedSku = $preference->preferences->skuFormat.'-'.$preference->preferences->startFrom;
            }else if($auto_serial !== 0){
                $generatedSku = $preference->preferences->skuFormat.'-'.$auto_serial;
            }else{
                $generatedSku = $preference->preferences->skuFormat.'-100';
            }
        }else{
            //echo "manual";
            if($lastValue !== null){
                $generatedSku = $preference->preferences->skuFormat.'-'.($lastValue+1);
            }else{
                $generatedSku = $preference->preferences->skuFormat.'-'.$last_serial;
            }

            if($lastValue !== null){
                if($last_serial === 0 && isset($preference->preferences->startFrom)){
                    $generatedSku = $preference->preferences->skuFormat.'-'.($lastValue+1);
                }else if($last_serial !== 0){
                    $generatedSku = $preference->preferences->skuFormat.'-'.$last_serial;
                }else{
                    $generatedSku = $preference->preferences->skuFormat.'-100';
                }
            }else if($last_serial === 0 && isset($preference->preferences->startFrom)){
                $generatedSku = $preference->preferences->skuFormat.'-'.$preference->preferences->startFrom;
            }else if($last_serial !== 0){
                $generatedSku = $preference->preferences->skuFormat.'-'.$last_serial;
            }else{
                $generatedSku = $preference->preferences->skuFormat.'-100';
            }
        }
        $testSku = $this->checkUniqueSku($generatedSku);
        if($testSku !== false){
            return ['sku' => $generatedSku];
        }else{
            while($generatedSku = $this->newSKU($generatedSku)){
                $tempSku = $this->checkUniqueSku($generatedSku);
                if($tempSku !== false){
                    return ['sku' => $generatedSku];
                }
            }
        }
        //$this->skuGenerate();
    }

    /**
     * set_primary_image
     *
     * @param array $data
     * @return mixed
     */
    public function set_primary_image($data)
    {
        $organizationId = request()->get('_current_user')->current_organization_id;
        if(!ItemPrimaryImage::primaryImageForItemExists($data['item_id'],$organizationId)){
            $primary_image = ItemPrimaryImage::create([
                'image_path' => $data['image_path'],
                'item_id' => $data['item_id'],
                'created_by' => request()->get('_current_user')->id,
                'organization_id' => $organizationId,
                'platform_type' => config('app.platform_type'),
            ]);
        }else{
            $primary_image = ItemPrimaryImage::where('item_id', $data['item_id'])
                ->where('organization_id', $organizationId)->first();
            $primary_image->image_path = $data['image_path'];
            $primary_image->save();
        }
        return $primary_image;
    }

    /**
     * Fetches item list with stock details for required warehouse id
     *
     * @param $warehouseId
     * @param $view
     * @param $page
     * @param $search
     * @param $itemId
     * @return mixed
     */
    public function getItemListWithStockDetails($warehouseId,$view,$page,$search,$itemId)
    {
//        dd($warehouseId,$view,$page,$search,$itemId);
        $organizationId = request()->get('_current_user')->current_organization_id;
        if (!Warehouse::exists($warehouseId, $organizationId)) {
            abort(404, 'Warehouse ID not found.');
        }
        $itemIds = Stock::where('organization_id', $organizationId)->where('warehouse_id', $warehouseId)
            ->pluck('item_id');
        $items = Item::select(DB::raw('(name) As label'),'items.*', 'stocks.id as stock_id', 'stocks.opening_quantity',
            'stocks.physical_quantity', 'stocks.accounting_quantity', 'stocks.warehouse_id')
            ->where('items.organization_id', $organizationId)
            ->whereIn('items.id', $itemIds)
            ->where('items.is_active', 1)
            ->where('items.inventory_type', 'inventory')
            ->join('stocks', 'items.id', '=', 'stocks.item_id')
            ->where('stocks.warehouse_id', $warehouseId)
            ->with(['tax' => function ($query) {
                $query->setEagerLoads([]);
            }])
            ->orderBy('name', 'asc');
        if($search){
            $search = addslashes($search);
            $items = $items->where(function($query) use ($search){
                $query->where('name', 'like', '%' .$search. '%')
                    ->orWhere('sku', 'like', '%' .$search. '%')
                    ->orWhere('upc', 'like', '%' .$search. '%')
                    ->orWhere('mpn', 'like', '%' .$search. '%')
                    ->orWhere('ean', 'like', '%' .$search. '%')
                    ->orWhere('isbn', 'like', '%' .$search. '%');
            })
                ->orderByRaw('CASE
                WHEN name LIKE "'.$search.'%" THEN 1
                WHEN name LIKE "%'.$search.'%" THEN 2
                WHEN sku LIKE "'.$search.'%" THEN 3
                WHEN sku LIKE "%'.$search.'%" THEN 4
                ELSE 5
                END');
        }
        else{
            $items = $items->orderByRaw("CAST(name AS UNSIGNED), name asc");
        }
        if($itemId){
            $items = $items->where('id', $itemId);
        }
        $items =  ($page == -1) ? $items->get() :
            $items->paginate($view);

        return $items;
    }

    public function getItemPurchaseOrders($item, $page, $view, $stockStatus, $organizationId){
        //dd('here');
        $purchaseOrderPreference = $this->preferenceService->getPurchaseOrderPreference()->preferences;
        $result = PurchaseOrder::select('id', 'purchase_order_no', 'status', 'order_date', 'vendor_id',
            'type', 'bill_status', 'receive_status', 'organization_id')
            ->whereHas('purchaseOrderItemDetails', function ($query) use($item,$organizationId) {
                return $query->where(['item_id' => $item->id, 'organization_id' => $organizationId]);
            })->with(['itemTransactionContact', 'purchaseOrderItemDetails'=> function($q) use($item,$organizationId){
                $q->where(['item_id' => $item->id, 'organization_id' => $organizationId]);
            }])->where('organization_id',$organizationId);

        switch ($stockStatus) {
            case 'all':
                break;
            case 'backorder':
            case 'dropship':
                $result->where('type', $stockStatus);
                break;
            case 'not fully received':
                $result->where(function ($query) {
                    $query->whereNull('type');
                    $query->orWhere('type', 'backorder');
                })
                    ->whereNotIn('status', ['draft', 'cancelled'])
                    ->whereRaw("IFNULL(receive_status, '') <> 'received'");

                break;
            case 'issued':
                $result->where('purchase_orders.status', 'issued');
                if ($purchaseOrderPreference->bill && $purchaseOrderPreference->receive) {
                    $result->where(function ($query) {
                        $query->whereRaw("IFNULL(purchase_orders.bill_status, '') <> 'billed'");
                        $query->orWhereRaw("IFNULL(purchase_orders.receive_status, '') <> 'received' AND IFNULL(purchase_orders.type, '') <> 'dropship'");
                    });
                }
                if ($purchaseOrderPreference->bill && !$purchaseOrderPreference->receive) {
                    $result->whereRaw("IFNULL(purchase_orders.bill_status, '') <> 'billed'");
                }
                if ($purchaseOrderPreference->receive && !$purchaseOrderPreference->bill) {
                    $result->whereRaw("IFNULL(purchase_orders.receive_status, '') <> 'received' AND IFNULL(purchase_orders.type, '') <> 'dropship'");
                }
                break;
            case 'partially received':
                $result->where('receive_status', 'partially received');
                break;
            case 'received':
                $result->where('receive_status', 'received');
                break;
            case 'closed':
                if ($purchaseOrderPreference->bill) {
                    $result->where('bill_status', 'billed');
                }
                if ($purchaseOrderPreference->receive) {
                    $result->where(function ($query) {
                        $query->where('receive_status', 'received');
                        $query->orWhereRaw("IFNULL(purchase_orders.type, '') = 'dropship'");
                    });
                }
                break;
            default:
                if ($stockStatus) {
                    $result->where('status', $stockStatus);
                }
        }
        $result = $result->orderBy('created_at', 'desc');
        $result = ($view) ? $result->paginate($view) : $result->get();
        return $result;
    }

    public function getItemSalesOrders($item, $page, $view, $stockStatus, $organizationId, $salesPerson){
        //DB::enableQueryLog();
        $salesOrderPreference = $this->preferenceService->getSalesOrderPreference()->preferences;
        $result = SalesOrder::select('id', 'sales_order_no', 'status', 'order_date', 'display_name', 'customer_id',
            'dropship_status','backorder_status','package_status','invoice_status', 'shipment_status', 'organization_id')
            ->whereHas('salesOrderDetails', function ($query) use($item,$organizationId) {
                return $query->where(['item_id' => $item->id, 'organization_id' => $organizationId]);
            })->with(['salesOrderDetailsForItemTransaction'=> function($q) use($item,$organizationId){
                $q->where(['item_id' => $item->id, 'organization_id' => $organizationId]);
            }])->where('organization_id',$organizationId);

        if($salesPerson){
            $result = $result->where('sales_person_id', request()->_current_user->id);
        }
        switch ($stockStatus) {
            case 'all':
                break;
            case 'confirmed':
                $result->where('sales_orders.status', 'confirmed');
                if ($salesOrderPreference->invoice && $salesOrderPreference->shipment) {
                    $result->where(function ($query) {
                        $query->whereRaw("IFNULL(sales_orders.invoice_status, '') <> 'invoiced'");
                        $query->orWhereRaw("IFNULL(sales_orders.shipment_status, '') <> 'delivered'");
                    });
                }
                if ($salesOrderPreference->invoice && !$salesOrderPreference->shipment) {
                    $result->whereRaw("IFNULL(sales_orders.invoice_status, '') <> 'invoiced'");
                }
                if ($salesOrderPreference->shipment && !$salesOrderPreference->invoice) {
                    $result->whereRaw("IFNULL(sales_orders.shipment_status, '') <> 'delivered'");
                }
                break;
            case 'closed':
                if ($salesOrderPreference->invoice) {
                    $result->where('sales_orders.invoice_status', 'invoiced');
                }
                if ($salesOrderPreference->shipment) {
                    $result->where('sales_orders.shipment_status', 'delivered');
                }
                break;
            default:
                $result->where('sales_orders.status', $stockStatus);
        }
        $result = $result->orderBy('created_at', 'desc');
        $result = ($view) ? $result->paginate($view) : $result->get();
        //dd(DB::getQueryLog());
        return $result;
    }

    public function getItemEstimates($item, $page, $view, $status, $organizationId, $salesPerson){

        $today = convertTimeToUserZone(
            date('Y-m-d H:i:s'),
            request()->get('_current_organization')->time_zone,
            'Y-m-d 00:00:00'
        );
        $preferences  = with(new PreferenceService())->getEstimatePreference();
        $maxEstimateAge = ($preferences['preferences']->maximum_estimate_age) ? $preferences['preferences']->maximum_estimate_age : config('constants.MAXIMUM_ESTIMATE_AGE');
        $estimates = Estimates::whereHas('estimatesDetails', function ($query) use($item,$organizationId) {
            return $query->where(['item_id' => $item->id, 'organization_id' => $organizationId]);
        })->with(['estimatesDetailsForItemTransaction'=> function($q) use($item,$organizationId){
            $q->where(['item_id' => $item->id, 'organization_id' => $organizationId]);
        }])->where('organization_id',$organizationId);

        if($salesPerson){
            $estimates = $estimates->where('sales_person_id', request()->_current_user->id);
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
            default:
                $estimates->where('status', $status);
        }
        $estimates = $estimates->orderBy('created_at', 'desc');
        $estimates = ($view) ? $estimates->paginate($view) : $estimates->get();
        return $estimates;
    }

    public function getItemInvoice($item, $page, $view, $stockStatus, $organizationId, $salesPerson){
        $result = Invoice::select('id', 'invoice_no', 'status', 'invoice_date', 'due_date', 'display_name', 'customer_id', 'organization_id')
            ->whereHas('invoiceDetails', function ($query) use($item,$organizationId) {
                return $query->where(['item_id' => $item->id, 'organization_id' => $organizationId]);
            })->with(['invoiceDetails'=> function($q) use($item,$organizationId){
                $q->where(['item_id' => $item->id, 'organization_id' => $organizationId]);
            }])->where('organization_id',$organizationId);
        if($salesPerson){
            $result = $result->where('sales_person_id', request()->_current_user->id);
        }
        $timeZoneOffset = "+00:01";
        $today = convertTimeToUserZone(date('Y-m-d H:i:s'), request()->get('_current_organization')->time_zone);
        switch ($stockStatus) {
            case 'all':
                break;
            case 'overdue':
                $result->where('due_date', '<', $today)
                    ->whereIn('status', ['sent', 'partially paid']);
                break;
            case 'partially_paid':
            case 'due':
                if($stockStatus == 'due'){
                    $result->whereIn('status', ['sent', 'partially paid']);
                }else{
                    $result->whereIn('status', ['partially paid']);
                }
                $result->where('due_date', '>=', $today);
                break;
            case 'sent':
                $result->where('due_date', '>', $today)->whereIn('status', ['sent']);
                break;
            default:
                if ($stockStatus) {
                    $result->where('status', $stockStatus);
                }
        }

        $result = $result->orderBy('created_at', 'desc');
        $result = ($view) ? $result->paginate($view) : $result->get();
        return $result;
    }

    public function getItemBills($item, $page, $view, $stockStatus, $organizationId){
        $result = Bill::select('id', 'bill_no', 'status', 'bill_date', 'vendor_id', 'organization_id', 'due_date')
            ->whereHas('billItemDetails', function ($query) use($item,$organizationId) {
                return $query->where(['item_id' => $item->id, 'organization_id' => $organizationId]);
            })->with(['itemTransactionContact', 'billItemDetails' => function($q) use($item,$organizationId){
                $q->where(['item_id' => $item->id, 'organization_id' => $organizationId]);
            }])->where('organization_id',$organizationId);
        $today = convertTimeToUserZone(date('Y-m-d H:i:s'), request()->get('_current_organization')->time_zone);
        switch ($stockStatus) {
            case 'all':
                break;
            case 'draft':
            case 'paid':
            case 'void':
                //case 'open':
                $result->where('status', $stockStatus);
                break;
            case 'open':
                $result->where('status', $stockStatus);

                break;
            case 'partially_paid':
            case 'due':
                if($stockStatus == 'partially_paid'){
                    $result->whereNotIn('status', ['open', 'draft', 'void', 'paid']);
                }else{
                    $result->whereNotIn('status', ['draft', 'void', 'paid']);
                }
                $result->where('due_date', '>=', $today);

                break;
            case 'overdue':
                $result->whereNotIn('status', ['draft', 'void', 'paid'])
                    ->where('due_date', '<', $today);
                break;

        }
        $result = $result->orderBy('created_at', 'desc');
        $result = ($view) ? $result->paginate($view) : $result->get();
        return $result;
    }

    public function getItemCNs($item, $page, $view, $stockStatus, $organizationId){
        $result = CreditNotes::select('id', 'credit_note_no', 'status', 'credit_note_date', 'customer_id', 'organization_id')
            ->whereHas('creditNoteDetails', function ($query) use($item,$organizationId) {
                return $query->where(['item_id' => $item->id, 'organization_id' => $organizationId]);
            })->with(['itemTransactionContact','creditNoteDetails' => function($q) use($item,$organizationId){
                $q->where(['item_id' => $item->id, 'organization_id' => $organizationId]);
            }])->where('organization_id',$organizationId);
        switch ($stockStatus) {
            case 'all':
                break;
            case 'open':
                $result->where('status', 'open');
                break;
            case 'closed':
                $result->where('status', 'closed');
                break;
            case 'partially_applied':
                $result->where('status', 'partially applied');
                break;
            case 'consumed':
                $result->where('status', 'consumed');
                break;
            default:
                $result->where('status', $stockStatus);
                break;
        }
        $result = $result->orderBy('id', 'desc');
        //dd($item->id,$organizationId,$filter,$result->toSql());
        $result = ($view) ? $result->paginate($view) : $result->get();
        return $result;
    }

    public function getItemSR($item, $page, $view, $stockStatus, $organizationId){
        $result = SaleReturn::select('id', 'sales_return_no', 'sales_return_status', 'sales_return_date', 'customer_id', 'organization_id')
            ->whereHas('salesReturnDetails', function ($query) use($item,$organizationId) {
                return $query->where(['item_id' => $item->id, 'organization_id' => $organizationId]);
            })->with(['itemTransactionContact','salesReturnDetails' => function($q) use($item,$organizationId){
                $q->where(['item_id' => $item->id, 'organization_id' => $organizationId]);
            }])->where('organization_id',$organizationId);
        switch ($stockStatus) {
            case 'all':
                break;
            case 'draft':
                $result->where('sales_return_status', 'draft');
                break;
            case 'confirmed':
                $result->where('sales_return_status', 'confirmed');
                break;
            case 'closed':
                $result->where('sales_return_status', 'closed');
                break;
            case 'receiving':
                $result->where('sales_return_status', 'receiving');
                break;
            default:
                $result->where('sales_return_status', $stockStatus);
        }
        $result = $result->orderBy('id', 'desc');
        //dd($item->id,$organizationId,$filter,$result->toSql());
        $result = ($view) ? $result->paginate($view) : $result->get();
        return $result;
    }

    /**
     * Returns the item form data
     *
     * @return array
     */
    public function getItemFormData()
    {
        $organizationId = request()->get('_current_user')->current_organization_id;
        $baseCurrency = $this->currencyService->getOrganizationBaseCurrency();
        $expenseAccount = $this->accountService->getExpenseAccount();
        $incomeAccount = $this->accountService->getIncomeAccount();
        $inventoryAccount = $this->accountService->getInventoryAccount();
        $vendorList = Contact::where('contact_type_id', 1)// contact_type_id = 1 refers to vendors
        ->where('organization_id', $organizationId)
            ->get();
        $taxList = $this->taxService->list();
        $warehouseList = $this->warehouseService->listByName();
        $warehouseActiveList = $this->warehouseService->ActiveList();
        $skuPreference = $this->numberPreferenceService->getSkuPreference();
        $category = with(new CategoryService())->listCategory($sortBy = 'name', $orderBy = 'desc', $view = null, $page = null , $stockStatus = 'item');
        $enableTaxPerUnitMeasurement = true;
        $server = env('APP_SERVER');
        if($server && $server === 'live_server'){
            $userId = request()->get('_current_user')->id;
            if(!isset(request()->get('_current_user')->email)){
                $user =  User::where('id', $userId)->first();
                $userEmail = $user->email;
            }
            else{
                $userEmail = request()->get('_current_user')->email;
            }
            $envUSERs = explode(',',config('constants.EDIT_ITEM_UNIT_TAX_USER_EMAIL'));
            $envOrgIDs = explode(',',config('constants.EDIT_ITEM_UNIT_TAX_USER_ORG_ID'));
            $enableTaxPerUnitMeasurement = (in_array($organizationId,$envOrgIDs) && in_array($userEmail,$envUSERs)) ? true : false;
        }
        return [
            'item_units' => $this->itemUnitService->list(),
            'raw_items' => with(new RawItemService())->list()['items'],

            'base_currency' => $baseCurrency,
            'expense_account' => $expenseAccount,
            'income_account' => $incomeAccount,
            'inventory_account' => $inventoryAccount,
            'vendors' => $vendorList,
            'taxes' => $taxList,
            'warehouses' => $warehouseList,
            'ActiveWarehouses' => $warehouseActiveList,
            'sku_prefrence' => $skuPreference,
            'category' => $category,
            'enableTaxPerUnitMeasurement' => $enableTaxPerUnitMeasurement
        ];
    }

    public function upgradeLastSkuRecord(Item $item){
        $organizationId = request()->get('_current_user')->current_organization_id;
        $preference = NumberPreference::where('type', 'sku')->where('organization_id', $organizationId)->first();
        if(isset($preference)) {
            $preference->preferences = json_decode($preference->preferences);
            if (isset($preference->terms) && $preference->terms !== null) {
                $preference->terms = $preference->terms;
            } else {
                $preference->terms = "auto";
            }
        }else{
            $organization = Organization::where("id", $organizationId)->first();
            $organizationNames = explode(" ", $organization->name);
            $orgPrefix = null;
            if(isset($organizationNames[0])){
                $orgPrefix = strtoupper($organizationNames[0][0]);
            }

            if(isset($organizationNames[1]) && $organizationNames[1] != ""){
                $orgPrefix = $orgPrefix.strtoupper($organizationNames[1][0]);
            }
            $preference = new NumberPreference();
            $preference->preferences = (object) array('skuFormat' => $orgPrefix, 'startFrom' => 100, 'startFromLocked' => 0);
            // $preference->preferences = (object) array('skuFormat' => 'IMS', 'startFrom' => 100, 'startFromLocked' => 0);
            $preference->terms = "auto";

            $newPreference = new NumberPreference();
            $newPreference->type = "sku";
            $newPreference->preferences = json_encode($preference->preferences);
            $newPreference->organization_id = $organizationId;
            $newPreference->terms = $preference->terms;
            $newPreference->created_by = request()->get('_current_user')->id;
            $newPreference->save();
        }

        $auto_serial = 0;
        $last_serial = 0;
        $lastRecord = LastSkuRecord::where('organization_id', $organizationId)->first();
        if(isset($lastRecord)){
            if(isset($lastRecord->auto_serial) && !empty($lastRecord->auto_serial)){
                $autoSerial = explode("-", $lastRecord->auto_serial);
                if(isset($autoSerial[1]) && is_numeric($autoSerial[1])){
                    $auto_serial = $autoSerial[1] + 1;
                }
            }

            if(isset($lastRecord->last_serial) && !empty($lastRecord->last_serial)){
                $lastSerial = explode("-", $lastRecord->last_serial);
                if(isset($lastSerial[1]) && is_numeric($lastSerial[1])) {
                    $last_serial = $lastSerial[1] + 1;
                }
            }
        }


        $latestSKU = $this->skuGenerate();

        $lastSku = $this->lastSKU($latestSKU["sku"]);
        $expectedSku = null;
        if($preference->terms === "auto"){
            if($auto_serial === 0 && isset($preference->preferences->startFrom)){
                $expectedSku = $preference->preferences->skuFormat.'-'.$preference->preferences->startFrom;
            }else if($auto_serial !== 0){
                $expectedSku = $preference->preferences->skuFormat.'-'.$auto_serial;
            }else{
                $expectedSku = $preference->preferences->skuFormat.'-100';
            }

            if($auto_serial === 0){
                if(!isset($lastRecord) && $item->sku == $expectedSku){
                    LastSkuRecord::create([
                        'auto_serial' => $item->sku,
                        'last_serial' => "",
                        'organization_id' => $organizationId,
                        'entered_by' => request()->get('_current_user')->id,
                        'platform_type' => config('app.platform_type'),
                    ]);
                }else if(!isset($lastRecord) && $item->sku != $expectedSku){
                    LastSkuRecord::create([
                        'auto_serial' => "",
                        'last_serial' => $item->sku,
                        'organization_id' => $organizationId,
                        'entered_by' => request()->get('_current_user')->id,
                        'platform_type' => config('app.platform_type'),
                    ]);
                }else if(isset($lastRecord) && $item->sku == $lastSku) {
                    $lastRecord->auto_serial = $item->sku;
                    $lastRecord->entered_by = request()->get('_current_user')->id;
                    $lastRecord->save();
                }else{
                    $lastRecord->last_serial = $item->sku;
                    $lastRecord->entered_by = request()->get('_current_user')->id;
                    $lastRecord->save();
                }
            }else{
                if(isset($lastRecord) && $item->sku == $lastSku) {
                    $lastRecord->auto_serial = $item->sku;
                    $lastRecord->entered_by = request()->get('_current_user')->id;
                    $lastRecord->save();
                }else{
                    $lastRecord->last_serial = $item->sku;
                    $lastRecord->entered_by = request()->get('_current_user')->id;
                    $lastRecord->save();
                }
            }
        }else{
            if($last_serial === 0){
                LastSkuRecord::create([
                    'auto_serial' => "",
                    'last_serial' => $item->sku,
                    'organization_id' => $organizationId,
                    'entered_by' => request()->get('_current_user')->id,
                    'platform_type' => config('app.platform_type'),
                ]);
            }else{
                $lastRecord->last_serial = $item->sku;
                $lastRecord->entered_by = request()->get('_current_user')->id;
                $lastRecord->save();
            }
        }
    }

    /**
     * Store item
     *
     * @param array $data
     * @return mixed
     */
    public function storeImport($data, $import = false)
    {
        $date = date('Y-m-d H:i:s');
        if(isset($data['sku'])){
            $skuExists = Item::skuExists($data['sku'], request()->get('_current_user')->current_organization_id);
            if($skuExists){
                abort(422, 'SKU already exist.');
            }
        }

        $uploadedImages = [];
        if (!empty($data['upload_images'])) {
            $uploadedImages = $this->uploadImagesToS3($data['upload_images'],null,$import);
        }

        if (!empty($data['images'])) {
            $uploadedImages = array_merge($uploadedImages, $data['images']);
        }

        if ($import) {
            if (isset($data['import_images']))
            {
                $contents = array();
                if(count($data['import_images']) > 0 ){
                    $contents[0] = file_get_contents($data['import_images'][0]);
                    $imageInfo = getimagesize($data['import_images'][0]);
                    if (isset($imageInfo['mime'])) {
                        $ext = explode("/",$imageInfo['mime']);
                        $uploadedImages = $this->uploadImagesToS3($contents,$ext[1],$import);
                    }else{
                        $uploadedImages = [];
                    }
                }else{
                    $uploadedImages = [];
                }
            }else{
                $uploadedImages = [];
            }
        }
        $taxPerMeasurement = false;
        if(isset($data['tax_per_measurement']) && $data['tax_per_measurement'] === 'true'){
            $taxPerMeasurement = true;
        }

        DB::beginTransaction();

        $makeData = [
            'name' => $data['name'],
            'sku' => isset($data['sku']) && $data['type'] == 'goods' ? $data['sku'] : null,
            'unit' => isset($data['unit']) && $data['type'] == 'goods' ? str_split($data['unit'],15)[0] : null,
            'upc' => isset($data['upc']) ? $data['upc'] : null,
            'mpn' => isset($data['mpn']) ? $data['mpn'] : null,
            'ean' => isset($data['ean']) ? $data['ean'] : null,
            'isbn' => isset($data['isbn']) ? $data['isbn'] : null,
            'dimensions' => isset($data['dimensions']) ? $data['dimensions'] : null,
            'weight' => isset($data['weight']) ? $data['weight'] : null,
            'type' => strtolower($data['type']),
            'purchase_unit_price' => $data['purchase_unit_price'],
            'purchase_description' => isset($data['purchase_description']) ? $data['purchase_description'] : null,
            'clone_status' => isset($data['clone_status']) ? $data['clone_status'] : 0,
            'sales_unit_price' => $data['sales_unit_price'],
            'sales_description' => isset($data['sales_description']) ? $data['sales_description'] : null,
            'manufacturer' => isset($data['manufacturer']) ? $data['manufacturer'] : '',
            'images' => !empty($uploadedImages) ? json_encode($uploadedImages) : null,
            'is_active' => isset($data['is_active'])?$data['is_active'] : 1,
            'inventory_type' => $data['type'] == 'service' ? 'noninventory' : $data['inventory_type'],
            'purchase_account_id' => $data['purchase_account_id'],
            'sales_account_id' => $data['sales_account_id'],
            'tax_id' => !empty($data['tax_id']) ? $data['tax_id'] : null,
            'vendor_id' => isset($data['vendor_id']) ? $data['vendor_id'] : null,
            'created_by' => request()->get('_current_user')->id,
            'organization_id' => request()->get('_current_user')->current_organization_id,
            'description' => isset($data['description']) ? $data['description'] : null,
            'brand' => isset($data['brand']) ? $data['brand'] : null,
            'item_group_id' => 0,
            'auto_added' => 0,
            'manual_updated' => 0,
            'tax_per_measurement' => $taxPerMeasurement,
            'pack_quantity' => isset($data['pack_quantity']) ? $data['pack_quantity'] : null,
            'volume_per_piece' => isset($data['volume_per_piece']) ? $data['volume_per_piece'] : null,
            'created_at' => convertTimeToUserZone($date, request()->get('_current_organization')->time_zone),
            'updated_at' => convertTimeToUserZone($date, request()->get('_current_organization')->time_zone)
        ];

        if (isset($data['unit']) && $data['type'] == 'goods') {
            $this->itemUnitService->store(['name' => str_split($data['unit'],15)[0]]);
        }

        if ($data['type'] == 'goods' && $data['inventory_type'] == 'inventory') {
            //$makeData['opening_stock_value'] = collect($data['warehouses'])->sum('opening_stock') == 0 ? 0 : (!empty($data['opening_stock_value']) ? preg_replace('/[^0-9\.]/', '', $data['opening_stock_value']) : 0);
            $makeData['opening_stock_value'] = (!empty($data['opening_stock_value'])) ? (float) preg_replace('/[^0-9\.]/', '', $data['opening_stock_value']) : 0;
            $makeData['reorder_level'] = !empty($data['reorder_level']) ? $data['reorder_level'] : null;
            //Item::unsetEventDispatcher();
            $item = Item::create($makeData);
            $this->upgradeLastSkuRecord($item);

            $this->activityLogService->store(
                'Item imported',
                'created',
                $item->id,
                'item',
                'Item '.$item->name.' imported',
                'Item');
            //Item::unsetEventDispatcher();
            foreach ($data['warehouses'] as $warehouse) {
                $dataWarehouse = array();
                $dataWarehouse[] = $warehouse;
                $this->storeInStock($item->id, $dataWarehouse);
            }
            $stockAvailableForItem = Item::getItemAvailableForSaleStock($item->id,request()->get('_current_user')->current_organization_id);
            $dispatcher = Item::getEventDispatcher();
            Item::unsetEventDispatcher();
            $item->update(['available_for_sale_stock' => $stockAvailableForItem]);
            Item::setEventDispatcher($dispatcher);
        } else {
            //Item::unsetEventDispatcher();
            $item = Item::create($makeData);
            $this->upgradeLastSkuRecord($item);

            $this->activityLogService->store(
                'Item imported',
                'created',
                $item->id,
                'item',
                'Item '.$item->name.' imported',
                'Item');
            //Item::unsetEventDispatcher();
        }

        DB::commit();
        return $item;
    }

// commented until track inventory is not handled from frontend
    /**
     * Store in stock
     *
     * @param integer $itemId
     * @param array $warehouseArray
     * @return mixed
     */
    public function storeInStock($itemId, $warehouseArray)
    {
        $date = date('Y-m-d H:i:s');
        foreach ($warehouseArray as $warehouse) {
//            $warehouse['id'] = 1;
//            $warehouse['opening_stock'] = 0;
            $stockexist = Stock::where(['item_id'=>$itemId, 'warehouse_id'=>$warehouse['id']])->first();
            if(!$stockexist) {
                $openingStock = !empty($warehouse['opening_stock']) ? $warehouse['opening_stock'] : 0;

                Stock::create([
                    'item_id' => $itemId,
                    'warehouse_id' => $warehouse['id'],
                    'opening_quantity' => $openingStock,
                    'physical_quantity' => $openingStock,
                    'accounting_quantity' => $openingStock,
                    'is_active' => 1,
                    'created_by' => request()->get('_current_user')->id,
                    'organization_id' => request()->get('_current_user')->current_organization_id,
                    'created_at' => convertTimeToUserZone($date, request()->get('_current_organization')->time_zone),
                    'updated_at' => convertTimeToUserZone($date, request()->get('_current_organization')->time_zone),
                    'platform_type' => config('app.platform_type'),
                ]);
                $newStock = Stock::where(["item_id"=>$itemId, "warehouse_id"=>$warehouse['id']])->first();
                return $newStock;
            }else{
                $openingStock = !empty($warehouse['opening_stock']) ? $warehouse['opening_stock'] : 0;

                $stockexist->opening_quantity = $openingStock;
                $stockexist->save();
                return $stockexist;
            }
        }
    }

    public function checkItemPrimaryImages($images,$itemId,$orgId){
        $primaryImage = ItemPrimaryImage::where('item_id', $itemId)
            ->where('organization_id', $orgId)->first();
        if($primaryImage){
            if(!in_array($primaryImage->image_path,$images)){
                $primaryImage->delete();
            }
        }
    }

    public function uploadImages($images){
        $uploadedImages = [];
        $organizationId = request()->_current_user->current_organization_id;
        $diskName = GetDiskNameByPlatformTypeById($organizationId);
        // check if org created_by_plateform_type is ims or books function
        foreach($images as $image){
            $imageInfo = explode(";base64,", $image);
            $imgExt = str_replace('data:image/', '', $imageInfo[0]);
            $image = str_replace(' ', '+', $imageInfo[1]);
            $fileName = preg_replace("/[^a-zA-Z]/", "", Hash::make(str_random(20)));
            $file = base64_decode($image);
            $name = $fileName .'.'. $imgExt;
            //$success = file_put_contents(public_path('images').$name, $file);

            $filePath = 'item-image/' . request()->get('_current_user')->id .
                '/' .
                $fileName.
                '.' .
                $imgExt;
            //Storage::disk('s3')->put($filePath, public_path($name));
            Storage::disk($diskName)->put($filePath,$file);
            //Storage::disk('s3_ims')->put($filePath,$file); // if ims
            $uploadedImages[] = $filePath;
            $filePath = 'item-image/' . request()->get('_current_user')->id .
                '/' .
                $fileName.
                '.' .
                $imgExt;
            //Storage::disk('s3')->put($filePath, public_path($name));
            Storage::disk($diskName)->put($filePath,$file);
            $uploadedImages[] = $filePath;
        }
        return $uploadedImages;
    }

    /**
     * @param $files
     * @return array
     */
    public function uploadImagesToS3($files,$ext = null, $import = false)
    {
        $uploadedImages = [];
        $organizationId = request()->_current_user->current_organization_id;
        $diskName = GetDiskNameByPlatformTypeById($organizationId);
        foreach ($files as $file) {
            if($import){
                $fileName = preg_replace("/[^a-zA-Z]/", "", Hash::make(str_random(20)));
                $filePath = 'item-image/' . request()->get('_current_user')->id .
                    '/' .
                    $fileName.
                    '.' .
                    $ext;
                Storage::disk($diskName)->put($filePath, $file);
            }else{
                $fileName = preg_replace("/[^a-zA-Z]/", "", Hash::make(str_random(20)));
                $filePath = 'item-image/' . request()->get('_current_user')->id .
                    '/' .
                    $fileName.
                    '.' .
                    $file->getClientOriginalExtension();
                Storage::disk($diskName)->put($filePath, file_get_contents($file));
            }
            $uploadedImages[] = $filePath;
        }
        return $uploadedImages;
    }

    /**
     * @param $file
     * @param $subjectId
     * @param $module
     * @param $name
     * @return mixed
     */
    public function uploadAttachments($file, $subjectId, $module, $name){
        $files = [];
        foreach ($file as $key=>$f){
            $files[$key]['file'] = $f;
            $files[$key]['size'] = filesize($f);
            $files[$key]['name'] = $f->getClientOriginalName();
        }
        return $this->attachmentService->store($files, $subjectId, $module, $name);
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

    /**
     * @param $attachmentIds
     * @return mixed
     *
     */
    public function deleteAttachments($attachmentIds)
    {
        return $this->attachmentService->bulkDestroy($attachmentIds);
    }

    public function newSKU($sku){
        $newSku = 0;
        $testSerial = explode("-", $sku);
        if(isset($testSerial[1]) && is_numeric($testSerial[1])){
            $newSku = $testSerial[0]."-".($testSerial[1] + 1);
        }
        return $newSku;
    }

    public function lastSKU($sku){
        $lastSku = 0;
        $testSerial = explode("-", $sku);
        if(isset($testSerial[1]) && is_numeric($testSerial[1])){
            $lastSku = $testSerial[0]."-".($testSerial[1] - 1);
        }
        return $lastSku;
    }

    /**
     * check sku unique
     *
     * @param string $sku
     * @return string
     */
    public function checkUniqueSku($sku)
    {
        $organizationId = request()->get('_current_user')->current_organization_id;
        $item = Item::select('id','sku')
            ->where('organization_id', $organizationId)
            ->where('sku', $sku)
            ->first();
        return empty($item);
        // return empty($item)?'unique':'not unique';
    }

    /**
     * check sku unique
     *
     * @param string $sku
     * @return string
     */
    public function checkSkuIsUnique($sku)
    {
        $organizationId = request()->get('_current_user')->current_organization_id;
        $item = Item::select('id','sku')
            ->where('organization_id', $organizationId)
            ->where('sku', $sku)
            ->first();
        if(!isset($item->id)){
            return false;
        }
    }

    /**
     * update item note
     *
     * @param $data
     * @param $itemId
     */
    public function updateProductNote($data ,$itemId )
    {
        $item = Item::where('id', $itemId)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)->first();
        if (!$item) {
            abort(404, "There are no items registered by this id.");
        }
        if(config('constants.IMS_DATA_EDIT') == false) {
            if ($item->platform_type == 'ims') {
                abort(403, "you cannot update IMS item");
            }
        }
        $item->update(['notes' => $data['notes'] ]);

    }

    /**
     * Bulk Category Assign
     *
     * @param $data
     */
    public function bulkCategoryAssign($data)
    {
        $items = Item::whereIn('id', $data['ids'])->where('organization_id', request()->get('_current_user')->current_organization_id)->get();
        foreach($items as $row){
            if($data['category_id'] == 0 || $data['category_id'] == 'uncategorized'){
                $row->update(['category_id' => null ]);
            }else{
                $row->update(['category_id' => $data['category_id']]);
            }
        }
    }

    public function handleJournalEntry($itemId, $organizationId, $openingBalance, $contactId, $action, $data)
    {
        if(!config('constants.SHOW_OLD_ACCOUNTS')) {
            $accountsModulePermission = CheckChartsOfAccountsmodulePermission($organizationId,'accounts');
            $time_zone = request()->get('_current_organization')->time_zone;
            if($accountsModulePermission == true){
                if($action == 'store'){
                    $journalTrait = $this->ItemStoreJournal($itemId, $organizationId,$openingBalance,$contactId,$time_zone, $data);
                    if($journalTrait != null){
                        if($journalTrait['status'] == false){
                            abort(422,$journalTrait['message']);
                        }
                    }
                }elseif($action == 'update'){
                    $journalTrait = $this->ItemUpdateJournal($itemId, $organizationId, $openingBalance,$contactId, $time_zone, $data);
                    if($journalTrait != null){
                        if($journalTrait['status'] == false){
                            abort(422,$journalTrait['message']);
                        }
                    }
                }elseif($action == 'delete'){
                    $this->ItemDeletejournal($itemId,'item',$organizationId);
                }
            }
        }
    }

    public function storeRawItemAssociation($data, $itemId)
    {
        foreach ($data['raw_items'] as $raw_item) {
            if ($raw_item['raw_item_id'] !== null && $raw_item['quantity'] > 0) {
                $rawItem = RawItem::where(['id' => $raw_item['raw_item_id'],
                    'organization_id' => request()->get('_current_user')->current_organization_id])->first();
                if (!$rawItem) {
                    abort(404, "Raw item not found");
                }
                RawItemsAssociation::create([
                    'item_id' => $itemId,
                    'raw_item_id' => $raw_item['raw_item_id'],
                    'quantity' => $raw_item['quantity'],
                    'created_by' => request()->get('_current_user')->id,
                    'organization_id' => request()->get('_current_user')->current_organization_id,
                    'warehouse_id' => request()->get('_current_organization')->primary_warehouse_id
                ]);
            }
        }
    }
}
