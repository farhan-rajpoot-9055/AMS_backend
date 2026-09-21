<?php

namespace App\Services\Package;

use App\Mail\MailWithPdfAndFiles;
use App\Services\NumberPreferenceService;
use Illuminate\Support\Facades\File;
use App\Models\Attachment;
use App\Models\Contact\ContactPerson;
use App\Models\Organization\Organization;
use App\Models\Package\Package;
use App\Models\Package\Shipment;
use App\Models\Warehouse;
use App\Services\ActivityLogService;
use App\Services\EmailCheckService;
use Illuminate\Support\Facades\DB;
use App\Models\ActivityLog;
use App\Models\SalesOrder\SalesOrderItemDetail;
use App\Models\SalesOrder\SalesOrder;
use App\Models\Package\PackageItemDetail;
use App\Services\SalesOrder\SalesOrderService;
use App\Models\Stock;
use App\Models\Contact\ContactAddress;
use App\Models\Contact\Contact;
use App\Models\Item\Item;
use App\Services\WarehouseService;
use Illuminate\Support\Facades\Mail;
use Seebiz\SummaryFieldsEnhancer\SummaryFieldsEnhancer as SummaryFields;

class PackageService
{
    /**
     * @var package
     */
    private $package;
    private $activityLogService;
    private $checkEmailService;
    private $warehouseService;
    private $salesOrderService;

    /**
     * packageService constractor
     */
    public function __construct()
    {
        $this->package = new Package;
        $this->salesOrderService = new SalesOrderService;
        $this->warehouseService = new WarehouseService;
        $this->activityLogService = new ActivityLogService();
        $this->preferenceService = new NumberPreferenceService;
        /* $this->invoiceTermService = new InvoiceTermService;
         $this->taxService = new TaxService;
         $this->itemService = new ItemService;*/
        $this->checkEmailService = new EmailCheckService();
    }

    /**
     * logs the activity of package
     *
     * @param Package $package
     * @param string $type
     * @param string $description
     *
     */
    public function logActivity(Package $package, $type, $description)
    {
        $title = 'Package ' . $type;
        $subject_id = $package->id;
        $subject = 'package';
        $model_name = "Package";
        $this->activityLogService->store($title,$type,$subject_id,$subject,$description,$model_name);
    }

    public function handlePackageItemDetailUpdating(PackageItemDetail $packageItemDetail)
    {
        $salesOrderItemDetail = SalesOrderItemDetail::where('id', $packageItemDetail['sales_order_item_detail_id'])->first();
        $updatingQuantity = $packageItemDetail['quantity'] - $salesOrderItemDetail->packed;
        $salesOrderItemDetail->update([
            'packed' => $salesOrderItemDetail->packed + $updatingQuantity
        ]);
    }

    public function handlePackageItemDetailCreated(PackageItemDetail $packageItemDetail)
    {
        $salesOrderItemDetail = SalesOrderItemDetail::where('id', $packageItemDetail['sales_order_item_detail_id'])->first();
        $salesOrderItemDetail->update([
            'packed' => $salesOrderItemDetail->packed + $packageItemDetail['quantity']
        ]);
    }

    public function handlePackageItemDetailDeleted(PackageItemDetail $packageItemDetail)
    {
        $salesOrderItemDetail = SalesOrderItemDetail::where('id', $packageItemDetail['sales_order_item_detail_id'])->first();
        $salesOrderItemDetail->update([
            'packed' => $salesOrderItemDetail->packed - $packageItemDetail['quantity']
        ]);
    }

    private function getNextPackageNo($orgId,$pkFormat){
        $packageNo = Package::withTrashed()->where('organization_id', $orgId)->count() + 1;
        $packageNo = str_pad($packageNo, 6, '0', STR_PAD_LEFT);
        return $pkFormat.'-'.$packageNo;
    }

