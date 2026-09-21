<?php

namespace App\Models\PDFTemplate;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;


class GeneralPdfTemplate extends BaseModel
{
    use SoftDeletes;

    protected $table = 'general_pdf_templates';
    
    protected $fillable = [ 'name', 'slug', 'module', 'is_active', 'is_default', 'image_url', 'sort_order', 'created_by', 'file_added' ];

}
