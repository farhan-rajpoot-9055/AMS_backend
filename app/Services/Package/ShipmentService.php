<?php
namespace App\Services\Package;

use App\Mail\MailWithPdfAndFiles;
use App\Models\Contact\ContactPerson;
use App\Models\DeliveryMethod;
use App\Models\Item\Item;
use App\Models\Package\Shipment;
use App\Models\Package\Package;
use App\Models\SalesReturn\SaleReturn;
use App\Services\ActivityLogService;
use App\Services\EmailCheckService;
use App\Services\NumberPreferenceService;
use App\Services\Stock\StockService;
use Illuminate\Support\Facades\DB;
use App\Models\ActivityLog;
use App\Models\Stock;
use App\Models\SalesOrder\SalesOrderItemDetail;
use App\Models\SalesOrder\SalesOrder;
use App\Models\Organization\Organization;
use App\Models\Currency\Currency;
use App\Services\SalesOrder\SalesOrderService;
use Illuminate\Support\Facades\Mail;
use Seebiz\SummaryFieldsEnhancer\SummaryFieldsEnhancer as SummaryFields;

class ShipmentService
{
    private $activityLogService;
    private $salesOrderService;
    private $checkEmailService;

    public function __construct()
    {
        $this->salesOrderService = new SalesOrderService;
        $this->activityLogService = new ActivityLogService();
        $this->checkEmailService = new EmailCheckService();
    }
    /**
     * get shipment create data
     *
     * @return string
     */

    /**
     * logs the activity of shipment
     *
     * @param Shipment $shipment
     * @param string $type
     * @param string $description
     *
     */
    public function logActivity(Shipment $shipment, $type, $description)
    {
        if(isset(request()->_current_user->current_organization_id)){
            $orgId = request()->_current_user->current_organization_id;
        }else{
            $orgId = $shipment->organization_id;
        }
        $package = Package::where('organization_id', $orgId)
                            ->where('id', $shipment->package_id)
                            ->first();

        $title = "Shipment " . $type;
        $subject_id = $shipment->id;
        $subject = 'Shipment';
        $model_name = "Shipment";
        $model_key = $package->customer_id;
        $this->activityLogService->store($title,$type,$subject_id,$subject,$description,$model_name,$model_key);
    }

    /**
     * handle shipment create
     *
     * @param Shipment $shipment
     *
     */
    public function handleShipmentCreated(Shipment $shipment)
    {
        if(isset(request()->_current_user->current_organization_id)){
            $orgId = request()->_current_user->current_organization_id;
        }else{
            $orgId = $shipment->organization_id;
        }
        $package = Package::where('organization_id', $orgId)->where('id', $shipment->package_id)
            ->with([
                'packageDetails' =>
                function ($query) {
                    $query->setEagerLoads([
                        'item' =>
                        function ($query) {
                            $query->setEagerLoads([]);
                        }
                    ]);
                }
            ])->first();
        $package->update(
            [
                'status' => 'shipped',
            ]
        );
        $packageArray = $package->toArray();
        foreach ($packageArray['package_details'] as $value) {
            if($value['item']['inventory_type'] == 'inventory')
            {
                $saleOrderItemDetail = SalesOrderItemDetail::where(['sales_order_id'=>$value['sales_order_id'], 'id'=>$value['sales_order_item_detail_id']])->first();
                if(isset($saleOrderItemDetail) && $saleOrderItemDetail->warehouse_id !== null){
                    if (!StockService::doesStockExist($value['item_id'], $saleOrderItemDetail->warehouse_id,$orgId)) {
                        StockService::createEmptyStock($value['item_id'], $saleOrderItemDetail->warehouse_id,$orgId);
                    }
                    StockService::updateStockQuantity(
                        $value['item_id'],
                        $saleOrderItemDetail->warehouse_id,
                        'decrement',
                        'physical',
                        $value['quantity'],
                        $orgId
                    );
                }else {
                    if (!StockService::doesStockExist($value['item_id'], $package->warehouse_id,$orgId)) {
                        StockService::createEmptyStock($value['item_id'], $package->warehouse_id,$orgId);
                    }
                    StockService::updateStockQuantity(
                        $value['item_id'],
                        $package->warehouse_id,
                        'decrement',
                        'physical',
                        $value['quantity'],
                        $orgId
                    );
                }
            }
            $salesDetail = SalesOrderItemDetail::where('id', $value['sales_order_item_detail_id'])->first();
            if($salesDetail->shipped + $value['quantity'] >= 0){
                $salesDetail->update(
                    [
                        'shipped' => $salesDetail->shipped + $value['quantity']
                    ]
                );
            }else{
                $salesDetail->update(
                    [
                        'shipped' => 0
                    ]
                );
            }
        }
    }