    /**
     * get data for package create
     *
     * @return mixed
     */
    public function getCreateData()
    {
        if (request()->sales_order_id) {
            if (!SalesOrder::where('organization_id', request()->_current_user->current_organization_id)
                ->where('id', request()->sales_order_id)->exists()) {
                abort(422, "Sales order not found.");
            }
            $salesOrder = SalesOrder::select(DB::raw('(sales_order_no) AS label'),'sales_orders.id', 'sales_orders.sales_order_no', 'sales_orders.status',
                'sales_orders.order_date', 'sales_orders.customer_note', 'sales_orders.warehouse_id',
                'sales_orders.customer_id', 'sales_orders.display_name', 'sales_orders.delivery_method_id',
                'sales_orders.currency_id', 'sales_orders.sales_person_id', 'sales_orders.organization_id')
                ->leftJoin('sales_order_item_details', function ($join) {
                    $join->on('sales_orders.id', '=', 'sales_order_item_details.sales_order_id')
                        ->where('sales_order_item_details.organization_id', request()->_current_user->current_organization_id)
                        ->where('sales_order_item_details.deleted_at', null);
                })
                ->whereColumn('sales_order_item_details.quantity', '>', 'sales_order_item_details.packed')
                ->where('sales_orders.organization_id', request()->_current_user->current_organization_id)
                // ->where('sales_orders.status', '!=', 'onhold')
                // ->where('sales_orders.status', '!=', 'void')
                ->where('sales_orders.status', '!=', 'closed')
                ->where('sales_orders.id', request()->sales_order_id)
                ->whereNull('sales_orders.deleted_at')
                ->first();
            if (!$salesOrder) {
                abort(422, "This sales order is not packageable");
            }
            if ($salesOrder->status == 'onhold') {
                abort(422, "Can not create package when sales order is onhold");
            }
            if ($salesOrder->status == 'void') {
                abort(422, "Can not create package when sales order is void");
            }
            $salesItemDetails = SalesOrderItemDetail::
                select(
                    DB::raw('(sales_order_item_details.quantity - sales_order_item_details.packed) AS remaining_quantity'),
                    DB::raw('(sales_order_item_details.item_name) AS label'),
                    'quantity',
                    'warehouse_id',
                    'packed',
                    'item_id',
                    'item_name',
                    'dropshipped',
                    'backordered',
                    'id',
                    'extra_description',
                    'sort_order'
                )
                ->where('sales_order_id', request()->sales_order_id)
                ->where('dropshipped', 0)
                ->whereRaw('quantity > packed ')
                ->with([
                    'items' =>
                        function ($query) {
                            $query->setEagerLoads(['stocks' => function ($query) {
                                $query->setEagerLoads([]);
                                $query->select(['id', 'item_id', 'warehouse_id', 'physical_quantity']);
                            }]);
                            $query->select(['id', 'name', 'sku', 'unit', 'type', 'images']);
                        }, 'tax:id,name,rate,authority'
                ])
                ->orderBy('sales_order_item_details.sort_order', 'asc')
                ->get();
            $salesItemDetails->each(function ($value, $key) {
                return formatNumber($value->remaining_quantity, 'quantity');
            });
            if ( !count($salesItemDetails)) {
                abort(422, "No item left for package for this sales order");
            }
            $salesOrder->sales_order_details = $salesItemDetails;

            /*$packageNo = Package::withTrashed()->where('organization_id', request()->get('_current_user')->current_organization_id)->count() + 1;
            $packageNo = str_pad($packageNo, 6, '0', STR_PAD_LEFT);
            $finalPackageNo = request()->get('_current_organization_prefix_preference')['packages']->pkFormat.'-'.$packageNo;*/
            $finalPackageNo = $this->getNextPackageNo(
                request()->get('_current_user')->current_organization_id,
                with(new NumberPreferenceService())->getPackagePreference()->preferences->pkFormat);
            $list = $this->salesOrderListForPackage();
            return [
                'package_no' => $finalPackageNo,
                'sales_order' => $salesOrder,
                'warehouse_list' => $this->warehouseService->listByName(),
                'sales_order_list' => $list['sales_order_list'],
            ];
        }
        else{
            $list = $this->salesOrderListForPackage();
            return $list;
        }
    }

    /**
     * sales order list for package
     *
     * @return array
     */
    public function salesOrderListForPackage()
    {
        $salesList = SalesOrder::select(
            DB::raw('(sales_orders.sales_order_no) as label'),
            'sales_orders.id',
            'sales_orders.sales_order_no',
            'sales_orders.discount_level',
            'sales_orders.discount_transaction_level',
            'sales_orders.discount_type'
        )
            ->leftJoin('sales_order_item_details', function ($join) {
                $join->on('sales_orders.id', '=', 'sales_order_item_details.sales_order_id')
                    ->where('sales_order_item_details.organization_id', request()->_current_user->current_organization_id)
                    ->where('sales_order_item_details.deleted_at', null);
            })
            ->whereColumn('sales_order_item_details.dropshipped', '!=', 'sales_order_item_details.quantity')
            ->whereColumn('sales_order_item_details.quantity', '>', 'sales_order_item_details.packed')
            ->whereNotIn('sales_orders.status',['onhold', 'void','closed'])
            // ->whereNotIn('sales_orders.id', SalesOrder::lockOrderIds())
            ->where('sales_orders.organization_id', request()->_current_user->current_organization_id)
            ->whereNull('sales_orders.deleted_at')
            ->distinct()
            ->get();

        return ['sales_order_list' => $salesList];
    }

