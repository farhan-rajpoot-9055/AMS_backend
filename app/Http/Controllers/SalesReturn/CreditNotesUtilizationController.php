<?php

namespace App\Http\Controllers\SalesReturn;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreditNoteUtilization\CreditNotesUtilizationInvoice;
use App\Services\SalesReturn\CreditNotesUtilizationService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use PDOException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class CreditNotesUtilizationController extends Controller
{
    private $creditNotesUtilizationService;

    /**
     * CreditNotesController constructor
     */
    public function __construct()
    {
        $this->creditNotesUtilizationService = new CreditNotesUtilizationService();
    }


    /**
     * get credit utilize create data from invoice
     * api: get/ creditutilize/{id}/create/invoice
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function creditUtilizeCreateFromInvoice($id)
    {
        try {
            return response()->json($this->creditNotesUtilizationService->getCreditUtilizeCreateDataFromInvoice($id)
            );
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    /**
     * get credit utilize create data from credit notes
     * api: get/ creditutilize/{id}/create/credit
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function creditUtilizeCreateFromCredit($id)
    {
        try {
            return response()->json($this->creditNotesUtilizationService->getCreditUtilizeCreateDataFromCreditNote($id)
            );
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    /**
     * store credit utilize data
     * api: post/ creditutilize
     *
     * @return JsonResponse
     */
    public function store(CreditNotesUtilizationInvoice $request)
    {
        try {
            $creditNote = $this->creditNotesUtilizationService->store($request->all());
            return response()->json(["message" => "Credits have been applied successfully.", "data" => $creditNote]);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (PDOException $e) {
            DB::rollBack();
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }
    }


    /**
     * get credit utilize details
     * api: get/ creditutilize/{id}
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function show($id)
    {
        try {
            return response()->json($this->creditNotesUtilizationService->show($id));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }
    }


    /**
     * delete credit utilize
     * api: delete/ creditutilize/{id}
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function destroy($id)
    {
        try {
            $this->creditNotesUtilizationService->destroy($id);
            return response()->json(['message' => 'Credit Utilize deleted successfully.']);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }
}
