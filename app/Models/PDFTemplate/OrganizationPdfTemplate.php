<?php

namespace App\Models\PDFTemplate;

use App\Models\BaseModel;
use App\Models\Organization\Organization;
use Illuminate\Database\Eloquent\SoftDeletes;


class OrganizationPdfTemplate extends BaseModel
{
    use SoftDeletes;

    protected $table = 'organization_pdf_templates';
    
    protected $fillable = [ 'organization_id', 'general_pdf_template_id', 'module', 'active_from', 'type', 'is_active', 'created_by', 'added_through', 'platform_type' ];

    public function generalTemplate(){
        return $this->hasOne('App\Models\PDFTemplate\GeneralPdfTemplate', 'id', 'general_pdf_template_id');
    }

    public static function getPdfTemplate($orgId, $module, $module_date){
        $orgPdfTemplates = OrganizationPdfTemplate::with('generalTemplate')
            ->where(['module' => $module, 'organization_id' => $orgId])->whereJsonContains('platform_type','books')
            ->whereNull('deleted_at')->get();
        $templateToPrint = null;
        if(count($orgPdfTemplates) > 0){
            $orgPdfNewTemplate = OrganizationPdfTemplate::where(['module' => $module, 'organization_id' => $orgId, 'type' => 'new'])
                ->whereJsonContains('platform_type','books')
                ->whereNull('deleted_at')->first();
            $module_date = date('Y-m-d', strtotime($module_date));
            $template_date = date('Y-m-d', strtotime($orgPdfNewTemplate->active_from));
            foreach ($orgPdfTemplates as $key => $template){
                if($template->type == 'all' && $template->is_active){
                    $templateToPrint = $template->general_pdf_template_id;
                    break;
                } else if($template->type == 'new' && $template_date <= $module_date){
                    $templateToPrint = $template->general_pdf_template_id;
                    break;
                } else if($template->type == 'old' && $template_date > $module_date){
                    $templateToPrint = $template->general_pdf_template_id;
                    break;
                } else {
                    $defaultPdfTemplate = GeneralPdfTemplate::where(['module' => $module, 'is_default' => 1])->first();
                    $templateToPrint = $defaultPdfTemplate->id;
                }
            }
        }else{
            $defaultPdfTemplate = GeneralPdfTemplate::where(['module' => $module, 'is_default' => 1])->first();
            $templateToPrint = $defaultPdfTemplate->id;
        }

       /* if($templateToPrint == null){
            $defaultPdfTemplate = GeneralPdfTemplate::where(['module' => $module, 'is_default' => 1])->first();
            $templateToPrint = $defaultPdfTemplate->id;
        }*/
        return $templateToPrint;
    }

    public static function CreatePdfPreference($organizationId){
        $organization = Organization:: where('id',$organizationId)->first();
        $orgTemplates = OrganizationPdfTemplate::where(['module' => 'invoice', 'organization_id' => $organizationId])
            ->whereJsonContains('platform_type', 'books')->whereNull('deleted_at')->get();
        if(count($orgTemplates) == 0) {
            $types = ['all','old','new'];
            $defaultGeneralPdf = GeneralPdfTemplate::where(['is_default'=>true,'module'=>'invoice'])->first();
            $server = env('APP_SERVER');
            //check if server is live of testing
            if($server && $server == 'live_server'){
                //if server is live never check platform type
                foreach ($types as $type){
                    $invTemplate1All = OrganizationPdfTemplate::where(['general_pdf_template_id'=>$defaultGeneralPdf->id,
                        'module'=>'invoice','type'=>$type,'organization_id' => $organizationId])->first();
                    if(!$invTemplate1All){
                        $data = [
                            'organization_id' => $organizationId,
                            'general_pdf_template_id'=>$defaultGeneralPdf->id,
                            'module' => 'invoice',
                            'active_from' => date('Y-m-d H:i:s'),
                            'type' => $type,
                            'is_active' => ($type == 'all') ? true : false,
                            'created_by' => $organization->owner_id,
                            'added_through' => 'system',
                            'platform_type' => '["books"]',
                        ];
                        OrganizationPdfTemplate::create($data);
                    }else{
                        continue;
                    }
                }

            }else {
                if ($organization->platform_type == 'books' || $organization->platform_type == '["books"]') {
                    foreach ($types as $type) {
                        $invTemplate1Allims = OrganizationPdfTemplate::where(['general_pdf_template_id' => $defaultGeneralPdf->id,
                            'module' => 'invoice', 'type' => $type, 'platform_type' => '["books"]', 'organization_id' => $organizationId])->first();
                        if (!$invTemplate1Allims) {
                            $data = [
                                'organization_id' => $organizationId,
                                'general_pdf_template_id' => $defaultGeneralPdf->id,
                                'module' => 'invoice',
                                'active_from' => date('Y-m-d H:i:s'),
                                'type' => $type,
                                'is_active' => ($type == 'all') ? true : false,
                                'created_by' => $organization->owner_id,
                                'added_through' => 'system',
                                'platform_type' => '["books"]',
                            ];
                            OrganizationPdfTemplate::create($data);
                        } else {
                            continue;
                        }
                    }
                }elseif($organization->platform_type == 'ims,books' || $organization->platform_type == '["ims","books"]'){
                    foreach ($types as $type) {
                        $invTemplate1AllIms = OrganizationPdfTemplate::where(['general_pdf_template_id' => $defaultGeneralPdf->id,
                            'module' => 'invoice', 'type' => $type, 'platform_type' => '["ims"]', 'organization_id' => $organizationId])->first();
                        if (!$invTemplate1AllIms) {
                            $data = [
                                'organization_id' => $organization->id,
                                'general_pdf_template_id' => $defaultGeneralPdf->id,
                                'module' => 'invoice',
                                'active_from' => date('Y-m-d H:i:s'),
                                'type' => $type,
                                'is_active' => ($type == 'all') ? true : false,
                                'created_by' => $organization->owner_id,
                                'added_through' => 'system',
                                'platform_type' => '["ims"]',
                            ];
                            OrganizationPdfTemplate::create($data);

                        }
                        $invTemplate1AllBms = OrganizationPdfTemplate::where(['general_pdf_template_id' => $defaultGeneralPdf->id,
                            'module' => 'invoice', 'type' => $type, 'platform_type' => '["books"]', 'organization_id' => $organizationId])->first();
                        if (!$invTemplate1AllBms) {
                            $data = [
                                'organization_id' => $organization->id,
                                'general_pdf_template_id' => $defaultGeneralPdf->id,
                                'module' => 'invoice',
                                'active_from' => date('Y-m-d H:i:s'),
                                'type' => $type,
                                'is_active' => ($type == 'all') ? true : false,
                                'created_by' => $organization->owner_id,
                                'added_through' => 'system',
                                'platform_type' => '["books"]',
                            ];
                            OrganizationPdfTemplate::create($data);
                        }
                    }
                }

            }
        }
    }
}
