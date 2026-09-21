<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Invoice\Invoice;
use App\Models\Organization\Organization;
use App\Models\PDFTemplate\GeneralPdfTemplate;
use App\Models\PDFTemplate\OrganizationPdfTemplate;
use Illuminate\Support\Facades\DB;

class PDFPreferenceService
{

    private $activityLogService;

    /**
     * BillService constructor.
     */
    public function __construct()
    {
        $this->activityLogService = new ActivityLogService();
    }

    /**
     * Logs the activity of bill
     *
     * @param OrganizationPdfTemplate $orgTemplate
     * @param $type
     * @param $module
     * @param $description
     */
    public function logActivity(OrganizationPdfTemplate $orgTemplate, $type, $module, $description)
    {
        $title = "Organization ".$module." pdf template preference"  . $type;
        $subject_id = $orgTemplate->id;
        $subject = 'pdf_template_preference';
        $model_name = "OrganizationPdfTemplate";
        $this->activityLogService->store($title,$type,$subject_id,$subject,$description,$model_name);
    }

    /**
     * get pdf templates
     *
     * @param $orgId
     *
     * @return mixed
     */
    public function getPdfTemplates($orgId = null)
    {
        $organizationId = ($orgId) ? $orgId : request()->get('_current_user')->current_organization_id;
        $generalPdfTemplates = GeneralPdfTemplate::where(['is_active' => 1, 'module' => 'invoice'])->whereJsonContains('platform_type', 'books')->get();
        $organizationPdfTemplate = OrganizationPdfTemplate::where(['module' => 'invoice', 'organization_id' => $organizationId])
            ->whereJsonContains('platform_type', 'books')->whereNull('deleted_at');
        $orgTemplates = $organizationPdfTemplate->get();
        if(count($orgTemplates) == 0) {
            OrganizationPdfTemplate::CreatePdfPreference($organizationId);
            $orgTemplates = $organizationPdfTemplate->get();
        }
        return ['all_templates' => $generalPdfTemplates, 'organization_templates' => $orgTemplates];
    }

