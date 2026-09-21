<?php

namespace App\Http\Middleware;

use App\Models\Organization\Organization;
use App\Services\PreferenceService;
use App\Services\NumberPreferenceService;
use Closure;
use Exception;
use Illuminate\Http\JsonResponse;

class ValidateOrganization
{
    /**
     * Check if the provided token is valid or not
     *
     * @param $request
     * @param Closure $next
     * @return JsonResponse|mixed
     */
    public function handle($request, Closure $next)
    {
        try {
            $organization = $request->header('organization');

                if (!$organization) {
                    return response()->json(['message' => 'Require organization.'], 401);
                }

                $user = auth()->user();

                if (!$user->organizations->contains('organization_id', $organization)) {
                    return response()->json(['message' => 'Invalid organization.'], 401);
                }

                $requestArray = $request->all();
                $requestArray['_current_user'] = $user;
                $requestArray['_current_organization'] = Organization::find($user->current_organization_id);
/*                $requestArray['_current_organization_preference'] = [
                    'sales_order' => with(new PreferenceService())->getSalesOrderPreference()->preferences,
                    'purchase_order' => with(new PreferenceService())->getPurchaseOrderPreference()->preferences,
                    'sales_return_policy' => with(new PreferenceService())->getSalesReturnPolicyPreference()->preferences,
                ];
            _current_organization_prefix_preference
                $requestArray['_current_organization_prefix_preference'] = [
                   'salesorder' => with(new NumberPreferenceService())->getSalesOrderPreference()->preferences,
                    'packages' => with(new NumberPreferenceService())->getPackagePreference()->preferences,
                    'shipment' => with(new NumberPreferenceService())->getShipmentPreference()->preferences,
                    'invoice' => with(new NumberPreferenceService())->getInvoicePreference()->preferences,
                    'purchaseorder' => with(new NumberPreferenceService())->getPurchaseOrderPreference()->preferences,
                    'bill' => with(new NumberPreferenceService())->getBillPreference()->preferences,
                    'salesreturn' => with(new NumberPreferenceService())->getSalesReturnPreference()->preferences,
                    'returnreceive' => with(new NumberPreferenceService())->getReturnReceivePreference()->preferences,
                    'creditnote' => with(new NumberPreferenceService())->getCreditNotePreference()->preferences,
                    'receive' => with(new NumberPreferenceService())->getReceivePreference()->preferences,
                    'invoiceadvancepayment' => with(new NumberPreferenceService())->getAdvanceInvoicePaymentPreference()->preferences,
                    'billadvancepayment' => with(new NumberPreferenceService())->getAdvanceBillPaymentPreference()->preferences,
                ];*/
                $request->replace($requestArray);

                return $next($request);
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'trace' => $e->getTrace()
                ], 422);
            }
            return response()->json(['message' => 'Invalid token.'], 401);
        }
    }
}
