<?php

namespace App\Services\PDFTemplate;

use App\Models\PDFTemplate\GeneralPdfTemplate;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PdfTemplateService
{


    /**
     *  constructor.
     */
    public function __construct()
    {

    }
    public function getSamplePdfPrint($slug)
    {
        $sampleTemplate = GeneralPdfTemplate::where('slug', $slug)->first();
        if (!$sampleTemplate) {
            abort(422, 'Invalid Template');
        }
        $logoBase64 = 'http://s3-us-west-2.amazonaws.com/ims-development/static/media/BMS_logo.png';
        $base64 = 'http://s3-us-west-2.amazonaws.com/ims-development/media/default_pdf_logo.png';

        return \PDF::loadView('sample-invoice-pdf.'.$slug, [
            'base64' => $base64,
            'logoBase64' => $logoBase64,
        ])->download($slug);
    }

}