    /**
     * update pdf templates old
     *
     * @param $data
     *
     * @return mixed
     */
    // this function is commented on the request of PM
    public function updatePdfTemplatesOld( $data )
    {
        $organizationId = request()->get('_current_user')->current_organization_id;
        $updatedTemplates = [];
        foreach ($data['status'] as $key => $status){
            if($status){
                $updatedTemplates[] = $key;
            }
        }
        $templateID = $des = null;
        $activeDate = convertTimeToUserZone(date('Y-m-d H:i:s'), request()->get('_current_organization')->time_zone, 'Y-m-d H:i:s');
        foreach ($updatedTemplates as $key => $type){
            $orgCurrentTemplate = OrganizationPdfTemplate::with('generalTemplate')
                ->where(['module' => 'invoice', 'organization_id' => $organizationId, 'type' => $type])
                ->whereJsonContains('platform_type','books')->whereNull('deleted_at')->first();
            $oldTemplateName = $orgCurrentTemplate->generalTemplate->name;
            $update = true;
            if($type == 'all'){
                $newTemplateName = GeneralPdfTemplate::where(['module'=>'invoice', 'id' => $data['all_template_id']])->first();
                $templateID = $data['all_template_id'];
                $orgOtherTemplates = OrganizationPdfTemplate::where(['module' => 'invoice', 'organization_id' => $organizationId])->whereNotIn( 'type', ['all'])
                    ->whereJsonContains('platform_type','books')->whereNull('deleted_at')->get();
                foreach ($orgOtherTemplates as $orgOtherTemplate) {
                    $orgOtherTemplate->update(['is_active' => 0, 'added_through' => 'system']);
                }
                $des = 'he invoice PDF template preference has been updated from '.$oldTemplateName.' to '.$newTemplateName->name.' for all invoices.';
            }
            if($type == 'old'){
                $templateID = $data['old_template_id'];
                $orgOtherTemplates = OrganizationPdfTemplate::where(['module' => 'invoice', 'organization_id' => $organizationId])->whereNotIn( 'type', ['old'])
                    ->whereJsonContains('platform_type','books')->whereNull('deleted_at')->get();
                if($orgCurrentTemplate->general_pdf_template_id != $templateID){
                    $newTemplateName = GeneralPdfTemplate::where(['module'=>'invoice', 'id' => $data['old_template_id']])->first();

                    foreach ($orgOtherTemplates as $orgOtherTemplate) {
                        if(($orgOtherTemplate->type == 'all' && $orgOtherTemplate->is_active == 1)  || ($orgOtherTemplate->type == 'new' && $orgOtherTemplate->is_active == 0)){
                            $orgOtherTemplate->update(['is_active' => ($orgOtherTemplate->type == 'all') ? 0 : 1, 'added_through' => 'system']);
                        }
                    }
                    $des = 'The invoice PDF template preference has been updated from '.$oldTemplateName.' to '.$newTemplateName->name.' for old invoices.';
                }else{
                    foreach ($orgOtherTemplates as $orgOtherTemplate) {
                        if(($orgOtherTemplate->type == 'all' && $orgOtherTemplate->is_active == 1)  || ($orgOtherTemplate->type == 'new' && $orgOtherTemplate->is_active == 0)){
                            $orgOtherTemplate->update(['is_active' => ($orgOtherTemplate->type == 'all') ? 0 : 1]);
                        }
                    }
                    $update = false;
                }
            }
            if($type == 'new') {
                $templateID = $data['new_template_id'];
                $oldTemplate = OrganizationPdfTemplate::with('generalTemplate')->where(['module' => 'invoice', 'organization_id' => $organizationId, 'type' => 'old'])
                    ->whereJsonContains('platform_type', 'books')->whereNull('deleted_at')->first();
                if ($orgCurrentTemplate->general_pdf_template_id != $templateID) {

                    $newTemplateName = GeneralPdfTemplate::where(['module' => 'invoice', 'id' => $data['new_template_id']])->first();
                    $findInvoice = Invoice::where('invoice_date', '<=', date('Y-m-d', strtotime($orgCurrentTemplate->active_from)))->where(['organization_id' => $organizationId])->exists();
                    $previousNewTemplate = $orgCurrentTemplate->general_pdf_template_id;
                    $des = 'The invoice PDF template preference has been updated from ' . $oldTemplateName . ' to ' . $newTemplateName->name . ' for new invoices.';
                    if ($findInvoice && $oldTemplate->added_through == 'system') {
                        $oldTemplate->update([
                            'general_pdf_template_id' => $previousNewTemplate,
                            'is_active' => 1
                        ]);
                        $des = $des . ' The system has updated the PDF template preference for previous invoices from ' . $oldTemplate->generalTemplate->name . ' to ' . $oldTemplateName . '.';
                    } else {
                        $oldTemplate->update(['is_active' => 1]);
                    }
                    $allOrgTemplate = OrganizationPdfTemplate::where(['module' => 'invoice', 'organization_id' => $organizationId, 'type' => 'all'])
                        ->whereJsonContains('platform_type', 'books')->whereNull('deleted_at')->first();
                    $allOrgTemplate->update(['is_active' => 0, 'added_through' => 'system']);
                }else{
                    $oldTemplate->update(['is_active' => 1]);
                    $update = false;
                }
            }
            if($update == true){
                $orgCurrentTemplate->update([
                    'general_pdf_template_id' => $templateID,
                    'active_from' => ($type == 'new') ? $activeDate : $orgCurrentTemplate->active_from,
                    'added_through' => 'user',
                    'is_active' => 1
                ]);
            }
            if ($des !== null) {
                $this->logActivity($orgCurrentTemplate, 'updated', 'Invoice', $des);
            }
        }
        return ['message' => 'Status is updated' ];
    }

