<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\NumberPreference\AllPreferenceRequest;
use App\Http\Requests\NumberPreference\EstimatesPreferenceRequest;
use App\Services\NumberPreferenceService;
use App\Http\Requests\NumberPreference\SalesOrderPreferenceRequest;
use App\Http\Requests\NumberPreference\PackagePreferenceRequest;
use App\Http\Requests\NumberPreference\ShipmentPreferenceRequest;

use DB;
use App\Http\Requests\NumberPreference\PurchaseOrderPreferenceRequest;
use App\Http\Requests\NumberPreference\InvoicePreferenceRequest;
use App\Http\Requests\NumberPreference\BillPreferenceRequest;
use App\Http\Requests\NumberPreference\SalesReturnPreferenceRequest;
use App\Http\Requests\NumberPreference\ReturnReceivePreferenceRequest;
use App\Http\Requests\NumberPreference\CreditNotePreferenceRequest;
use App\Http\Requests\NumberPreference\ReceivePreferenceRequest;

use App\Http\Requests\NumberPreference\StockPreferenceRequest;
use App\Http\Requests\NumberPreference\SkuPreferenceRequest;
use App\Http\Requests\NumberPreference\DiscountPreferenceRequest;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

class NumberPreferenceController extends Controller
{
    protected $preferenceService;

    /**
     * PreferenceController constructor
     */
    public function __construct()
    {
        $this->preferenceService = new NumberPreferenceService;
    }

