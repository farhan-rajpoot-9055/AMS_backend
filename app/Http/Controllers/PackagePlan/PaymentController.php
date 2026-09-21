<?php
namespace App\Http\Controllers\PackagePlan;


use App\Http\Controllers\Controller;
//use PDF;
use App\Http\Requests;
use App\Services\PackagePlan\PackagePlanService;
use App\Services\PackagePlan\PaymentService;
use App\Services\PackagePlan\PayPalService;
use Illuminate\Http\Request;

//use Symfony\Component\HttpKernel\ExceptionHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Illuminate\Support\Facades\DB;


class PaymentController extends Controller
{


    protected $paymentService;
    protected $payPalService;
    protected $packagePlanService;
    /**
     * packageController constractor
     */
    public function __construct()
    {
        $this->paymentService = new PaymentService();
        $this->payPalService = new PayPalService();
        $this->packagePlanService = new PackagePlanService();
    }

    /**
     * get package details
     * api: get/ packages/{id}
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function payWithPaypal(Request $request)
    {
        try {
            return response()->json($this->paymentService->payWithPaypal($request->all()));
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
     * @return \Illuminate\Http\JsonResponse
     */
    public function payWithStripe(Request $request){
        try {
            return response()->json($this->paymentService->payWithStripe($request->all()));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }
    }
    public function handleStripeResponse(Request $request){
        try {
            return response()->json($this->paymentService->retrieveStripeSeesion($request));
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
     * @return \Illuminate\Http\JsonResponse
     */
    public function getPaymentStatus(Request $request)
    {
        try {
            return response()->json($this->paymentService->getPaymentStatus($request));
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
     * @return \Illuminate\Http\JsonResponse
     */
    public function GetAccessToken()
    {
        try {
            return response()->json($this->payPalService->GetAccessToken());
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
     * @return \Illuminate\Http\JsonResponse
     */
    public function getAllTransactions()
    {
        try {
            return response()->json($this->payPalService->getAllTransactions('I-MU8F5ALC020S','2020-09-01','2020-12-29'));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }
    }
}
