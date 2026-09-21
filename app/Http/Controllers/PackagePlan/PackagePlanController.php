<?php
namespace App\Http\Controllers\PackagePlan;


use App\Http\Controllers\Controller;
//use PDF;
use App\Http\Requests;
use App\Services\PackagePlan\PackagePlanService;
use App\Services\PackagePlan\PaymentService;
use Illuminate\Http\Request;

//use Symfony\Component\HttpKernel\ExceptionHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Illuminate\Support\Facades\DB;


class PackagePlanController extends Controller
{


    protected $paymentService;
    protected $packagePlanService;
    /**
     * packageController constractor
     */
    public function __construct()
    {
        $this->paymentService = new PaymentService();
        $this->packagePlanService = new PackagePlanService();
    }

    /**
     * @return \Illuminate\Http\JsonResponse
     */
    public function getPackagePlans($id)
    {
        try {
            return response()->json($this->packagePlanService->getPackagePlans($id));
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
     * get package details
     * api: get/ packages/{id}
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function setOrganizationPackage(Request $request, $oranization_id, $package_id)
    {
        try {
            return response()->json($this->packagePlanService->setOrganizationPackage($request->all(),$oranization_id,$package_id));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }
    }

    public function setPackagePageVisibility($id){
        try {
            return response()->json($this->packagePlanService->setPackagePageVisibility($id));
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
    /* public function getPackagePlans($id)
    {
        try {
            return response()->json($this->packagePlanService->getPackagePlans($id));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }
    }*/
}