    /**
     * update pdf templates
     *
     * @param $data
     *
     * @return mixed
     */
    public function updatePdfTemplates( $data )
    {
        $organizationId = request()->get('_current_user')->current_organization_id;
        $updatedTemplates = [];
        foreach ($data['status'] as $key => $status){
            if($status){
                $updatedTemplates[] = $key;
            }
        }
        $templateID = $des = null;
        $activeDate = convertTimeToUserZone(date('Y-m-d H:i:s'), request()->get('_current_organization')->time_zone, 'Y-m-d H:i:s');
        DB::beginTransaction();
        if(count($updatedTemplates) == 1 && $updatedTemplates[0] == 'all'){
            $orgCurrentTemplate = OrganizationPdfTemplate::with('generalTemplate')
                ->where(['module' => 'invoice', 'organization_id' => $organizationId, 'type' => 'all'])
                ->whereJsonContains('platform_type','books')->whereNull('deleted_at')->first();
            $oldTemplateName = $orgCurrentTemplate->generalTemplate->name;
            $newTemplateName = GeneralPdfTemplate::where(['module'=>'invoice', 'id' => $data['all_template_id']])->first();
            $templateID = $data['all_template_id'];
            $orgCurrentTemplate->update([
                'general_pdf_template_id' => $templateID,
                'active_from' => $activeDate,
                'added_through' => 'user',
                'is_active' => 1
            ]);
            $orgOtherTemplates = OrganizationPdfTemplate::where(['module' => 'invoice', 'organization_id' => $organizationId])->whereNotIn( 'type', ['all'])
                ->whereJsonContains('platform_type','books')->whereNull('deleted_at')->get();
            foreach ($orgOtherTemplates as $orgOtherTemplate) {
                $orgOtherTemplate->update(['is_active' => 0, 'added_through' => 'system']);
            }
            $des = 'he invoice PDF template preference has been updated from '.$oldTemplateName.' to '.$newTemplateName->name.' for all invoices.';
            $this->logActivity($orgCurrentTemplate, 'updated', 'Invoice', $des);

        }
        else{
            foreach ($updatedTemplates as $key => $type){
                $orgCurrentTemplate = OrganizationPdfTemplate::with('generalTemplate')
                    ->where(['module' => 'invoice', 'organization_id' => $organizationId, 'type' => $type])
                    ->whereJsonContains('platform_type','books')->whereNull('deleted_at')->first();
                $oldTemplateName = $orgCurrentTemplate->generalTemplate->name;
                if($type == 'old'){
                    $templateID = $data['old_template_id'];
                    $newTemplateName = GeneralPdfTemplate::where(['module'=>'invoice', 'id' => $data['old_template_id']])->first();
                    $des = 'The invoice PDF template preference has been updated from '.$oldTemplateName.' to '.$newTemplateName->name.' for old invoices.';
                }
                if($type == 'new') {
                    $templateID = $data['new_template_id'];
                    $newTemplateName = GeneralPdfTemplate::where(['module' => 'invoice', 'id' => $data['new_template_id']])->first();
                    $des = 'The invoice PDF template preference has been updated from ' . $oldTemplateName . ' to ' . $newTemplateName->name . ' for new invoices.';
                }
                $orgCurrentTemplate->update([
                    'general_pdf_template_id' => $templateID,
                    'active_from' => ($type == 'new') ? $activeDate : $orgCurrentTemplate->active_from,
                    'added_through' => 'user',
                    'is_active' => 1
                ]);
                $this->logActivity($orgCurrentTemplate, 'updated', 'Invoice', $des);
            }
            $allOrgTemplate = OrganizationPdfTemplate::where(['module' => 'invoice', 'organization_id' => $organizationId, 'type' => 'all'])
                ->whereJsonContains('platform_type', 'books')->whereNull('deleted_at')->first();
            $allOrgTemplate->update(['is_active' => 0, 'added_through' => 'system']);
        }
        DB::commit();

        return ['message' => 'Status is updated' ];
    }

    /**
     * get pdf templates history
     *
     * @return mixed
     */
    public function getPdfTemplatesHistory()
    {
        $timeZoneOffset = request()->get('_current_organization')->time_zone_offset;
        $orgId = request()->get('_current_organization')->id;
        $activities = ActivityLog::select('activity_logs.*')
            ->selectRaw("STR_TO_DATE(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'), '%Y-%m-%d') as date")
            ->selectRaw("DATE_FORMAT(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'),'%h:%i %p') as time")
            ->where('subject', 'pdf_template_preference')
            ->where('model_name', 'OrganizationPdfTemplate')
            ->where('organization_id', $orgId)
            ->get();
        return $activities->sortBy(function($col) {return $col;})->values()->all();
    }
}
