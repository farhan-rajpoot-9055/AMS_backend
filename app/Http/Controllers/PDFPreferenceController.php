<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\PDFPreferenceService;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class PDFPreferenceController extends Controller
{
    protected $pdfPreferenceService;

    /**
     * PreferenceController constructor
     */
    public function __construct()
    {
        $this->pdfPreferenceService = new PDFPreferenceService();
    }

    /**
     * get pdf general preference
     * api: get/ preferences/salesorder
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getPdfTemplates()
    {
        try {
            return response()->json($this->pdfPreferenceService->getPdfTemplates());
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }
    }



    /**
     * update organization pdf preference
     * api: put/ preferences/general
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updatePdfTemplates(Request $request)
    {
        try {
            $this->pdfPreferenceService->updatePdfTemplates($request->all());
            return response()->json(["message" => "Pdf template updated successfully."]);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\PDOException $e) {
            DB::rollBack();
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }
    }

    /**
     * update organization pdf preference history
     * api: put/ preferences/general
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getPdfTemplatesHistory()
    {
        try {
            return response()->json($this->pdfPreferenceService->getPdfTemplatesHistory());
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\PDOException $e) {
            DB::rollBack();
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }
    }
}
