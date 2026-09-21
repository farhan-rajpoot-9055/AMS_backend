<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class GeneralPdfTemplateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $invTemplate1 = DB::table('general_pdf_templates')->where(['slug'=>'template_1','module'=>'invoice'])->first();
        if(!$invTemplate1){
            $data = [
                'name' => 'Template 1',
                'slug' => 'template_1',
                'module' => 'invoice',
                'is_active' => true,
                'is_default' => true,
                'file_added' => true,
                'image_url' => 'https://s3.us-west-2.amazonaws.com/ims-development/static/media/invoices_templates/template_1.jpg',
                'sort_order' => '0',
                'created_by' => 1,
            ];
            DB::table('general_pdf_templates')->insert($data);
            echo "Invoice Template 1 entry created :) \r\n";
        }
        $invTemplate2 = DB::table('general_pdf_templates')->where(['slug'=>'template_2','module'=>'invoice'])->first();
        if(!$invTemplate2){
            $data = [
                'name' => 'Template 2',
                'slug' => 'template_2',
                'module' => 'invoice',
                'is_active' => true,
                'is_default' => false,
                'file_added' => true,
                'image_url' => 'https://s3.us-west-2.amazonaws.com/ims-development/static/media/invoices_templates/template_2.jpg',
                'sort_order' => '1',
                'created_by' => 1,
            ];
            DB::table('general_pdf_templates')->insert($data);
            echo "Invoice Template 2 entry created :) \r\n";
        }
        $invTemplate3 = DB::table('general_pdf_templates')->where(['slug'=>'template_4','module'=>'invoice'])->first();
        if(!$invTemplate3){
            $data = [
                'name' => 'Template 3',
                'slug' => 'template_3',
                'module' => 'invoice',
                'is_active' => true,
                'is_default' => false,
                'file_added' => true,
                'image_url' => 'https://s3.us-west-2.amazonaws.com/ims-development/static/media/invoices_templates/template_3.jpg',
                'sort_order' => '2',
                'created_by' => 1,
            ];
            DB::table('general_pdf_templates')->insert($data);
            echo "Invoice Template 3 entry created :) \r\n";
        }
        $invTemplate4 = DB::table('general_pdf_templates')->where(['slug'=>'template_4','module'=>'invoice'])->first();
        if(!$invTemplate4){
            $data = [
                'name' => 'Template 4',
                'slug' => 'template_4',
                'module' => 'invoice',
                'is_active' => true,
                'is_default' => false,
                'file_added' => true,
                'image_url' => 'https://s3.us-west-2.amazonaws.com/ims-development/static/media/invoices_templates/template_4.jpg',
                'sort_order' => '3',
                'created_by' => 1,
            ];
            DB::table('general_pdf_templates')->insert($data);
            echo "Invoice Template 4 entry created :) \r\n";
        }
        $invTemplate5 = DB::table('general_pdf_templates')->where(['slug'=>'template_5','module'=>'invoice'])->first();
        if(!$invTemplate5){
            $data = [
                'name' => 'Template 5',
                'slug' => 'template_5',
                'module' => 'invoice',
                'is_active' => true,
                'is_default' => false,
                'file_added' => true,
                'image_url' => 'https://s3.us-west-2.amazonaws.com/ims-development/static/media/invoices_templates/template_5.jpg',
                'sort_order' => '4',
                'created_by' => 1,
            ];
            DB::table('general_pdf_templates')->insert($data);
            echo "Invoice Template 5 entry created :) \r\n";
        }

    }
}
