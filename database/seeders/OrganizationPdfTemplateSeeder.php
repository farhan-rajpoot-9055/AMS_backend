<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\Organization\Organization;

class OrganizationPdfTemplateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $types = ['all','old','new'];
        $organizations = Organization::all();
        $defaultGeneralPdf = DB::table('general_pdf_templates')->where(['is_default'=>true,'module'=>'invoice'])->first();
        $server = env('APP_SERVER');
        echo "server is ".$server ." \r\n";
        //check if server is live of testing
        if($server && $server == 'live_server'){
            //if server is live never check platform type
            foreach ($organizations as $organization){
                echo $organization->id . " " .$organization->name." pdf preference start \r\n";
                foreach ($types as $type){
                    $invTemplate1All = DB::table('organization_pdf_templates')->where(['general_pdf_template_id'=>$defaultGeneralPdf->id,
                        'module'=>'invoice','type'=>$type,'organization_id' => $organization->id])->first();
                    if(!$invTemplate1All){
                        $data = [
                            'organization_id' => $organization->id,
                            'general_pdf_template_id'=>$defaultGeneralPdf->id,
                            'module' => 'invoice',
                            'active_from' => date('Y-m-d H:i:s'),
                            'type' => $type,
                            'is_active' => ($type == 'all') ? true : false,
                            'created_by' => $organization->owner_id,
                            'added_through' => 'system',
                            'platform_type' => '["ims"]',
                        ];
                        DB::table('organization_pdf_templates')->insert($data);
                        echo 'Organization Pdf template entry created with type ' .$type. ' with organization is '.$organization->id." :) \r\n" ;
                    }else{
                        continue;
                    }
                }
                echo $organization->id . " " .$organization->name." pdf preference completed \r\n";
            }
        }else{
            //if server is not live check platform type
            foreach ($organizations as $organization){
                echo $organization->id . " " .$organization->name." pdf preference start \r\n";

                //if organization platform type is ["ims"] then create entries with platform type ["ims"]
                if($organization->platform_type == 'ims' || $organization->platform_type == '["ims"]') {
                    echo "organization type is IMS \r\n";

                    foreach ($types as $type){
                        $invTemplate1Allims = DB::table('organization_pdf_templates')->where(['general_pdf_template_id' => $defaultGeneralPdf->id,
                            'module' => 'invoice', 'type' => $type, 'platform_type' => '["ims"]','organization_id' => $organization->id])->first();
                        if (!$invTemplate1Allims) {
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
                            DB::table('organization_pdf_templates')->insert($data);
                            echo 'Organization Pdf template entry created with type ' . $type . ' with organization is ' . $organization->id . " with platform IMS:) \r\n";
                        } else {
                            continue;
                        }
                    }
                }
                //if organization platform type is ["books"] create entries with platform type ["books"]
                elseif($organization->platform_type == '["books"]') {
                    echo "organization type is BMS \r\n";
                    foreach ($types as $type) {
                        $invTemplate1Allims = DB::table('organization_pdf_templates')->where(['general_pdf_template_id' => $defaultGeneralPdf->id,
                            'module' => 'invoice', 'type' => $type, 'platform_type' => '["books"]','organization_id' => $organization->id])->first();
                        if (!$invTemplate1Allims) {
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
                            DB::table('organization_pdf_templates')->insert($data);
                            echo 'Organization Pdf template entry created with type ' . $type . ' with organization is ' . $organization->id . " with platform Books:) \r\n";
                        } else {
                            continue;
                        }
                    }
                }
                //if organization platform type is ["ims","books"] create separate entries with platform type ["ims"] and ["books"]
                elseif($organization->platform_type == '["ims","books"]') {
                    echo "organization type is IMS and BMS \r\n";
                    foreach ($types as $type) {
                        $invTemplate1AllIms = DB::table('organization_pdf_templates')->where(['general_pdf_template_id' => $defaultGeneralPdf->id,
                            'module' => 'invoice', 'type' => $type, 'platform_type' => '["ims"]','organization_id' => $organization->id])->first();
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
                            DB::table('organization_pdf_templates')->insert($data);
                            echo 'Organization Pdf template entry created with type ' . $type . ' with organization is ' . $organization->id . " with platform IMS:) \r\n";

                        }
                        $invTemplate1AllBms = DB::table('organization_pdf_templates')->where(['general_pdf_template_id' => $defaultGeneralPdf->id,
                            'module' => 'invoice', 'type' => $type, 'platform_type' => '["books"]','organization_id' => $organization->id])->first();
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
                            DB::table('organization_pdf_templates')->insert($data);
                            echo 'Organization Pdf template entry created with type ' . $type . ' with organization is ' . $organization->id . " with platform Books:) \r\n";

                        }
                    }
                }
                echo $organization->id . " " .$organization->name." pdf preference completed \r\n";
            }
        }
    }
}
