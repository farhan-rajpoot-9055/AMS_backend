<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Bill\Bill;
use App\Models\Bill\BillPaymentRecord;
use App\Models\Invoice\Invoice;
use App\Models\Organization\OrganizationUser;
use App\Models\Package\Package;
use App\Models\Package\Shipment;
use App\Models\PurchaseOrder\PurchaseOrder;
use App\Models\Receive\Receive;
use App\Models\Role;
use App\Models\SalesOrder\SalesOrder;
use App\Models\Estimates\Estimates;
use App\Models\SalesReturn\CreditRefund;
use App\Models\SalesReturn\CreditUtilize;
use App\Models\SalesReturn\SaleReturn;
use App\Services\Role\RoleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ActivityLogController extends Controller
{
    /**
     * Contact activity log
     *
     * @param integer $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function contactActivity($id)
    {
        try {
            $sortBy = request()->sort_by ? : 'created_at';
            $orderBy = request()->order_by ? strtolower(request()->order_by) : 'desc';
            $timeZoneOffset = request()->get('_current_organization')->time_zone_offset;
            $orgId = request()->get('_current_organization')->id;
            $activities = ActivityLog::select('activity_logs.*')
                ->selectRaw("STR_TO_DATE(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'), '%Y-%m-%d') as date")
                ->selectRaw("DATE_FORMAT(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'),'%h:%i %p') as time")
                ->where('model_key', $id)
                ->where('model_name', 'Contact')
                ->where('organization_id', $orgId)
                ->get();
            foreach($activities as $key => $index){
                $user = with(new RoleService())->currentUserRoles($index->creator_id);
                $roleName = isset($user->name)?$user->name : null;
                $activities[$key]['creator_role'] = ($roleName && $roleName == 'Super Admin') ? 'Admin' : $roleName;
            }
            return response()->json(
                ($orderBy == 'desc') ? $activities->sortByDesc($sortBy)->values()->all()
                    : $activities->sortBy($sortBy)->all()
            );
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    /**
     * Item activity log
     *
     * @param integer $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function itemActivity($id)
    {
        try {
            $sortBy = request()->sort_by ? : 'created_at';
            $orderBy = request()->order_by ? strtolower(request()->order_by) : 'desc';
            $timeZoneOffset = request()->get('_current_organization')->time_zone_offset;
            $orgId = request()->get('_current_organization')->id;
            $activities = ActivityLog::select('activity_logs.*')
                ->selectRaw("STR_TO_DATE(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'), '%Y-%m-%d') as date")
                ->selectRaw("DATE_FORMAT(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'),'%h:%i %p') as time")
                ->where('model_key', $id)
                ->where('model_name', 'Item')
                ->where('organization_id', $orgId)
                ->get();
            foreach($activities as $key => $index){
                $user = with(new RoleService())->currentUserRoles($index->creator_id);
                $roleName = isset($user->name)?$user->name : null;
                $activities[$key]['creator_role'] = ($roleName && $roleName == 'Super Admin') ? 'Admin' : $roleName;
            }
            return response()->json(
                ($orderBy == 'desc') ? $activities->sortByDesc($sortBy)->values()->all()
                    : $activities->sortBy($sortBy)->all()
            );
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }


    /**
     * Item activity log
     *
     * @param integer $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function estimateActivity($id)
    {
        try {
            $sortBy = request()->sort_by ? : 'created_at';
            $orderBy = request()->order_by ? strtolower(request()->order_by) : 'desc';
            $timeZoneOffset = request()->get('_current_organization')->time_zone_offset;
            $orgId = request()->get('_current_organization')->id;
            $activities = ActivityLog::select('activity_logs.*')
                ->selectRaw("STR_TO_DATE(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'), '%Y-%m-%d') as date")
                ->selectRaw("DATE_FORMAT(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'),'%h:%i %p') as time")
                ->where('subject_id', $id)
                ->where('model_name', 'Estimates')
                ->where('organization_id', $orgId)
//                ->orderBy($sortBy, $orderBy)
                ->get();

            $allInvoicesIds = Invoice::withTrashed()
                ->where('estimate_id', $id)
                ->where('organization_id', $orgId)
                ->pluck('id')
                ->toArray();
            $invoiceActivities = ActivityLog::select('activity_logs.*')
                ->selectRaw("STR_TO_DATE(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'), '%Y-%m-%d') as date")
                ->selectRaw("DATE_FORMAT(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'),'%h:%i %p') as time")
                ->where('subject', 'invoice')
                ->where('organization_id', $orgId)
                ->whereIn('subject_id', $allInvoicesIds)
                ->get();
            foreach ($invoiceActivities as $item){
                $inv = Invoice::where('id', $item->subject_id)->withTrashed()->first();
                if($inv){
                    if (strpos($item->description, 'created') !== false) {
                        $item->description = substr_replace($item->description, $inv->invoice_no.' ', 8, 0);
                    }
                }
            }
            $allEstimateActivities = $activities->merge($invoiceActivities);
            foreach($allEstimateActivities as $key => $index){
                $user = with(new RoleService())->currentUserRoles($index->creator_id);
                $roleName = isset($user->name)?$user->name : null;
                $allEstimateActivities[$key]['creator_role'] = ($roleName && $roleName == 'Super Admin') ? 'Admin' : $roleName;
            }

            return response()->json(
                ($orderBy == 'desc') ?
                    $allEstimateActivities->sortByDesc($sortBy)->values()->all() :
                    $allEstimateActivities->sortBy($sortBy)->values()->all()
            );
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    /**
     * Sales Order activity log
     *
     * @param integer $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function saleOrderActivity($id)
    {
        try {
            $sortBy = request()->sort_by ? : 'created_at';
            $orderBy = request()->order_by ? strtolower(request()->order_by) : 'desc';
            $timeZoneOffset = request()->get('_current_organization')->time_zone_offset;
            $orgId = request()->get('_current_organization')->id;
            $salesOrderActivity = ActivityLog::select('activity_logs.*')
                ->selectRaw("STR_TO_DATE(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'), '%Y-%m-%d') as date")
                ->selectRaw("DATE_FORMAT(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'),'%h:%i %p') as time")
                ->where('subject_id', $id)
                ->where('model_name', 'SalesOrder')
                ->where('organization_id', $orgId)
                ->get();
            $packageIds = Package::where(['sales_order_id'=>$id,'organization_id'=>$orgId])->pluck('id')->toArray();
            $packageActivityLog = ActivityLog::select('activity_logs.*')
                ->selectRaw("STR_TO_DATE(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'), '%Y-%m-%d') as date")
                ->selectRaw("DATE_FORMAT(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'),'%h:%i %p') as time")
                ->where('subject', 'package')
                ->whereIn('subject_id', $packageIds)
                ->where('organization_id', $orgId)
                ->get();
            $activities = $salesOrderActivity->merge($packageActivityLog);
            $saleOrderNo = SalesOrder::where(['id'=>$id,'organization_id'=>$orgId])->first();
            $invoiceIds = Invoice::where('order_no', $saleOrderNo->sales_order_no)->pluck('id')->toArray();
            $invoiceActivityLog = ActivityLog::select('activity_logs.*')
                ->selectRaw("STR_TO_DATE(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'), '%Y-%m-%d') as date")
                ->selectRaw("DATE_FORMAT(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'),'%h:%i %p') as time")
                ->where('subject', 'invoice')
                ->whereIn('subject_id', $invoiceIds)
                ->where('organization_id', $orgId)
                ->get();
            $activities1 = $activities->merge($invoiceActivityLog);
            $salesReturnIds = SaleReturn::where(['sale_order_id'=>$id,'organization_id'=>$orgId])->pluck('id')->toArray();
            $returnActivityLog = ActivityLog::select('activity_logs.*')
                ->selectRaw("STR_TO_DATE(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'), '%Y-%m-%d') as date")
                ->selectRaw("DATE_FORMAT(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'),'%h:%i %p') as time")
                ->where('subject', 'sales_return')
                ->whereIn('subject_id', $salesReturnIds)
                ->where('organization_id', $orgId)
                ->get();
            $allActivities = $activities1->merge($returnActivityLog);
            foreach($allActivities as $key => $index){
                $user = with(new RoleService())->currentUserRoles($index->creator_id);
                $roleName = isset($user->name)?$user->name : null;
                $allActivities[$key]['creator_role'] = ($roleName && $roleName == 'Super Admin') ? 'Admin' : $roleName;
            }
            return response()->json(
                ($orderBy == 'desc') ? $allActivities->sortByDesc($sortBy)->values()->all()
                    : $allActivities->sortBy($sortBy)->all()
            );
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    /**
     * Packages activity log
     *
     * @param integer $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function packageActivity($id)
    {
        try {
            $sortBy = request()->sort_by ? : 'created_at';
            $orderBy = request()->order_by ? strtolower(request()->order_by) : 'desc';
            $orgId = request()->get('_current_organization')->id;
            $timeZoneOffset = request()->get('_current_organization')->time_zone_offset;
            $packageActivityLogs = ActivityLog::select('activity_logs.*')
                ->selectRaw("STR_TO_DATE(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'), '%Y-%m-%d') as date")
                ->selectRaw("DATE_FORMAT(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'),'%h:%i %p') as time")
                ->where('subject_id', $id)
                ->where('model_name', 'Package')
                ->where('organization_id', $orgId)
                ->get();
            $packageShipmentIds = Shipment::where(['package_id'=>$id,'organization_id'=>$orgId])
                ->pluck('id')
                ->toArray();
            $shipmentActivityLog = ActivityLog::select('activity_logs.*')
                ->selectRaw("STR_TO_DATE(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'), '%Y-%m-%d') as date")
                ->selectRaw("DATE_FORMAT(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'),'%h:%i %p') as time")
                ->where('subject', 'Shipment')
                ->whereIn('subject_id', $packageShipmentIds)
                ->where('organization_id', $orgId)
                ->get();
            $activities = $packageActivityLogs->merge($shipmentActivityLog);
            foreach($activities as $key => $index){
                $user = with(new RoleService())->currentUserRoles($index->creator_id);
                $roleName = isset($user->name)?$user->name : null;
                $activities[$key]['creator_role'] = ($roleName && $roleName == 'Super Admin') ? 'Admin' : $roleName;
            }
            return response()->json(
                ($orderBy == 'desc') ? $activities->sortByDesc($sortBy)->values()->all()
                    : $activities->sortBy($sortBy)->all()
            );
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }


    /**
     * Purchase Order activity log
     *
     * @param integer $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function purchaseOrderActivity($id)
    {
        try {
            $sortBy = request()->sort_by ? : 'created_at';
            $orderBy = request()->order_by ? strtolower(request()->order_by) : 'desc';
            $orgId = request()->get('_current_organization')->id;
            $timeZoneOffset = request()->get('_current_organization')->time_zone_offset;
            $purchaseOrderActivity = ActivityLog::select('activity_logs.*')
                ->selectRaw("STR_TO_DATE(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'), '%Y-%m-%d') as date")
                ->selectRaw("DATE_FORMAT(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'),'%h:%i %p') as time")
                ->where('subject_id', $id)
                ->where('model_name', 'PurchaseOrder')
                ->where('organization_id', $orgId)
                ->get();
            $receiveIds = Receive::where(['purchase_order_id'=>$id,'organization_id'=>$orgId])->pluck('id')->toArray();
            $billReceiveActivityLog = ActivityLog::select('activity_logs.*')
                ->selectRaw("STR_TO_DATE(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'), '%Y-%m-%d') as date")
                ->selectRaw("DATE_FORMAT(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'),'%h:%i %p') as time")
                ->where('subject', 'BillReceive')
                ->whereIn('subject_id', $receiveIds)
                ->where('organization_id', $orgId)
                ->get();
            $activities = $purchaseOrderActivity->merge($billReceiveActivityLog);
            $purchaseOrderNo = PurchaseOrder::where(['id'=>$id,'organization_id'=>$orgId])->first();
            $billsId = Bill::where(['order_no'=> $purchaseOrderNo->purchase_order_no,'organization_id'=>$orgId])->pluck('id')->toArray();
            $billsActivityLog = ActivityLog::select('activity_logs.*')
                ->selectRaw("STR_TO_DATE(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'), '%Y-%m-%d') as date")
                ->selectRaw("DATE_FORMAT(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'),'%h:%i %p') as time")
                ->where('subject', 'Bill')
                ->whereIn('subject_id', $billsId)
                ->where('organization_id', $orgId)
                ->get();
            $allActivities = $activities->merge($billsActivityLog);
            foreach($allActivities as $key => $index){
                $user = with(new RoleService())->currentUserRoles($index->creator_id);
                $roleName = isset($user->name)?$user->name : null;
                $allActivities[$key]['creator_role'] = ($roleName && $roleName == 'Super Admin') ? 'Admin' : $roleName;
            }
            return response()->json(
                ($orderBy == 'desc') ? $allActivities->sortByDesc($sortBy)->values()->all()
                    : $allActivities->sortBy($sortBy)->all()
            );
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    /**
     * Packages activity log
     *
     * @param integer $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function creditNoteActivity($id)
    {
        try {
            $sortBy = request()->sort_by ? : 'created_at';
            $orderBy = request()->order_by ? strtolower(request()->order_by) : 'desc';
            $orgId = request()->get('_current_organization')->id;
            $timeZoneOffset = request()->get('_current_organization')->time_zone_offset;
            $creditNoteActivity = ActivityLog::select('activity_logs.*')
                ->selectRaw("STR_TO_DATE(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'), '%Y-%m-%d') as date")
                ->selectRaw("DATE_FORMAT(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'),'%h:%i %p') as time")
                ->where('subject_id', $id)
                ->where('model_name', 'CreditNotes')
                ->where('organization_id', $orgId)
                ->orderBy('created_at', 'asc')
                ->get();
            // get credit refund activities
            $creditRefundForCreditIds = CreditRefund::withTrashed()
                ->where('credit_note_id', $id)
                ->where('organization_id', $orgId)
                ->pluck('id')
                ->toArray();
            $creditRefundActivities = ActivityLog::select('activity_logs.*')
                ->selectRaw("STR_TO_DATE(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'), '%Y-%m-%d') as date")
                ->selectRaw("DATE_FORMAT(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'),'%h:%i %p') as time")
                ->where('subject', 'credit_refund')
                ->where('organization_id', $orgId)
                ->whereIn('subject_id', $creditRefundForCreditIds)
                ->get();
            $activities1 = $creditNoteActivity->merge($creditRefundActivities);
            // get credit utilization activities
            $creditNoteUtilizationForCredit = CreditUtilize::withTrashed()
                ->where('credit_note_id', $id)
                ->where('organization_id', $orgId)
                ->pluck('id')
                ->toArray();
            $creditUtilizationPaymentActivities = ActivityLog::select('activity_logs.*')
                ->selectRaw("STR_TO_DATE(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'), '%Y-%m-%d') as date")
                ->selectRaw("DATE_FORMAT(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'),'%h:%i %p') as time")
                ->where('subject', 'credit_utilize')
                ->where('organization_id', $orgId)
                ->whereIn('subject_id', $creditNoteUtilizationForCredit)
                ->get();
            foreach ($creditUtilizationPaymentActivities as $key => $item){
                //dd($item->subject_id);
                $creditUtilize = CreditUtilize::where('id', $item->subject_id)->withTrashed()->first();
                if($creditUtilize){
                    //dd($creditUtilize->id);
                    $invoice = Invoice::select('id', 'invoice_no')->where('id', $creditUtilize->invoice_id)->first();
                    if($invoice){
                        if (strpos($item->description, 'applied') !== false) {
                            $item->description = $item->description . ' on ' .$invoice->invoice_no;
                        }
                        if (strpos($item->description, 'deleted') !== false) {
                            $item->description = $item->description . ' from ' .$invoice->invoice_no;
                        }
                    }
                }
            }
            //dd($creditUtilizationPaymentActivities);
            $activities = $activities1->merge($creditUtilizationPaymentActivities);
            //$activities = $creditUtilizationPaymentActivities;
            foreach($activities as $key => $index){
                $user = with(new RoleService())->currentUserRoles($index->creator_id);
                $roleName = isset($user->name)?$user->name : null;
                $activities[$key]['creator_role'] = ($roleName && $roleName == 'Super Admin') ? 'Admin' : $roleName;
            }
            return response()->json(
                ($orderBy == 'desc') ? $activities->sortByDesc($sortBy)->values()->all()
                    : $activities->sortBy($sortBy)->values()->all()
            );
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    /**
     * ItemGroup activity log
     *
     * @param integer $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function itemGroupActivity($id)
    {
        try {
            $sortBy = request()->sort_by ? : 'created_at';
            $orderBy = request()->order_by ? strtolower(request()->order_by) : 'desc';
            $timeZoneOffset = request()->get('_current_organization')->time_zone_offset;
            $orgId = request()->get('_current_organization')->id;
            $activities = ActivityLog::select('activity_logs.*')
                ->selectRaw("STR_TO_DATE(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'), '%Y-%m-%d') as date")
                ->selectRaw("DATE_FORMAT(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'),'%h:%i %p') as time")
                ->where('model_key', $id)
                ->where('model_name', 'ItemGroup')
                ->where('organization_id', $orgId)
                ->get();
            foreach($activities as $key => $index){
                $user = with(new RoleService())->currentUserRoles($index->creator_id);
                $roleName = isset($user->name)?$user->name : null;
                $activities[$key]['creator_role'] = ($roleName && $roleName == 'Super Admin') ? 'Admin' : $roleName;
            }
            return response()->json(
                ($orderBy == 'desc') ? $activities->sortByDesc($sortBy)->values()->all()
                    : $activities->sortBy($sortBy)->all()
            );
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    public function pdfMobileDelete(Request $request){
        $data = $request->all();
        $diskName = GetDiskNameByPlatformTypeById($request->_current_user->current_organization_id);
        foreach($data['images']  as $img){
            Storage::disk($diskName)->delete($img);
        }
        return 'Success: Images deleted.';
    }

    public function rawItemActivity($id)
    {
        try {
            $timeZoneOffset = request()->get('_current_organization')->time_zone_offset;
            $orgId = request()->get('_current_organization')->id;
            $activities = ActivityLog::select('activity_logs.*')
                ->selectRaw("STR_TO_DATE(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'), '%Y-%m-%d') as date")
                ->selectRaw("DATE_FORMAT(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'),'%h:%i %p') as time")
                ->where('model_key', $id)
                ->where('model_name', 'RawItem')
                ->where('organization_id', $orgId)
                ->get();
            return response()->json(
                $activities->sortByDesc(function ($col) {
                    return $col;
                })->values()->all()
            );
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }
}