    /**
     * handle shipment delete
     *
     * @param Shipment $shipment
     *
     */
    public function handleShipmentDeleted(Shipment $shipment)
    {
        if(isset(request()->_current_user->current_organization_id)){
            $orgId = request()->_current_user->current_organization_id;
        }else{
            $orgId = $shipment->organization_id;
        }
        $package = Package::where('organization_id', $orgId)->where('id', $shipment->package_id)
            ->with([
                'packageDetails' =>
                function ($query) {
                    $query->setEagerLoads([
                        'item' =>
                        function ($query) {
                            $query->setEagerLoads([]);
                        }
                    ]);
                }
            ])->first();
        $package->update(
            [
                'status' => 'not shipped',
            ]
        );
        $packageArray = $package->toArray();
        foreach ($packageArray['package_details'] as $value) {
            if($value['item']['inventory_type'] == 'inventory')
            {
                $saleOrderItemDetail = SalesOrderItemDetail::where(['sales_order_id'=>$value['sales_order_id'], 'id'=>$value['sales_order_item_detail_id']])->first();
                if(isset($saleOrderItemDetail) && $saleOrderItemDetail->warehouse_id !== null){
                    $stock = Stock::where('item_id', $value['item_id'])
                      ->where('warehouse_id', $saleOrderItemDetail->warehouse_id)
                      ->first();
                    $stock->update(
                      [
                        'physical_quantity' => $stock->physical_quantity + $value['quantity']
                      ]
                    );
                }else {
                    $stock = Stock::where('item_id', $value['item_id'])
                      ->where('warehouse_id', $package['warehouse_id'])
                      ->first();
                    $stock->update(
                      [
                        'physical_quantity' => $stock->physical_quantity + $value['quantity']
                      ]
                    );
                }
            }
            $salesDetail = SalesOrderItemDetail::where('id', $value['sales_order_item_detail_id'])->first();
            if($salesDetail->shipped - $value['quantity'] >= 0){
                $salesDetail->update(
                    [
                        'shipped' => $salesDetail->shipped - $value['quantity']
                    ]
                );
            }else{
                $salesDetail->update(
                    [
                        'shipped' => 0
                    ]
                );
            }
        }
    }

    /**
     * handle shipment delivered
     *
     * @param Shipment $shipment
     *
     */
    public function handleShipmentDelivered(Shipment $shipment)
    {
        if(isset(request()->_current_user->current_organization_id)){
            $orgId = request()->_current_user->current_organization_id;
        }else{
            $orgId = $shipment->organization_id;
        }
        $package = Package::where('organization_id', $orgId)->where('id', $shipment->package_id)
            ->with([
                'packageDetails' =>
                function ($query) {
                    $query->setEagerLoads([]);
                }
            ])->first();
        $package->update(
            [
                'status' => 'delivered',
            ]
        );
        $packageArray = $package->toArray();
        foreach ($packageArray['package_details'] as $value) {
            $salesDetail = SalesOrderItemDetail::where('id', $value['sales_order_item_detail_id'])->first();
            if($salesDetail->delivered + $value['quantity'] >= 0){
                $salesDetail->update(
                    [
                        'delivered' => $salesDetail->delivered + $value['quantity']
                    ]
                );
            }else{
                $salesDetail->update(
                    [
                        'delivered' => 0
                    ]
                );
            }
        }
        $this->salesOrderService->handleSalesOrderPackageInvoiceAndShipmentStatus($packageArray['sales_order_id']);
    }

    /**
     * handle shipment undelivered
     *
     * @param Shipment $shipment
     *
     */
    public function handleShipmentUndelivered(Shipment $shipment)
    {
        if(isset(request()->_current_user->current_organization_id)){
            $orgId = request()->_current_user->current_organization_id;
        }else{
            $orgId = $shipment->organization_id;
        }
        $package = Package::where('organization_id', $orgId)->where('id', $shipment->package_id)
            ->with([
                'packageDetails' =>
                function ($query) {
                    $query->setEagerLoads([]);
                }
            ])->first();
        $package->update(
            [
                'status' => 'shipped',
            ]
        );
        $packageArray = $package->toArray();
        foreach ($packageArray['package_details'] as $value) {
            $salesDetail = SalesOrderItemDetail::where('id', $value['sales_order_item_detail_id'])->first();
            if($salesDetail->delivered - $value['quantity'] >= 0){
                $salesDetail->update(
                    [
                        'delivered' => $salesDetail->delivered - $value['quantity']
                    ]
                );
            }else{
                $salesDetail->update(
                    [
                        'delivered' => 0
                    ]
                );
            }
        }
        $this->salesOrderService->handleSalesOrderPackageInvoiceAndShipmentStatus($packageArray['sales_order_id']);
    }