    /**
     * package store
     *
     * @param object $data
     * @return mixed
     */
    public function store($data)
    {
        $organizationId = request()->get('_current_user')->current_organization_id;
        $salesOrder = SalesOrder::find($data['sales_order_id']);
        $preProcessItems = $this->preProcessItems($data, $salesOrder);
        $packageItems = $preProcessItems['packageItems'];
        $totalQuantity = $preProcessItems['totalQuantity'];
        DB::beginTransaction();
        $package = Package::create([
            'sales_order_id' => $data['sales_order_id'],
            'customer_id' => $salesOrder->customer_id,
            'warehouse_id' => $salesOrder->warehouse_id,
            'package_no' => $data['package_no'],
            'package_date' => $data['package_date'],
            'status' => 'not shipped',
            'total_quantity' => $totalQuantity,
            'created_by' => request()->get('_current_user')->id,
            'organization_id' => $organizationId,
            'platform_type' => config('app.platform_type')
        ]);
        if($package){
            $count = Package::where(["package_no" => $package->package_no, "organization_id" => $package->organization_id])->exists();
            if($count){
                $packageNo = $this->getNextPackageNo($organizationId,
                    with(new NumberPreferenceService())->getPackagePreference()->preferences->pkFormat);
                // remove this rule, reason mentioned in https://seebizz.atlassian.net/browse/SIQ-5223
                $package->update(['package_no' => $packageNo]);
                //abort(422, 'Blocked due to some Illegal Operation');
            }
        }
        foreach ($packageItems as $value) {
            PackageItemDetail::create([
                'package_id' => $package->id,
                'sales_order_id' => $data['sales_order_id'],
                'sales_order_item_detail_id' => $value['sales_order_item_detail_id'],
                'item_id' => $value['item_id'],
                'item_name' => $value['item_name'],
                'stock_id' => $value['stock_id'],
                'quantity' => $value['quantity'],
                'extra_description' => $value['extra_description'],
                'sort_order' => isset($value['sort_order']) ? $value['sort_order'] : 0,
                'created_by' => request()->_current_user->id,
                'organization_id' => request()->_current_user->current_organization_id,
                'platform_type' => config('app.platform_type')
            ]);
        }
        // For Books Only
        $this->salesOrderService->handleSalesOrderPackageInvoiceAndShipmentStatus($data['sales_order_id']);
        if ($salesOrder->status == 'draft') {
            $this->salesOrderService->salesOrderConfirmStatusForInvoiceAndPackage($data['sales_order_id']);
        }
        //  with(new SalesOrderService())->salesOrderConfirmStatusForInvoiceAndPackage($data['sales_order_id']);
        DB::commit();
        return $package;
    }

    /**
     * package items preprocess for create and edit
     *
     * @param object $data
     * @param object $salesOrder
     * @return array
     */
    public function preProcessItems($data, $salesOrder)
    {
        $itemUniqueIds = array_unique(array_filter(collect($data['items'])->pluck('id')->toArray()));
        $itemIds = array_unique(array_filter(collect($data['items'])->pluck('id')->toArray()));
        $itemListGroupedByItemId = Item::select('id', 'name', 'inventory_type')->whereIn('id', $itemIds)->get()->groupBy('id')->toArray();
        $stockListGroupByItemId = Stock::whereIn('item_id', $itemUniqueIds)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->where('warehouse_id', $salesOrder->warehouse_id)
            ->get()
            ->groupBy('item_id')
            ->toArray();
        $packageItems = [];
        $totalQuantity = 0;
        foreach ($data['items'] as $value) {
            $temp = [];
            $temp['item_id'] = $value['id'];
            $temp['item_name'] = $itemListGroupedByItemId[$value['id']][0]['name'];
            $temp['quantity'] = $value['quantity'];
            $temp['extra_description'] = $value['extra_description'];
            $temp['sales_order_item_detail_id'] = $value['sales_order_item_detail_id'];
            $temp['package_item_detail_id'] = isset($value['package_item_detail_id']) ? $value['package_item_detail_id'] : null;
            $temp['sort_order'] = isset($value['sort_order']) ? $value['sort_order'] : 0;
            if($itemListGroupedByItemId[$value['id']][0]['inventory_type'] == 'inventory' && isset($stockListGroupByItemId[$value['id']])) {
                $temp['stock_id'] = $stockListGroupByItemId[$value['id']][0]['id'];
            } else {
                $temp['stock_id'] = null;
            }
            $packageItems[] = $temp;
            $totalQuantity += $value['quantity'];
        }
        return [
            'packageItems' => $packageItems,
            'totalQuantity' => $totalQuantity,
        ];
    }

