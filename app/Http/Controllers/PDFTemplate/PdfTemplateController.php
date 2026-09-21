<?php

namespace App\Http\Controllers\PDFTemplate;

use App\Services\PDFTemplate\PdfTemplateService;
use DB;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;

class PdfTemplateController extends Controller
{

    /**
     * @var pdfTemplateService
     */
    private $pdfTemplateService;



    /**
     * PurchaseOrderController constructor.
     */
    public function __construct()
    {
        $this->pdfTemplateService = new PdfTemplateService();

    }
    /**
     * PDF generate
     *
     * @param integer $slug
     * @param Request $request
     * @return JsonResponse
     */
    public function getSamplePdfPrint(Request $request, $slug)
    {
        try {

          return response()->json(base64_encode($this->pdfTemplateService->getSamplePdfPrint($slug)));

        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }
}