    /**
     * get all preferences
     * api: get/ numberPreferences/all
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getAllPreferences()
    {
        try {
            return response()->json($this->preferenceService->getAll());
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
     * update all preference
     * api: put/ numberPreferences/all
     *
     * @param AllPreferenceRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateAllPreference(AllPreferenceRequest $request)
    {
        try {
            $this->preferenceService->updateAllPreference($request->all());
            return response()->json(["message" => "Prefix preference updated successfully."]);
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
     * get sales order preference
     * api: get/ numberPreferences/salesorder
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
     * update sales order preference
     * api: put/ numberPreferences/salesorder
     *
     * @param SalesOrderPreferenceRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateSalesOrderPreference(SalesOrderPreferenceRequest $request)
    {
        try {
            $this->preferenceService->updateSalesOrderPreference($request->all());
            return response()->json(["message" => "Sales order Prefix preference updated successfully."]);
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
     * get package preference
     * api: get/ numberPreferences/package
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getPackagePreference()
    {
        try {
            return response()->json($this->preferenceService->getPackagePreference());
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
     * update package preference
     * api: put/ numberPreferences/package
     *
     * @param PackagePreferenceRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updatePackagePreference(PackagePreferenceRequest $request)
    {
        try {
            $this->preferenceService->updatePackagePreference($request->all());
            return response()->json(["message" => "Package Prefix preference updated successfully."]);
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
     * get shipment preference
     * api: get/ numberPreferences/shipment
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getShipmentPreference()
    {
        try {
            return response()->json($this->preferenceService->getShipmentPreference());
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
     * update shipment preference
     * api: put/ numberPreferences/shipment
     *
     * @param ShipmentPreferenceRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateShipmentPreference(ShipmentPreferenceRequest $request)
    {
        try {
            $this->preferenceService->updateShipmentPreference($request->all());
            return response()->json(["message" => "Shipment Prefix preference updated successfully."]);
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
     * api: get/ numberPreferences/invoice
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
     * update invoice preference
     * api: put/ numberPreferences/invoice
     *
     * @param InvoicePreferenceRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateInvoicePreference(InvoicePreferenceRequest $request)
    {
        try {
            $this->preferenceService->updateInvoicePreference($request->all());
            return response()->json(["message" => "Invoice Prefix preference updated successfully."]);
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
     * api: get/ numberPreferences/purchaseorder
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
     * api: put/ numberPreferences/purchaseorder
     *
     * @param PurchaseOrderPreferenceRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updatePurchaseOrderPreference(PurchaseOrderPreferenceRequest $request)
    {
        try {
            $this->preferenceService->updatePurchaseOrderPreference($request->all());
            return response()->json(["message" => "Purchase order Prefix preference updated successfully."]);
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
     * get bill preference
     * api: get/ numberPreferences/bill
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
     * update bill preference
     * api: put/ numberPreferences/bill
     *
     * @param BillPreferenceRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateBillPreference(BillPreferenceRequest $request)
    {
        try {
            $this->preferenceService->updateBillPreference($request->all());
            return response()->json(["message" => "Bill Prefix preference updated successfully."]);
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
     * get Sales Return preference
     * api: get/ numberPreferences/salesreturn
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getSalesReturnPreference()
    {
        try {
            return response()->json($this->preferenceService->getSalesReturnPreference());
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
     * update Sales Return preference
     * api: put/ numberPreferences/salesreturn
     *
     * @param SalesReturnPreferenceRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateSalesReturnPreference(SalesReturnPreferenceRequest $request)
    {
        try {
            $this->preferenceService->updateSalesReturnPreference($request->all());
            return response()->json(["message" => "Sales Return Prefix preference updated successfully."]);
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
     * get Return Receive preference
     * api: get/ numberPreferences/returnreceive
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getReturnReceivePreference()
    {
        try {
            return response()->json($this->preferenceService->getReturnReceivePreference());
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
     * update Return Receive preference
     * api: put/ numberPreferences/returnreceive
     *
     * @param ReturnReceivePreferenceRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateReturnReceivePreference(ReturnReceivePreferenceRequest $request)
    {
        try {
            $this->preferenceService->updateReturnReceivePreference($request->all());
            return response()->json(["message" => "Return Receive Prefix preference updated successfully."]);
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
     * get Credit Note preference
     * api: get/ numberPreferences/creditnote
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getCreditNotePreference()
    {
        try {
            return response()->json($this->preferenceService->getCreditNotePreference());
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
     * update Credit Note preference
     * api: put/ numberPreferences/creditnote
     *
     * @param CreditNotePreferenceRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateCreditNotePreference(CreditNotePreferenceRequest $request)
    {
        try {
            $this->preferenceService->updateCreditNotePreference($request->all());
            return response()->json(["message" => "Credit Note Prefix preference updated successfully."]);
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
     * get Receive preference
     * api: get/ numberPreferences/receive
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getReceivePreference()
    {
        try {
            return response()->json($this->preferenceService->getReceivePreference());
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
     * update Receive preference
     * api: put/ numberPreferences/receive
     *
     * @param ReceivePreferenceRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateReceivePreference(ReceivePreferenceRequest $request)
    {
        try {
            $this->preferenceService->updateReceivePreference($request->all());
            return response()->json(["message" => "Receive Prefix preference updated successfully."]);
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
            return response()->json(["message" => "General prefrences saved."]);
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
            return response()->json(["message" => "General prefrences saved."]);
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
    public function getSkuPreference()
    {
        try {
            return response()->json($this->preferenceService->getSkuPreference());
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
     * @param SkuPreferenceRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateSkuPreference(SkuPreferenceRequest $request)
    {
        try {
            $skuTerms = $request->skuTerms;
            $skuFormat = $request->skuFormat;
            $startFrom = $request->startFrom;
            $this->preferenceService->updateSkuPreference($skuFormat, $skuTerms, $startFrom);
            return response()->json(["message" => "SKU preferences saved."]);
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
     * get sales order preference
     * api: get/ numberPreferences/salesorder
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getEstimatesPreference()
    {
        try {
            return response()->json($this->preferenceService->getEstimatesPreference());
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
     * update estimates preference
     * api: put/ numberPreferences/salesorder
     *
     * @param EstimatesPreferenceRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateEstimatesPreference(EstimatesPreferenceRequest $request)
    {
        try {
            $this->preferenceService->updateEstimatesPreference($request->all());
            return response()->json(["message" => "Estimate Prefix preference updated successfully."]);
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

    public function getAllSaleReturnCriteria()
    {
        $criteria = array(array("label" => "Amount", "value" => "amount"), array("label" => "Percentage", "value" => "percent"));
        return response()->json($criteria);
    }

}