    /**
     * get package details
     *
     * @param integer $id
     * @return mixed
     */
    public function show($id)
    {
        if (!Package::packageExist($id, request()->_current_user->current_organization_id)) {
            abort(404, "Package not found.");
        }
        $package = Package::where('id', $id)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->with([
                'packageDetails' =>
                    function ($query) {
                        $query->setEagerLoads([
                            'item' =>
                                function ($query) {
                                    $query->setEagerLoads([]);
                                    $query->select(['id', 'name', 'sku', 'unit', 'type', 'images']);
                                },

                        ]);
                    }
            ])
            ->first();
        // $salesOrder = SalesOrder::where('id', $package->sales_order_id)->with('sync_order')->first();
        $salesOrder = SalesOrder::where('id', $package->sales_order_id)->first();
        $package = $this->getPackageItemsWarehouseName($package);
        $package->shipment_id = $package->shipment_no = $package->shipment = null;
        $shipment = Shipment::where('package_id',$id)->first();
        if($shipment){
            $package->shipment_id = $shipment->id;
            $package->shipment_no = $shipment->shipment_no;
            $package->shipment = $shipment;
        }
        // $package->attachments = Attachment::where([ 'model' => 'package', 'subject_id' => $id])->get();
        $package->sales_order_no = $salesOrder->sales_order_no;
        $package->customer_name = Contact::where('id', $package->customer_id)->first()->display_name;
        $package->company_name = Contact::where('id', $package->customer_id)->first()->company_name;
        $package->shipping_address = json_decode($salesOrder->shipping_address);
        $package->warehouse_list = $this->warehouseService->listByName();
        return $package;
    }