    /**
     * get shipment create data
     *
     * @param $salesOrderId
     * @param $package_id
     * @return array
     */
    public function getCreateData($salesOrderId,$package_id)
    {
        $orgId = request()->get('_current_user')->current_organization_id;
        $shipmentNo = Shipment::withTrashed()->where('organization_id', request()->get('_current_user')->current_organization_id)->count() + 1;
        $shipmentNo = str_pad($shipmentNo, 6, '0', STR_PAD_LEFT);
        $finalShipmentNo = with(new NumberPreferenceService())->getShipmentPreference($orgId)->preferences->shFormat.'-'.$shipmentNo;
        $package = ($package_id) ? Package::find($package_id) : null;
        $packages_list = null;
        if($salesOrderId) {
            $packages_list = Package::where(['sales_order_id' => $salesOrderId, 'status' => 'not shipped' ])->get();
        }
        return [
            'shipmentNo' => $finalShipmentNo,
            'base_currency' => $this->baseCurrency(),
            'package' => $package,
            'packages_list' => $packages_list,
            'delivery_methods' => DeliveryMethod::where('organization_id', request()->get('_current_user')->current_organization_id)->get()
        ];
    }

    /**
     * store shipment
     *
     * @param array $data
     * @return object
     */
    public function store($data)
    {
        $organizationId = request()->get('_current_user')->current_organization_id;
        $package = Package::where('organization_id', $organizationId)
            ->where('id', $data['package_id'])
            ->first();
        // $packageArray = $package->toArray();
        if (!$package) {
                abort(500, 'Package not found.');
            }
        if ($package->status == 'shipped' || $package->status == 'delivered') {
                abort(500, 'This package is already shipped or delivered');
            }
        DB::beginTransaction();
        $shipment = Shipment::create([
            'package_id' => isset($data['package_id']) ? $data['package_id'] : null,
            'sales_order_id' => $package->sales_order_id,
            'shipment_no' => isset($data['shipment_no']) ? $data['shipment_no'] : null,
            'shipment_date' => isset($data['shipment_date']) ? $data['shipment_date'] : null,
            'status' => 'shipped',
            'carrier' => isset($data['carrier']) ? $data['carrier'] : null,
            'tracking_no' => isset($data['tracking_no']) ? $data['tracking_no'] : null,
            'shipping_charge' => $data['shipping_charge'],
            'note' => isset($data['note']) ? $data['note'] : null,
            'is_active' => isset($data['is_active'])?$data['is_active'] : 1,
            'created_by' => request()->get('_current_user')->id,
            'organization_id' => $organizationId,
            'platform_type' => config('app.platform_type'),
        ]);

        DB::commit();
        return $shipment;
    }

    /**
     * get shipment deatails
     *
     * @param integer $packageId
     * @return mixed
     */
    public function show($packageId)
    {
        $shipment =  Shipment::where('organization_id', request()->get('_current_user')->current_organization_id)
                        ->where('package_id', $packageId)
                        ->first();
        if(!$shipment)
        {
            abort(404, "Shipment not found.");
        }
        return [
            'shipment' => $shipment,
            'base_currency' => $this->baseCurrency(),
        ];
    }
    /**
     * delete shipment
     *
     * @return boolean
     */
    public function destroy($packageId)
    {
        $shipment = Shipment::where('organization_id', request()->get('_current_user')->current_organization_id)->where('package_id', $packageId)->first();
        if (!$shipment)
        {
            abort(500, 'Sorry no shipment found.');
        }
        $package = Package::where('organization_id', request()->get('_current_user')->current_organization_id)
            ->where('id', $packageId)
            ->first();
        if ($package->status == 'delivered') {
            abort(500, 'Can not delete delivered shipment.');
        }
        $saleReturn = SaleReturn::where(['organization_id'=>request()->get('_current_user')->current_organization_id, 'shipped_id'=>$shipment->id, 'deleted_at'=>null])->first();
        if($saleReturn){
            abort(500, 'Can not delete shipment having Sale Return.');
        }
        DB::beginTransaction();
        $shipment->delete();
 
        DB::commit();
        return true;
    }

