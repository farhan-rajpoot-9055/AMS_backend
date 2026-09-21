<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\Dashboard\DashboardService;
use Exception;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    private $dashboardService;

    public function __construct()
    {
        $this->dashboardService = new DashboardService();
    }

    /**
     * Dashboard overview
     *
     * @return JsonResponse
     */
    public function overview()
    {
        try {
            return response()->json($this->dashboardService->overview());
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
     * Dashboard Invoice
     *
     * @return JsonResponse
     */
    public function invoice()
    {
        try {
            return response()->json($this->dashboardService->invoice());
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
     * Dashboard bill
     *
     * @return JsonResponse
     */
    public function bill()
    {
        try {
            return response()->json($this->dashboardService->bill());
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
     * Dashboard inventory
     *
     * @return JsonResponse
     */
    public function inventory()
    {
        try {
            return response()->json($this->dashboardService->inventory());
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
     * Dashboard top selling items
     *
     * @param string $dateRange
     * @param string $filter
     * @return JsonResponse
     */
    public function topSellingItems(Request $request,$dateRange,$filter)
    {
        try {
            return response()->json($this->dashboardService->topSellingItems($dateRange,$filter,$request->all()));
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
     * Dashboard purchase order
     *
     * @param string $dateRange
     * @return JsonResponse
     */
    public function purchaseOrder($dateRange)
    {
        try {
            return response()->json($this->dashboardService->purchaseOrder($dateRange));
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
     * Dashboard sales order
     *
     * @param string $dateRange
     * @return JsonResponse
     */
    public function salesOrder($dateRange)
    {
        try {
            return response()->json($this->dashboardService->salesOrder($dateRange));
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
     * Dashboard sales order summary
     *
     * @param string $dateRange
     * @return JsonResponse
     */
    public function estimatesSummary(Request $request,$dateRange)
    {
        try {
            return response()->json($this->dashboardService->estimatesSummary($dateRange,$request->all()));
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
     * Dashboard sales order information
     *
     * @param string $dateRange
     * @return JsonResponse
     */
    public function salesInformation(Request $request,$dateRange)
    {
        try {
            return response()->json($this->dashboardService->salesOrderInformation($dateRange, $request->all()));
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
     * Dashboard sales order information
     *
     * @param string $dateRange
     * @return JsonResponse
     */
    public function estimatesInformation(Request $request,$dateRange)
    {
        try {
            return response()->json($this->dashboardService->estimatesOrderInformation($dateRange, $request->all()));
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
     * Dashboard package information
     *
     * @param string $dateRange
     * @return JsonResponse
     */
    public function packageInformation(Request $request, $dateRange)
    {
        try {
            return response()->json($this->dashboardService->packageInformation($dateRange, $request->all()));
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
     * Dashboard purchase information
     *
     * @param string $dateRange
     * @return JsonResponse
     */
    public function purchaseInformation(Request $request, $dateRange)
    {
        try {
            return response()->json($this->dashboardService->purchaseInformation($dateRange, $request->all()));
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
     * Dashboard receive able invoices information
     *
     * @param string $dateRange
     * @return JsonResponse
     */
    public function receiveAbleInvoices(Request $request,$dateRange)
    {
        try {
            return response()->json($this->dashboardService->receiveAbleInvoices($dateRange,$request->all()));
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
     * Dashboard pay able bills information
     *
     * @param string $dateRange
     * @return JsonResponse
     */
    public function payAbleBills(Request $request,$dateRange)
    {
        try {
            return response()->json($this->dashboardService->payAbleBills($dateRange,$request->all()));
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
     * Dashboard order details
     *
     * @param string $type
     * @return JsonResponse
     */
    public function orderDetails($type)
    {
        try {
            return response()->json($this->dashboardService->orderDetails($type));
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
     * Dashboard top selling customers
     *
     * @param string $dateRange
     * @return JsonResponse
     */
    public function topSellingCustomers(Request $request,$dateRange)
    {
        try {
            return response()->json($this->dashboardService->topSellingCustomers($dateRange,$request->all()));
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
     * Dashboard sales purchase chart
     *
     * @param string $dateRange
     * @return JsonResponse
     */
    public function salesPurchaseChart($dateRange)
    {
        try {
            return response()->json($this->dashboardService->salesPurchaseChart($dateRange));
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
