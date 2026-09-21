<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\Preference\BillPreferenceRequest;
use App\Http\Requests\Preference\DashboardPreferenceRequest;
use App\Http\Requests\Preference\GeneralPreferenceRequest;
use App\Http\Requests\Preference\PdfSettingsPreferenceRequest;
use App\Services\Modules\ModulesPermissionsService;
use App\Services\PreferenceService;
use App\Http\Requests\Preference\SalesOrderPreferenceRequest;
use App\Http\Requests\Preference\EstimatesPreferenceRequest;
use App\Http\Requests\Preference\PurchaseOrderPreferenceRequest;
use App\Http\Requests\Preference\DiscountPreferenceRequest;
use App\Http\Requests\Preference\InvoicePreferenceRequest;
use App\Http\Requests\Preference\StockPreferenceRequest;
use App\Http\Requests\Preference\SalesReturnPolicyPreferenceRequest;
use App\Http\Requests\Preference\InternetConnectivityPreferenceRequest;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class PreferenceController extends Controller
{
    protected $preferenceService;
    protected $modulesPermissionsService;
    /**
     * PreferenceController constructor
     */
    public function __construct()
    {
        $this->preferenceService = new PreferenceService;
        $this->modulesPermissionsService = new ModulesPermissionsService;
    }

    /**
     * get sales order preference
     * api: get/ preferences/salesorder
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getSalesOrderPreference()
    {
        try {
            return response()->json($this->preferenceService->getSalesOrderPreference());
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
     * get estimate preference
     * api: get/ preferences/salesorder
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getEstimatePreference()
    {
        try {
            return response()->json($this->preferenceService->getEstimatePreference());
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
     * update estimate preference
     * api: put/ preferences/salesorder
     *
     * @param EstimatesPreferenceRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateEstimatePreference(EstimatesPreferenceRequest $request)
    {
        try {
            $this->preferenceService->updateEstimatePreference($request->all());
            return response()->json(["message" => "Estimate preference updated successfully."]);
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
     * update sales order preference
     * api: put/ preferences/salesorder
     *
     * @param SalesOrderPreferenceRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateSalesOrderPreference(SalesOrderPreferenceRequest $request)
    {
        try {
            $this->preferenceService->updateSalesOrderPreference($request->all());
            return response()->json(["message" => "Sales order preference updated successfully."]);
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
     * get purchase order preference
     * api: get/ preferences/purchaseorder
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getPurchaseOrderPreference()
    {
        try {
            return response()->json($this->preferenceService->getPurchaseOrderPreference());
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
     * update purchase order preference
     * api: put/ preferences/purchaseorder
     *
     * @param PurchaseOrderPreferenceRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updatePurchaseOrderPreference(PurchaseOrderPreferenceRequest $request)
    {
        try {
            $this->preferenceService->updatePurchaseOrderPreference($request->all());
            return response()->json(["message" => "Purchase order preference updated successfully."]);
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
     * get discount preferemnce
     * api: get/ preferences/discount
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getDiscountPreference()
    {
        try {
            return response()->json($this->preferenceService->getDiscountPreference());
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
     * update discount preference
     * api: put/ preferences/purchaseorder
     *
     * @param DiscountPreferenceRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateDiscountPreference(DiscountPreferenceRequest $request)
    {
        try {
            $this->preferenceService->updateDiscountPreference($request->all());
            return response()->json(["message" => "Discount preference updated successfully."]);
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
     * get invoice preference
     * api: get/ preferences/invoice
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getInvoicePreference()
    {
        try {
            return response()->json($this->preferenceService->getInvoicePreference());
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        };
    }

    /**
     * get bill preference
     * api: get/ preferences/bill
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getBillPreference()
    {
        try {
            return response()->json($this->preferenceService->getBillPreference());
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        };
    }

    /**
     * update invoice preference
     * api: put/ preferences/invoice
     *
     * @param InvoicePreferenceRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateInvoicePreference(InvoicePreferenceRequest $request)
    {
        try {
            $this->preferenceService->updateInvoicePreference($request->all());
            return response()->json(["message" => "Invoice preference updated successfully."]);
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
     * update bill preference
     * api: put/ preferences/bill
     *
     * @param BillPreferenceRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateBillPreference(BillPreferenceRequest $request)
    {
        try {
            $this->preferenceService->updateBillPreference($request->all());
            return response()->json(["message" => "Bill preference updated successfully."]);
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
     * get stock preference
     * api: get/ preferences/stock
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getStockPreference()
    {
        try {
            return response()->json($this->preferenceService->getStockPreference());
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
     * update stock preference
     * api: put/ preferences/stock
     *
     * @param StockPreferenceRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateStockPreference(StockPreferenceRequest $request)
    {
        try {
            $this->preferenceService->updateStockPreference($request->all());
            return response()->json(["message" => "Inventory preference updated successfully."]);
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
     * get Sale Return Policy preference
     * api: get/ preferences/salereturnpolicy
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getSaleReturnPolicyPreference()
    {
        try {
            return response()->json($this->preferenceService->getSalesReturnPolicyPreference());
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }
    }

    public function getAllSaleReturnCriteria()
    {
        $criteria = array(array("label" => "Amount", "value" => "amount"), array("label" => "Percentage", "value" => "percent"));
        return response()->json($criteria);
    }

    /**
     * update Sale Return Policy preference
     * api: put/ preferences/salereturnpolicy
     *
     * @param SalesReturnPolicyPreferenceRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateSaleReturnPolicyPreference(SalesReturnPolicyPreferenceRequest $request)
    {
        try {
            $this->preferenceService->updateSalesReturnPolicyPreference($request->all());
            return response()->json(["message" => "Credit Note Deduction Policy preference updated successfully."]);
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
     * get Pdf Settings Preference
     * api: get/ preferences/pdfsettings
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getPdfSettingsPreference()
    {
        try {
            return response()->json($this->preferenceService->getPdfSettingsPreference());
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
     * update Pdf Settings preference
     * api: put/ preferences/pdfsettings
     *
     * @param PdfSettingsPreferenceRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updatePdfSettingsPreference(PdfSettingsPreferenceRequest $request)
    {
        try {
            $this->preferenceService->updatePdfSettingsPreference($request->all());
            return response()->json(["message" => "Pdf Settings preference updated successfully."]);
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
     * get general preference (Stock & Discount)
     * api: get/ preferences/general
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getGeneralPreference()
    {
        try {
            return response()->json($this->preferenceService->getGeneralPreference());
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
     * get general Modules preference
     * api: get/ preferences/general_modules
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getGeneralModulesPreference()
    {
        try {
            return response()->json($this->modulesPermissionsService->getGeneralModulesPreference());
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
     * update general Modules preference
     * api: put/ preferences/general_modules
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateGeneralModulesPreference(Request $request)
    {
        try {
            return response()->json($this->modulesPermissionsService->updateGeneralModulesPreference($request->all()));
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
     * get dashboard preference
     * api: get/ preferences/dashboard
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getDashboardPreference()
    {
        try {
            return response()->json($this->preferenceService->getDashboardPreference());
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
     * update dashboard preference
     * api: put/ preferences/dashboard
     *
     * @param DashboardPreferenceRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateDashboardPreference(DashboardPreferenceRequest $request)
    {
        try {
            $this->preferenceService->updateDashboardPreference($request->all());
            return response()->json(["message" => "Dashboard preference updated successfully."]);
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
     * update general preference
     * api: put/ preferences/general
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateGeneralPreference(GeneralPreferenceRequest $request)
    {
        try {
            $this->preferenceService->updateGeneralPreference($request->all());
            return response()->json(["message" => "General preference updated successfully."]);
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
     * get Internet Connectivity preference
     * api: get/ preferences/internetconnectivity
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getInternetConnectivityPreference()
    {
        try {
            return response()->json($this->preferenceService->getInternetConnectivityPreference());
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
     * update internet connectivity preference
     * api: put/ preferences/internetconnectivity
     *
     * @param InternetConnectivityPreferenceRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateInternetConnectivityPreference(InternetConnectivityPreferenceRequest $request)
    {
        try {
            $this->preferenceService->updateInternetConnectivityPreference($request->all());
            return response()->json(["message" => "Internet Connectivity preference updated successfully."]);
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
     * get Role preference
     * api: get/ preferences/rolesrequest
     *
     * @return \Illuminate\Http\JsonResponse
     */

     public function getRolePreferences()
     {
         try {
             return response()->json($this->preferenceService->getRolePreference());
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