    /**
     * shipment deliver
     *
     * @param integer $packageId
     * @return boolean
     */
    public function deliver($packageId)
    {
        $shipment = Shipment::where('organization_id', request()->get('_current_user')->current_organization_id)
                            ->where('package_id', $packageId)
                            ->first();
        if (!$shipment)
        {
            abort(500, 'Sorry no shipment found.');
        }
        $package = Package::where('organization_id', request()->get('_current_user')->current_organization_id)
            ->where('id', $packageId)
            ->first();
        if ($package->status != 'shipped') {
            abort(500, 'Only shipped package can be delivered.');
        }
        DB::beginTransaction();
        $shipment->update(
        [
            'status' => 'delivered',
        ]);
        DB::commit();
        return true;
    }

    /**
     * shipment undeliver
     *
     * @param integer $packageId
     * @return boolean
     */
    public function undeliver($packageId)
    {
        $shipment = Shipment::where('organization_id', request()->get('_current_user')->current_organization_id)->where('package_id', $packageId)->first();
        if (!$shipment)
        {
            abort(500, 'Sorry no shipment found.');
        }
        $package = Package::where('organization_id', request()->get('_current_user')->current_organization_id)
            ->where('id', $packageId)
            ->first();
        if ($package->status != 'delivered') {
            abort(500, 'Only delivered shipment can be undelivered.');
        }
        DB::beginTransaction();
        $shipment->update(
            [
                'status' => 'shipped',
            ]
        );

        DB::commit();
        return true;
    }

    /**
     * get base currency
     *
     * @return object
     */
    public function baseCurrency()
    {
        $organizationBaseCurrency = Organization::select('id', 'base_currency_id')
                                                ->where('id', request()->_current_user->current_organization_id)
                                                ->first();
        return Currency::where('id', $organizationBaseCurrency->base_currency_id)->first();

    }

    /**
     * PDF
     *
     * @param integer $id
     * @param string $type
     * @return mixed
     */
    public function pdf($id, $type)
    {
        $shipment = Shipment::where('package_id', $id)->first();
        if (!$shipment) {
            abort(422, 'Shipment not found');
        };

        $package = Package::where('id', $id)
            ->with([
                'salesorder' => function ($query) {
                    $query->select('id', 'sales_order_no', 'customer_id', 'billing_address_id', 'billing_address', 'shipping_address_id', 'shipping_address')
                        ->setEagerLoads([
                            'contact' => function ($query) {
                                $query->select(['id', 'display_name', 'company_name', 'work_phone', 'work_phone_secondary', 'mobile', 'mobile_secondary'])
                                    ->setEagerLoads([]);
                            }
                        ]);
                },
            ])
            ->where('organization_id', request()->_current_user->current_organization_id)
            ->first();
        $org = Organization::where(['id' => request()->_current_user->current_organization_id])
           ->with(['baseCurrency','country'])->first();
        if($type === 'pdf') {
            return \PDF::loadView('new-pdf.shipment-pdf', [
                'shipment' => $shipment->toArray(),
                'organization' => $org->toArray(),
                'package' => $package->toArray()
            ])->download('Shipment');
        }else {
            return [
                'body' => view('new-pdf.shipment-pdf')
                    ->with(['shipment' => $shipment->toArray(),
                        'organization' => $org->toArray(),
                        'package' => $package->toArray()])->render()
            ];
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
        $shipment = Shipment::where('package_id', $id)->first();
        if (!$shipment) {
            abort(422, 'Shipment not found');
        };
        $package = Package::where('id',$id)->with('customer')->first();
        $org = Organization::where(['id' => request()->_current_user->current_organization_id])
            ->with(['baseCurrency','country'])->first();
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
            'subject' => 'Shipment ' . $shipment->shipment_no . ' from ' . $org->name,
            'body' => view('emails.shipmentEmailTemplate')
                ->with(['shipment' => $shipment, 'organization'=>$org, 'customer' => $package->customer->display_name])->render(),
            'defaultFileName' => 'Shipment - ' . $shipment->shipment_no,
            'contact_persons' => $contactPersons
        ];
    }

    /**
     * Send mail
     *
     * @param integer $id
     * @param string $emails
     * @param null|string $subject
     * @param null|string $body
     * @param null|array $cc
     * @param null|array $files
     * @return string
     */
    public function sendMail($id, $emails, $subject = null, $body = null, $cc = null, $files = null , $defaultFileStatus)
    {

        $shipment = Shipment::where('package_id', $id)->first();
        $organization = Organization::where('id', request()->_current_user->current_organization_id)->first();
        $allEmails = explode(",",$emails);

            $pdfFile = null;
        $pdfFileName = null;
        if($defaultFileStatus) {
            $pdfFile = $this->pdf($id,'pdf');
            $pdfFileName = 'Shipment - ' . $shipment->shipment_no;
        }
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
}
