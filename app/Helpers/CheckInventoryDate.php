<?php
use Illuminate\Support\Facades\DB;
/**
 * @param int $organizationId
 * @param string $date
 * @param string $module
 * @return void
 */
function checkInventoryDate($organizationId, $date, $module)
{
    $inventoryDate = null;
    $organization = DB::table('organizations')->where('id', $organizationId)->first();

//    $date = convertTimeToUtcZone($date, $organization->time_zone);
    if ($organization) {
        if($organization->inventory_start_date != null){
            $inventoryDate = date('Y-m-d 00:00:00', strtotime($organization->inventory_start_date));
        }else{
            $inventoryDate = date('Y-m-d 00:00:00', strtotime($organization->created_at));
        }
        if ($inventoryDate !== null) {
            if ($date < $inventoryDate) {
                abort(422, $module . ' date cannot be earlier than organization inventory date');
            }
        }
    }
}

function checkModuleDate($organizationId, $subjectId, $date, $module){
    $moduleDate = null;
    $parentModule = '';
    if($module == 'Bill Payment'){
        $bill= \App\Models\Bill\Bill::where('id',$subjectId)->where('organization_id',$organizationId)->first();
        if($bill){
        $moduleDate = date('Y-m-d', strtotime($bill->bill_date)). ' 00:00:00';
        $parentModule = 'bill';
        }

    }

    if($module == 'Invoice Payment'){
        $invoice = \App\Models\Invoice\Invoice::where('id',$subjectId)->where('organization_id',$organizationId)->first();
        if($invoice){
            $moduleDate = date('Y-m-d', strtotime($invoice->invoice_date)). ' 00:00:00';
            $parentModule = 'invoice';
        }
    }
    if ($moduleDate !== null) {
        if ($date < $moduleDate) {
            abort(422, $module . ' date cannot be earlier than '.$parentModule.' date');
        }
    }
}
