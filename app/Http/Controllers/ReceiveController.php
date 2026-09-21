<?php

namespace App\Http\Controllers;

use DB;
use App\Http\Controllers\Controller;
use App\Services\Receive\ReceiveService;
use App\Http\Requests\Receive\PurchaseOrderReceiveStoreRequest;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ReceiveController extends Controller
{
    /**
     * @var ReceiveService
     */
    private $receiveService;

    /**
     * PurchaseOrderController constructor.
     */
    public function __construct()
    {
        $this->receiveService = new ReceiveService();
    }

    /**
     * Returns the purchase order receives
     *
     * @param $purchaseOrderId
     * @return \Illuminate\Http\JsonResponse
     */
    public function getPurchaseOrderReceives($purchaseOrderId)
    {
        try {
            return response()->json($this->receiveService->getPurchaseOrderReceives($purchaseOrderId));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'trace' => $e->getTrace()
                ], 500);
            }
            return response()->json("Oops! Something went wrong.", 500);
        }
    }

    /**
     * Returns the necessary data for receive creation
     *
     * @param null $purchaseOrderId
     * @return \Illuminate\Http\JsonResponse
     */
    public function purchaseOrderReceiveCreate($purchaseOrderId = null)
    {
        try {
            return response()->json($this->receiveService->getPurchaseOrderReceiveCreateData($purchaseOrderId));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'trace' => $e->getTrace()
                ], 500);
            }
            return response()->json("Oops! Something went wrong.", 500);
        }
    }

    /**
     * Stores the purchase order receive
     *
     * @param PurchaseOrderReceiveStoreRequest $request
     * @param $purchaseOrderId
     * @return \Illuminate\Http\JsonResponse
     */
    public function purchaseOrderReceiveStore(PurchaseOrderReceiveStoreRequest $request, $purchaseOrderId)
    {
        try {
            return response()->json([
                'message' => 'Purchase order receive stored successfully.',
                'data' => $this->receiveService->purchaseOrderReceiveStore($request->all(), $purchaseOrderId)
            ], 201);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\PDOException $e) {
            DB::rollBack();
            if (config('app.debug')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'trace' => $e->getTrace()
                ], 500);
            }
            return response()->json(['message' => 'Oops! Something went wrong.'], 500);
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'trace' => $e->getTrace()
                ], 500);
            }
            return response()->json("Oops! Something went wrong.", 500);
        }
    }

    /**
     * Destroys a particular receive
     *
     * @param $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy($id)
    {
        try {
            $this->receiveService->destroy($id);
            return response()->json(['message' => 'Receive deleted successfully.'], 200);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\PDOException $e) {
            DB::rollBack();
            if (config('app.debug')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'trace' => $e->getTrace()
                ], 500);
            }
            return response()->json(['message' => 'Oops! Something went wrong.'], 500);
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'trace' => $e->getTrace()
                ], 500);
            }
            return response()->json("Oops! Something went wrong.", 500);
        }
    }

}