    /**
     * Package List
     *
     * @param $filter
     * @param $sortBy
     * @param $orderBy
     * @param $page
     * @param $view
     * @param $search
     * @param $start
     * @param $end
     * @param $contactId
     * @return Package[]|\Illuminate\Contracts\Pagination\LengthAwarePaginator|\Illuminate\Database\Eloquent\Builder[]|\Illuminate\Database\Eloquent\Collection
     */
    public function list($filter, $sortBy, $orderBy, $view, $page, $search = null, $start = null, $end = null, $contactId=null)
    {
        $organizationId = request()->_current_user->current_organization_id;
        //$timeZoneOffset = request()->get('_current_organization')->time_zone_offset;
        $userId = request()->get('_current_user')->id;
        $moduleName = 'item';
        // check Modules permissions
        $CheckModulesPermission = CheckModulesPermission( $userId , $organizationId , $moduleName);
        $timeZoneOffset = "+00:01";
        $this->package = Package::select('packages.*', 'sales_orders.sales_order_no', 'contacts.display_name')
            ->leftJoin('sales_orders', 'packages.sales_order_id', '=', 'sales_orders.id')
            ->leftJoin('contacts', 'packages.customer_id', '=', 'contacts.id')
            ->where('sales_orders.deleted_at', null)
            ->where('contacts.deleted_at', null);
            
            if( $CheckModulesPermission['data']->platform_type == config('app.platformtype_name')){ // books 
                 $this->package =  $this->package->WhereJsonContains('packages.platform_type',config('app.platformtype_name')); // books 
               
            }
            elseif($CheckModulesPermission['data']->platform_type == 'ims,books'){
                 $this->package =  $this->package->where(function($query){
                     $query->WhereJsonContains('packages.platform_type', config('app.ims')) // ims 
                         ->orWhereJsonContains('packages.platform_type',config('app.platformtype_name')); // books 
                 });
               
            }
        if($contactId){
            $this->package->where('packages.customer_id', $contactId);
        }
        if($start && $end){
            $this->package->where(DB::raw("CONVERT_TZ(package_date, '+00:00', '$timeZoneOffset')"), '>=',
                date('Y-m-d 00:00:00', strtotime($start)))
                ->where(DB::raw("CONVERT_TZ(package_date, '+00:00', '$timeZoneOffset')"), '<=',
                    date('Y-m-d 23:59:59', strtotime($end)));
        }
        switch ($filter) {
            case 'all':
                break;
            case 'not shipped':
                $this->package->where('packages.status', 'not shipped');
                break;
            case 'shipped':
                $this->package->where('packages.status', 'shipped');
                break;
            case 'required delivery':
                $this->package->whereIn('packages.status', ['shipped','delivered']);
                break;
            default:
                if ($filter) {
                    $this->package->where('packages.status', $filter);
                }
        }
        if($sortBy !== 'display_name' && $sortBy !== 'sales_order_no') {
            if($search && $sortBy == "created_at") {
                $this->package->whereIn('packages.id', Package::searchIds($search));
                $this->package->orderByRaw('CASE
                  WHEN packages.package_no LIKE "'.$search.'%" THEN 1 
                  WHEN packages.package_no LIKE "%'.$search.'%" THEN 2 
                  WHEN sales_orders.sales_order_no LIKE "'.$search.'%" THEN 3 
                  WHEN sales_orders.sales_order_no LIKE "%'.$search.'%" THEN 4 
                  WHEN contacts.display_name LIKE "'.$search.'%" THEN 5
                  WHEN contacts.display_name LIKE "%'.$search.'%" THEN 6
                  ELSE 7 
                  END');
            }else if($search){
                $this->package->whereIn('packages.id', Package::searchIds($search));
            }
            $this->package->where('packages.organization_id', $organizationId);

            $this->package->orderBy('packages.'.$sortBy, $orderBy);

            if ($view) {
                return $this->package->paginate($view);
            }
            return $this->package->get();
        } else {
          if($search) {
            $this->package->whereIn('packages.id', Package::searchIds($search));
            $this->package->orderByRaw('CASE
                  WHEN packages.package_no LIKE "'.$search.'%" THEN 1 
                  WHEN packages.package_no LIKE "%'.$search.'%" THEN 2 
                  WHEN sales_orders.sales_order_no LIKE "'.$search.'%" THEN 3 
                  WHEN sales_orders.sales_order_no LIKE "%'.$search.'%" THEN 4 
                  WHEN contacts.display_name LIKE "'.$search.'%" THEN 5
                  WHEN contacts.display_name LIKE "%'.$search.'%" THEN 6
                  ELSE 7 
                  END');
            $this->package->where('packages.organization_id', $organizationId);
          }else{
            $this->package->where('packages.organization_id', $organizationId);
          }
            $this->package->orderBy($sortBy, $orderBy);
            if ($view) {
              return $this->package->paginate($view);
            }
            return $this->package = $this->package->get();
        }
    }


    /**
     * get package edit data
     *
     * @param integer $id
     * @return mixed
     */
    public function getEditData($id)
    {
        if (!Package::packageExist($id, request()->_current_user->current_organization_id)) {
            abort(422, "Package does not exist.");
        }
        $package = Package::where('id', $id)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->with([
                'packageDetails' => function ($query) {
                        $query->setEagerLoads([
                            'item' =>
                                function ($query) {
                                    $query->setEagerLoads(['stocks' => function ($query) {
                                        $query->setEagerLoads([]);
                                        $query->select(['id', 'item_id', 'warehouse_id', 'physical_quantity']);
                                    }]);
                                    $query->select(['id', 'name', 'sku', 'unit', 'type', 'images']);
                                }
                        ]);
                    },
                'salesOrder' => function ($query) {

                    $query->select(['id', 'sales_order_no', 'customer_id','order_date']);
                }
            ])
            ->first();

        $salesOrder = SalesOrder::select(DB::raw('(sales_order_no) AS label'),'id', 'warehouse_id','sales_order_no','discount_level', 'discount_transaction_level', 'discount_type')
            ->where('id', $package->sales_order_id)->get();
        $salesOrderItemDetailIds = array_unique(array_filter(collect($package->packageDetails)->pluck('sales_order_item_detail_id')->toArray()));
        // $packageItemIds = array_unique(array_filter(collect($package->packageDetails)->pluck('item_id')->toArray()));
        $salesOrderDetails = SalesOrderItemDetail::
            select(
                DB::raw('(sales_order_item_details.quantity - sales_order_item_details.packed) AS remaining_quantity'),
                DB::raw('(sales_order_item_details.item_name) AS label'),
                'quantity',
                'packed',
                'warehouse_id',
                'item_id',
                'item_name',
                'dropshipped',
                'backordered',
                'id'
            )
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->whereIn('id', $salesOrderItemDetailIds)
            ->where('sales_order_id', $package->sales_order_id)
            ->get();
        $salesOrderDetails->each(function ($value, $key) {
            return formatNumber($value->remaining_quantity, 'quantity');
        });

        $leftOverItems = SalesOrderItemDetail::
            select(
                DB::raw('(sales_order_item_details.quantity - sales_order_item_details.packed) AS remaining_quantity'),
                'quantity',
                'packed',
                'warehouse_id',
                'item_id',
                'dropshipped',
                'backordered',
                'id'
            )
            ->whereNotIn('id', $salesOrderItemDetailIds)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->where('sales_order_id', $package->sales_order_id)
            ->whereRaw('quantity > packed ')
            ->with([
                'items' =>
                    function ($query) {
                        $query->setEagerLoads(['stocks' => function ($query) {
                            $query->setEagerLoads([]);
                            $query->select(['id', 'item_id', 'warehouse_id', 'physical_quantity']);
                        }]);
                        $query->select(['id', 'name', 'sku', 'unit', 'type', 'images']);
                    }
            ])
            ->get();
        $leftOverItems->each(function ($value, $key) {
            return formatNumber($value->remaining_quantity, 'quantity');
        });
        $package->sales_order = $salesOrder[0];
        $list = $salesOrder;
        return [
            'package' => $package,
            'left_over_items' => $leftOverItems,
            'sales_order_item_details' => $salesOrderDetails,
            'warehouse_list' => $this->warehouseService->listByName(),
            'sales_order_list' => $list,
        ];
    }

    /**
     * package update
     *
     * @param object $data
     * @param integer $id
     * @return mixed
     */
    public function update($data, $id)
    {
        $package = Package::where('id', $id)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->first();
        if (!$package) {
            abort(422, "Package does not exist.");
        }

        if ($package->status != 'not shipped') {
            abort(422, 'Sorry you can not edit an package which is in progress.');
        }
        $organizationId = request()->get('_current_user')->current_organization_id;
        $salesOrder = SalesOrder::find($data['sales_order_id']);
        $preProcessItems = $this->preProcessItems($data, $salesOrder);
        $packageItems = $preProcessItems['packageItems'];
        $totalQuantity = $preProcessItems['totalQuantity'];
        // $package = Package::where('organization_id', $organizationId)->find($id);
        DB::beginTransaction();
        $package = Package::find($id)->update([
            'sales_order_id' => $data['sales_order_id'],
            'customer_id' => $salesOrder->customer_id,
            'package_no' => $data['package_no'],
            'package_date' => $data['package_date'],
            'status' => 'not shipped',
            'total_quantity' => $totalQuantity,
            'created_by' => request()->get('_current_user')->id,
            'organization_id' => $organizationId
        ]);
        $currentPackageItemDetailId = array_unique(array_filter(collect($data['items'])->pluck('package_item_detail_id')->toArray()));
        $previousPackageItemDetailId = PackageItemDetail::where('package_id', $id)->pluck('id')->toArray();
        $deleteableIds = array_diff($previousPackageItemDetailId, $currentPackageItemDetailId);
        // PackageItemDetail::where('package_id', $id)->get()->each(function ($packageItem) {
        //     $packageItem->forceDelete();
        // });
        foreach ($packageItems as $value) {
            if (isset($value['package_item_detail_id']))
            {
                PackageItemDetail::where('id', $value['package_item_detail_id'])->first()->update([
                    'package_id' => $id,
                    'sales_order_id' => $data['sales_order_id'],
                    'sales_order_item_detail_id' => $value['sales_order_item_detail_id'],
                    'item_id' => $value['item_id'],
                    'item_name' => $value['item_name'],
                    'stock_id' => $value['stock_id'],
                    'quantity' => $value['quantity'],
                    'extra_description' => $value['extra_description'],
                    'created_by' => request()->_current_user->id,
                    'organization_id' => request()->_current_user->current_organization_id,
                    'sort_order' => isset($value['sort_order']) ? $value['sort_order'] : 0,
                ]);
                continue;
            }
            PackageItemDetail::create([
                'package_id' => $id,
                'sales_order_id' => $data['sales_order_id'],
                'sales_order_item_detail_id' => $value['sales_order_item_detail_id'],
                'item_id' => $value['item_id'],
                'item_name' => $value['item_name'],
                'stock_id' => $value['stock_id'],
                'quantity' => $value['quantity'],
                'extra_description' => $value['extra_description'],
                'created_by' => request()->_current_user->id,
                'organization_id' => request()->_current_user->current_organization_id,
                'sort_order' => isset($value['sort_order']) ? $value['sort_order'] : 0,
                'platform_type' => config('app.platform_type')
            ]);
        }
        PackageItemDetail::whereIn('id', $deleteableIds)->get()->each(function ($packageItem) {
            $packageItem->delete();
        });
        $this->salesOrderService->handleSalesOrderPackageInvoiceAndShipmentStatus($data['sales_order_id']);
        //For Books Only
         with(new SalesOrderService())->salesOrderConfirmStatusForInvoiceAndPackage($data['sales_order_id']);
        DB::commit();
        return $package;
    }

    /**
     * PDF
     *
     * @param integer $packageId
     * @param string $type
     * @return mixed
     */
    public function pdf($packageId, $type)
    {
        $package = Package::where('id', $packageId)
            ->with([
                'packageDetails' => function ($query) {
                    $query->setEagerLoads([
                        'item' => function ($query) {
                            $query->select(['id', 'name', 'unit', 'sku'])
                                ->setEagerLoads([]);
                        },
                    ]);
                },
                'organization' => function ($query) {
                    $query->setEagerLoads([
                        'country' => function ($query) {
                        }]);
                },
                'salesorder' => function ($query) {
                    $query->select('id', 'sales_order_no', 'customer_id', 'billing_address_id', 'billing_address', 'shipping_address_id', 'shipping_address')
                        ->setEagerLoads([
                        'contact' => function ($query) {
                            $query->select(['id', 'display_name', 'company_name', 'work_phone', 'work_phone_secondary', 'mobile', 'mobile_secondary'])
                                ->setEagerLoads([]);
                        }/*,
                        'billingAddress' => function () {
                        },
                        'shippingAddress' => function () {
                        }*/
                    ]);
                },
            ])
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();

        if (!$package) {
            abort(422, 'Package ID not found');
        };
        $package = $this->getPackageItemsWarehouseName($package);
        $shipment = Shipment::where('package_id',$packageId)->first();
        if($shipment){
            $package->shipment_id = $shipment->id;
            $package->shipment_no = $shipment->shipment_no;
        }
        if($type == 'pdf'){
            return \PDF::loadView('new-pdf.package-pdf', [
                'package' => $package->toArray(),
            ])->download($package['package_no']);
        } else {
            return [
                'body' => view('new-pdf.package-pdf')
                    ->with(['package' => $package->toArray()])->render()
            ];
        }
    }
    /**
     * PDF generate and store
     *
     * @param integer $packageId
     * @return mixed
     */
    public function pdfMobile($packageId)
    {
//        run php artisan storage:link (edited)
        $package = Package::where('id', $packageId)
            ->with([
                'packageDetails' => function ($query) {
                    $query->setEagerLoads([
                        'item' => function ($query) {
                            $query->select(['id', 'name', 'unit', 'sku'])
                                ->setEagerLoads([]);
                        },
                    ]);
                },
                'organization' => function ($query) {
                    $query->setEagerLoads([
                        'country' => function ($query) {
                        }]);
                },
                'salesorder' => function ($query) {
                    $query->select('id', 'sales_order_no', 'customer_id', 'billing_address_id', 'billing_address', 'shipping_address_id', 'shipping_address')
                        ->setEagerLoads([
                            'contact' => function ($query) {
                                $query->select(['id', 'display_name', 'company_name', 'work_phone', 'work_phone_secondary', 'mobile', 'mobile_secondary'])
                                    ->setEagerLoads([]);
                            }/*,
                        'billingAddress' => function () {
                        },
                        'shippingAddress' => function () {
                        }*/
                        ]);
                },
            ])
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();

        if (!$package) {
            abort(422, 'Package ID not found');
        };
        $package = $this->getPackageItemsWarehouseName($package);
        $shipment = Shipment::where('package_id',$packageId)->first();
        if($shipment){
            $package->shipment_id = $shipment->id;
            $package->shipment_no = $shipment->shipment_no;
        }

        $pdf = \PDF::loadView('new-pdf.package-pdf', [
                'package' => $package->toArray(),
            ]);

        $img_name = imagickConversion($pdf,$package['package_no']);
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
        $package = Package::where('id', $id)
            ->with([
                'packageDetails' => function ($query) {
                    $query->setEagerLoads([
                        'item' => function ($query) {
                            $query->select(['id', 'name', 'unit', 'sku'])
                                ->setEagerLoads([]);
                        },
                    ]);
                },
                'organization' => function ($query) {
                    $query->setEagerLoads([
                        'country' => function ($query) {
                        }]);
                },
                'salesorder' => function ($query) {
                    $query->select('id', 'sales_order_no', 'customer_id', 'billing_address_id', 'billing_address', 'shipping_address_id', 'shipping_address')
                        ->setEagerLoads([
                            'contact' => function ($query) {
                                $query->select(['id', 'display_name', 'company_name', 'work_phone', 'work_phone_secondary', 'mobile', 'mobile_secondary'])
                                    ->setEagerLoads([]);
                            }/*,
                        'billingAddress' => function () {
                        },
                        'shippingAddress' => function () {
                        }*/
                        ]);
                },
            ])
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();

        if (!$package) {
            abort(422, 'Package ID not found');
        };

        $user_id = request()->_current_user->id;
        $date = $folderdate;

        $printFolderName =$package['package_no'].'_'.$user_id."_".$date ;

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
     * Print
     *
     * @param integer $pkgId
     * @return mixed
     */
    public function print($pkgId)
    {
        $package = Package::where('id', $pkgId)
            ->with([
                'packageDetails' => function ($query) {
                    $query->setEagerLoads([
                        'item' => function ($query) {
                            $query->select(['id', 'name', 'unit', 'sku'])
                                ->setEagerLoads([]);
                        },
                    ]);
                },
                'organization' => function ($query) {
                    $query->setEagerLoads([
                        'country' => function ($query) {
                        }]);
                },
                'salesorder' => function ($query) {
                  $query->select('id', 'sales_order_no', 'customer_id', 'billing_address_id', 'billing_address', 'shipping_address_id', 'shipping_address')
                        ->setEagerLoads([
                            'contact' => function ($query) {
                                $query->select(['id', 'display_name', 'company_name', 'work_phone', 'work_phone_secondary', 'mobile', 'mobile_secondary'])
                                    ->setEagerLoads([]);
                            }/*,
                            'billingAddress' => function () {
                            },
                            'shippingAddress' => function () {
                            }*/
                        ]);
                },
            ])
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();

        if (!$package) {
            abort(422, 'Package ID not found');
        };
        $package = $this->getPackageItemsWarehouseName($package);
        return [
            'body' => view('pdf.package-pdf')
                ->with(['package' => $package->toArray()])->render()
        ];
    }

    /**
     * package delete
     *
     * @param integer $id
     */
    public function destroy($id)
    {
        $this->package = Package::where('id', $id)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->first();
        if (!$this->package) {
            abort(422, "Package does not exist.");
        }
        // if($this->package->salesOrder->sync_order){
        //     abort(422, "Package is created from ecom channel. Package cannot be deleted.");
        // }
        
        if ($this->package->status == 'not shipped') {
            DB::beginTransaction();
            PackageItemDetail::where('package_id', $id)->get()->each(function ($packageItem) {
                $packageItem->delete();
            });
            Package::find($this->package->id)->delete();
            $this->salesOrderService->handleSalesOrderPackageInvoiceAndShipmentStatus($this->package->sales_order_id);
            DB::commit();
        }
        if ($this->package->status != 'not shipped') {
            abort(422, "Only not shipped package can be deleted.");
        }
    }

    /**
     * @param $data
     * @return array
     *
     */
    public function bulkDestroy($data)
    {
        $count = 0;
        DB::beginTransaction();
        foreach ($data['ids'] as $id) {
            $this->package = Package::where('id', $id)
                ->where('organization_id', request()->get('_current_user')->current_organization_id)
                ->with([
                    'salesOrder' => function ($query) {
                        $query->select(['id', 'sales_order_no', 'customer_id']);
                    }
                ])
                ->first();
            if($this->package->salesOrder->sync_order){
                continue;
            }
            if($this->package && $this->package->status == 'not shipped') {
                PackageItemDetail::where('package_id', $id)->get()->each(function ($packageItem) {
                    $packageItem->delete();
                });
                $this->salesOrderService->handleSalesOrderPackageInvoiceAndShipmentStatus($this->package->sales_order_id);
                $this->package->delete();
                $count++;
            }
        }
        DB::commit();
        if($count == 0) {
            abort(400,'Cannot delete packages that are already shipped or delivered.');
        }
        if($count != count($data['ids'])) {
            return ['message' => 'Successfully deleted your selected Packages that are not shipped yet. Could not delete the rest.'];
        }
        return ['message' => 'Successfully deleted all of your selected Packages.'];
    }

    /**
     * Ready mail
     *
     * @param integer $packageId
     * @return array
     * @throws \Throwable
     */
    public function readyMail($packageId)
    {
        $package = Package::where('id', $packageId)
            ->with([
                'customer' => function ($query) {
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

        if (!$package) {
            abort(422, 'Package ID not found');
        };

        $package->customer->currency = $package->customer->currency_id > 0 ?
            $package->customer->currency->symbol : $package->organization->getCurrency->symbol;

        $contactPersons = ContactPerson::select('id', 'salutation', 'first_name', 'last_name', 'email')->whereNotNull('email')
            ->where('email','!=','')->where('contact_id', $package->customer->id)->get();
        if($package->customer->email){
            $contactPersons[] = ['id'=>0,'email'=>$package->customer->email];
        }
        $contactPersons = $contactPersons->toArray();
        $keys = array_column($contactPersons, 'id');
        array_multisort($keys, SORT_ASC, $contactPersons);
        return [
            'email' => $package->customer->email,
            'subject' => 'Package ' . $package->package_no . ' from ' . $package->organization->name,
            'body' => view('emails.packageEmailTemplate')
                ->with(['package' => $package])->render(),
            'defaultFileName' => 'Package - ' . $package->package_no,
            'contact_persons' => $contactPersons
        ];
    }

    /**
     * Send mail
     *
     * @param integer $packageId
     * @param string $emails
     * @param null|string $subject
     * @param null|string $body
     * @param null|array $cc
     * @param null|array $files
     * @return string
     */
    public function sendMail($packageId, $emails, $subject = null, $body = null, $cc = null, $files = null, $defaultFileStatus)
    {
        $package = Package::where('id', $packageId)
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();

        /*if ($package->status == 'draft') {
            $package->status = 'confirmed';
            $package->save();
        }*/
        $pdfFile = null;
        $pdfFileName = null;
        if($defaultFileStatus) {
            $pdfFile = $this->pdf($packageId, 'pdf');
            $pdfFileName = 'Package - ' . $package->package_no;
        }

        $organization = Organization::where('id', request()->_current_user->current_organization_id)->first();
        $allEmails = explode(",",$emails);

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
        return 'Sent';
    }

    public function getPackageItemsWarehouseName($item){
        foreach($item->packageDetails as $pkg){
            $salesOrderDetails = SalesOrderItemDetail::where(['sales_order_id' => $item->sales_order_id, 'item_id' => $pkg->item_id, 'id' => $pkg->sales_order_item_detail_id])->first();
            $pkg->warehouse_name = ($salesOrderDetails->warehouse_id) ?
             Warehouse::where('id',$salesOrderDetails->warehouse_id)->first()->name : 'Untrack Item';
        }
        return $item;
    }
}
