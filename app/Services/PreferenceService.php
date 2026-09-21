<?php

namespace App\Services;

use App\Models\Currency\Currency;
use App\Models\Currency\GlobalCurrency;
use App\Models\Preference;
use App\Models\Organization\Organization;
use Illuminate\Support\Facades\DB;

class PreferenceService
{
    /**
     * get sales order preference
     *
     * @return mixed
     */
    public function getSalesOrderPreference()
    {
        $userId = request()->get('_current_user')->id;
        $organizationId = request()->get('_current_user')->current_organization_id;
        $preference = Preference::where('type', 'salesorder')->where('organization_id', $organizationId)
            ->WhereJsonContains('platform_type',config('app.platformtype_name'))->first();
        if($preference) {
            $preference->preferences = json_decode($preference->preferences);
            return $preference;
        }else{
            $preference = Preference::create(
                with(new OrganizationService())->getDefaultSalesOrderPreferencesArray($userId, $organizationId)
            );
            $preference->preferences = json_decode($preference->preferences);
        }
        return $preference;
    }
    /**
     * get Estimate preference
     *
     * @return mixed
     */
    public function getEstimatePreference()
    {
        $userId = request()->get('_current_user')->id;
        $organizationId = request()->get('_current_user')->current_organization_id;
        $preference = Preference::where('type', 'estimates')->where('organization_id', $organizationId)
            ->WhereJsonContains('platform_type',config('app.platformtype_name'))->first();
        if($preference) {
            $preference->preferences = json_decode($preference->preferences);
            return $preference;
        }else{
            $preference = Preference::create(
                with(new OrganizationService())->getDefaultEstimatesPreferencesArray($userId, $organizationId)
            );
            $preference->preferences = json_decode($preference->preferences);
        }
        return $preference;
    }

    /**
     * get purcahse order preference
     *
     * @return mixed
     */
    public function getPurchaseOrderPreference()
    {
        $userId = request()->get('_current_user')->id;
        $organizationId = request()->get('_current_user')->current_organization_id;
        $preference = Preference::where('type', 'purchaseorder')->where('organization_id', $organizationId)
            ->WhereJsonContains('platform_type',config('app.platformtype_name'))->first();
        if($preference) {
            $preference->preferences = json_decode($preference->preferences);
            return $preference;
        }else{
            $preference = Preference::create(
                with(new OrganizationService())->getDefaultPurchaseOrderPreferencesArray($userId, $organizationId)
            );
            $preference->preferences = json_decode($preference->preferences);
        }
        return $preference;
    }

    /**
     * get discount preference
     *
     * @return mixed
     */
    public function getDiscountPreference()
    {
        $userId = request()->get('_current_user')->id;
        $organizationId = request()->get('_current_user')->current_organization_id;
        $preference = Preference::where('type', 'discount')->where('organization_id',$organizationId)
            ->WhereJsonContains('platform_type',config('app.platformtype_name'))->first();
        if($preference) {
            $preference->preferences = json_decode($preference->preferences);
            return $preference;
        }else{
            $preference = Preference::create(
                with(new OrganizationService())->getDefaultDiscountPreferencesArray($userId, $organizationId)
            );
            $preference->preferences = json_decode($preference->preferences);
        }
        return $preference;
    }

    /**
     * get invoice preference
     *
     * @return mixed
     */
    public function getInvoicePreference()
    {
        $userId = request()->get('_current_user')->id;
        $organizationId= request()->get('_current_user')->current_organization_id;
        $preference = Preference::where('type', 'invoice')->where('organization_id',$organizationId)
            ->WhereJsonContains('platform_type',config('app.platformtype_name'))->first();
        if($preference) {
            $preference->preferences = json_decode($preference->preferences);
            if(!isset($preference->preferences->show_sales_rep_record) || $preference->preferences->show_sales_rep_record == null){
                $preference->preferences->show_sales_rep_record = false;
            }
            return $preference;
        }else{
            $preference = Preference::create(
                with(new OrganizationService())->getDefaultInvoicePreferencesArray($userId, $organizationId)
            );
            $preference->preferences = json_decode($preference->preferences);
            if(!isset($preference->preferences->show_sales_rep_record) || $preference->preferences->show_sales_rep_record == null){
                $preference->preferences->show_sales_rep_record = false;
            }
        }
        return $preference;
    }

    /**
     * get bill preference
     *
     * @return mixed
     */
    public function getBillPreference()
    {
        $userId = request()->get('_current_user')->id;
        $organizationId= request()->get('_current_user')->current_organization_id;
        $preference = Preference::where('type', 'bill')->where('organization_id',$organizationId)
            ->WhereJsonContains('platform_type',config('app.platformtype_name'))->first();
        if($preference) {
            $preference->preferences = json_decode($preference->preferences);
            return $preference;
        }else{
            $preference = Preference::create(
                with(new OrganizationService())->getDefaultBillPreferencesArray($userId, $organizationId)
            );
            $preference->preferences = json_decode($preference->preferences);
        }
        return $preference;
        //return $preference;
    }
    /**
     * get stock preference
     *
     * @return mixed
     */
    public function getStockPreference()
    {
        $userId = request()->get('_current_user')->id;
        $organizationId= request()->get('_current_user')->current_organization_id;
        $organization = Organization::where('id',$organizationId)->first();
        $preference = Preference::where('type', 'stocktracking')->where('organization_id',$organizationId)
            ->WhereJsonContains('platform_type',config('app.platformtype_name'))->first();
        // disable inventory_date on FE if an organization has transactions
        $disabled_inventory_date = !Organization::getCurrencyEditable($organizationId);
        if($preference) {
            $preference->preferences = json_decode($preference->preferences);
            $preference->preferences->inventory_start_date = $organization->inventory_start_date;
            $preference->preferences->disabled_inventory_date = $disabled_inventory_date;
            return $preference;
        }else{
            $preference = Preference::create(
                with(new OrganizationService())->getDefaultStockTrackingPreferencesArray($userId, $organizationId)
            );
            $preference->preferences = json_decode($preference->preferences);
            $preference->preferences->disabled_inventory_date = $disabled_inventory_date;
        }
        return $preference;
    }

    /**
     * get Pdf Settings Preference
     *
     * @return mixed
     */
    public function getPdfSettingsPreference()
    {
        $userId = request()->get('_current_user')->id;
        $organizationId= request()->get('_current_user')->current_organization_id;
        $preference = Preference::where('type', 'pdf_settings')->where('organization_id',$organizationId)
            ->WhereJsonContains('platform_type',config('app.platformtype_name'))->first();
        if($preference) {
            $preference->preferences = json_decode($preference->preferences);
            return $preference;
        }else{
            $preference = Preference::create(
                with(new OrganizationService())->getDefaultPdfSettingsPreferencesArray($userId, $organizationId)
            );
            $preference->preferences = json_decode($preference->preferences);
        }
        return $preference;
    }

    public static function getOrganizationStockPreference($org_id)
    {
        $userId = request()->get('_current_user')->id;
        $preference = Preference::where('type', 'stocktracking')->where('organization_id',$org_id)
            ->WhereJsonContains('platform_type',config('app.platformtype_name'))->first();
        $preference->preferences = json_decode($preference->preferences);
        return $preference;
    }

    /**
     * get sales return policy preference
     *
     * @return mixed
     */
    public function getSalesReturnPolicyPreference()
    {
        $userId = request()->get('_current_user')->id;
        $organizationId = request()->get('_current_user')->current_organization_id;
        $preference = Preference::where('type', 'salereturnpolicy')->where('organization_id', $organizationId)
            ->WhereJsonContains('platform_type',config('app.platformtype_name'))->first();
        if($preference) {
            $preference->preferences = json_decode($preference->preferences);
            if($preference->preferences->status == true){
                return $preference;
            }
        }else{
            $preference = Preference::create(
                with(new OrganizationService())->getDefaultSaleReturnPolicyPreferencesArray($userId, $organizationId)
            );
            $preference->preferences = json_decode($preference->preferences);
        }
        return $preference;
    }

    public static function getOrgSalesReturnPolicyPreference($org_id)
    {
        $userId = request()->get('_current_user')->id;
        $preference = Preference::where('type', 'salereturnpolicy')->where('organization_id', $org_id)
            ->WhereJsonContains('platform_type',config('app.platformtype_name'))->first();
        if($preference) {
            $preference->preferences = json_decode($preference->preferences);
            return $preference;
        }
        return false;
    }

    /**
     * get dashboard preference
     *
     * @param $orgId
     *
     * @return mixed
     */
    public function getDashboardPreference($orgId = null)
    {
        $userId = request()->get('_current_user')->id;
        $organizationId = ($orgId) ? $orgId : request()->get('_current_user')->current_organization_id;
        $preference = Preference::where('type', 'dashboard')->where('organization_id', $organizationId)
            ->WhereJsonContains('platform_type',config('app.platformtype_name'))->first();
        if($preference){
            $preference->preferences = json_decode($preference->preferences);
            return $preference;
        }else{
            $preference = Preference::create(
                with(new OrganizationService())->getDefaultDashboardPreferencesArray($userId, $organizationId)
            );
            $preference->preferences = json_decode($preference->preferences);
        }
        return $preference;
    }

    /**
     * get general preference
     *
     * @return mixed
     */
    public function getGeneralPreference()
    {
        $organizationId= request()->get('_current_user')->current_organization_id;
        $userId = request()->get('_current_user')->id;
        $organization = Organization::where('id', $organizationId)->first();
        $currency = Currency::where('id', $organization->base_currency_id)->where('organization_id',$organizationId)->first();
        $globalCurrency = GlobalCurrency::where('currency_code',$currency->currency_code)->first();
        $currency->global_currency_id = $globalCurrency->id;

        $preference = Preference::where('type', 'general')->where('organization_id', $organizationId)
            ->WhereJsonContains('platform_type',config('app.platformtype_name'))->first();
        if($preference){
            $preference->preferences = json_decode($preference->preferences);
//            return $preference;
        }else{
            $preference = Preference::create(
                with(new OrganizationService())->getDefaultGeneralPreferencesArray($userId, $organizationId)
            );
            $preference->preferences = json_decode($preference->preferences);
        }
        //dd($preference);
        return [
            'preferences' =>  $preference->preferences,
            'time_zone'=>$organization->time_zone,
            'date_format' => $organization->date_format,
            'language' => $organization->language,
            'currency'=>$currency,
            'disabled_currency' => !Organization::getCurrencyEditable($organizationId),
            'all_currency' => GlobalCurrency::orderBy('currency_code', 'asc')->get()
        ];
    }

    public function getInternetConnectivityPreference()
    {
        $userId = request()->get('_current_user')->id;
        $organizationId = request()->get('_current_user')->current_organization_id;
        $preference = Preference::where('type', 'internet_connectivity')->where('organization_id', $organizationId)
            ->WhereJsonContains('platform_type',config('app.platformtype_name'))->first();
        if($preference) {
            $preference->preferences = json_decode($preference->preferences);
            return $preference;
        }else{
            $preference = Preference::create(
                with(new OrganizationService())->getDefaultInternetConnectivityPreferencesArray($userId, $organizationId)
            );
            $preference->preferences = json_decode($preference->preferences);
        }
        return $preference;
    }

    public function getRolePreference()
    {
        $userId = request()->get('_current_user')->id;
        $organizationId = request()->get('_current_user')->current_organization_id;
        $preference = Preference::where('type', config('roles'))->where('organization_id', $organizationId)
        ->WhereJsonContains('platform_type',config('app.platformtype_name'))->first();
        if(!empty($preference)){
            $preference->preferences = json_decode($preference->preferences);
        }else{
            $preference = Preference::create(
                with(new OrganizationService())->getDefaultRolesPreferencesArray($userId, $organizationId)
            );
            $preference->preferences = json_decode($preference->preferences);
        }
            return $preference->preferences;
    }

    /**
     * update sales order preference
     *
     * @param array $data
     * @return boolean
     */
    public function updateSalesOrderPreference( $data )
    {
        $organizationId= request()->get('_current_user')->current_organization_id;
        $preference = Preference::where('type', 'salesorder')->where('organization_id',$organizationId)
            ->WhereJsonContains('platform_type',config('app.platformtype_name'))->first();
        $decodedPreference = json_decode($preference->preferences);
        $decodedPreference->invoice = $data['status']['invoice'] ?: false;
        $decodedPreference->shipment = $data['status']['shipment'] ?: false;
        return $preference->update(
            [
                'preferences' => json_encode($decodedPreference),
                'terms' => isset($data['terms']) ? $data['terms'] : null,
                'updated_by' => request()->get('_current_user')->id
            ]
        );
    }

    /**
     * update sales order preference
     *
     * @param array $data
     * @return boolean
     */
    public function updateEstimatePreference( $data )
    {
        $organizationId = request()->get('_current_user')->current_organization_id;
        $maximumEstimateAge = str_replace('_', ' ',config('constants.MAXIMUM_ESTIMATE_AGE'));
        $estimateExpiryAge = str_replace('_', ' ',config('constants.ESTIMATE_EXPIRY_AGE'));
        $preference = Preference::where('type', 'estimates')->where('organization_id', $organizationId)
            ->WhereJsonContains('platform_type', config('app.platformtype_name'))->first();
        $estimate_expiry_age = $data['status']['estimate_expiry_age_value'].' '.$data['status']['estimate_expiry_age_type'];
        $estimate_expiry_age = EstimatePreferenceDurationUpdate($estimate_expiry_age);
        $maximum_estimate_age = $data['status']['maximum_estimate_age_value'].' '.$data['status']['maximum_estimate_age_type'];
        $maximum_estimate_age = EstimatePreferenceDurationUpdate($maximum_estimate_age);
        $decodedPreference = json_decode($preference->preferences);
        //$decodedPreference->estimate_to_invoice_status = $data['status']['estimate_to_invoice_status'] ?: 'no';
//        $decodedPreference->estimate_to_saleorders_status = $data['status']['estimate_to_saleorders_status'] ?: 'no';
        $decodedPreference->estimate_expiry_age = $estimate_expiry_age ? $estimate_expiry_age : $maximumEstimateAge;
        $decodedPreference->maximum_estimate_age = $maximum_estimate_age ? $maximum_estimate_age : $estimateExpiryAge;
        if(isset( $decodedPreference->show_admin_records)){
        $decodedPreference->show_admin_records = $data['status'][ 'show_admin_records'] ? $data['status'][ 'show_admin_records'] : false;
        }else{
            $decodedPreference->show_admin_records = false;
        }
        return $preference->update(
            [
                'preferences' => json_encode($decodedPreference),
                'terms' => isset($data['terms']) ? $data['terms'] : null,
                'updated_by' => request()->get('_current_user')->id
            ]
        );
    }

    /**
     * update Pdf Settings Preference
     *
     * @param array $data
     * @return boolean
     */
    public function updatePdfSettingsPreference( $data )
    {
        $organizationId= request()->get('_current_user')->current_organization_id;
        $preference = Preference::where('type', 'pdf_settings')->where('organization_id',$organizationId)
            ->WhereJsonContains('platform_type',config('app.platformtype_name'))->first();
        $decodedPreference = json_decode($preference->preferences);
        $decodedPreference->country = $data['status']['country'] ? : false;
        $decodedPreference->license_no = $data['status']['license_no'] ?: false;
        $decodedPreference->ship_to = (isset($data['status']['ship_to'])) ? $data['status']['ship_to'] : true;
        return $preference->update(
            [
                'preferences' => json_encode($decodedPreference),
                'terms' => null,
                'updated_by' => request()->get('_current_user')->id
            ]
        );
    }

    /**
     * update purchase order preference
     *
     * @param array $data
     * @return boolean
     */
    public function updatePurchaseOrderPreference( $data )
    {
        $organizationId = request()->get('_current_user')->current_organization_id;
        $preference = Preference::where('type', 'purchaseorder')->where('organization_id', $organizationId)
            ->WhereJsonContains('platform_type',config('app.platformtype_name'))->first();
        $decodedPreference = json_decode($preference->preferences);
        $decodedPreference->bill = $data['status']['bill'] ?: false;
        $decodedPreference->receive = $data['status']['receive'] ?: false;
        return $preference->update(
            [
                'preferences' => json_encode($decodedPreference),
                'terms' => isset($data['terms']) ? $data['terms'] : null,
                'updated_by' => request()->get('_current_user')->id
            ]
        );
    }

    /**
     * update discount preference
     *
     * @param array $data
     * @return boolean
     */
    public function updateDiscountPreference( $data )
    {
        $organizationId = request()->get('_current_user')->current_organization_id;
        $preference = Preference::where('type', 'discount')->where('organization_id', $organizationId)
            ->WhereJsonContains('platform_type',config('app.platformtype_name'))->first();
        $decodedPreference = json_decode($preference->preferences);
        $decodedPreference->no_discount = $data['status']['no_discount'] ?: false;
        $decodedPreference->at_individual_item_level = $data['status']['at_individual_item_level'] ?: false;
        $decodedPreference->at_transaction_level = $data['status']['at_transaction_level'] ?: false;
        return $preference->update(
            [
                'preferences' => json_encode($decodedPreference),
                'terms' => null,
                'updated_by' => request()->get('_current_user')->id
            ]
        );
    }

    /**
     * update invoice preference
     *
     * @param array $data
     * @return boolean
     */
    public function updateInvoicePreference( $data )
    {
        $organizationId = request()->get('_current_user')->current_organization_id;
        $preference = Preference::where('type', 'invoice')->where('organization_id', $organizationId)
            ->WhereJsonContains('platform_type',config('app.platformtype_name'))->first();
        $decodedPreference = json_decode($preference->preferences);
        //$decodedPreference->display_invoice_status = $data['status'][ 'display_invoice_status'] ?: false;
        if(isset( $decodedPreference->show_admin_records)){
            $decodedPreference->show_admin_records = $data['status'][ 'show_admin_records'] ? $data['status'][ 'show_admin_records'] : false;
        }else{
            $decodedPreference->show_admin_records = false;
        }
        $decodedPreference->show_sales_rep_record = $data['status'][ 'show_sales_rep_record'] ? $data['status'][ 'show_sales_rep_record'] : false;

        return $preference->update(
            [
                'preferences' => json_encode($decodedPreference),
                'terms' => $data['terms'],
                'updated_by' => request()->get('_current_user')->id
            ]
        );
    }

    /**
     * update bill preference
     *
     * @param array $data
     * @return boolean
     */
    public function updateBillPreference( $data )
    {
        $organizationId = request()->get('_current_user')->current_organization_id;
        $preference = Preference::where('type', 'bill')->where('organization_id', $organizationId)
            ->WhereJsonContains('platform_type',config('app.platformtype_name'))->first();
        $decodedPreference = json_decode($preference->preferences);
//        $decodedPreference->display_bill_status = $data['status']['display_bill_status'] ? : false;
        $decodedPreference->is_billable = isset($data['status']['is_billable']) ? $data['status']['is_billable'] : false;
        $decodedPreference->bill_no_notification = isset($data['status']['bill_no_notification']) ? $data['status']['bill_no_notification'] : false;
        $decodedPreference->payment_terms_id = isset($data['status']['payment_terms_id']) ? $data['status']['payment_terms_id'] : null;
        $decodedPreference->payment_terms_name = isset($data['status']['payment_terms_name']) ? $data['status']['payment_terms_name'] : null;
        return $preference->update(
            [
                'preferences' => json_encode($decodedPreference),
                'terms' => isset($data['terms']) ? $data['terms'] : null,
                'updated_by' => request()->get('_current_user')->id
            ]
        );
    }

    /**
     * update stock preference
     *
     * @param array $data
     * @return boolean
     */
    public function updateStockPreference( $data )
    {
        $organizationId = request()->get('_current_user')->current_organization_id;
        $preference = Preference::where('type', 'stocktracking')->where('organization_id', $organizationId)
            ->WhereJsonContains('platform_type',config('app.platformtype_name'))->first();
        $decodedPreference = json_decode($preference->preferences);
        if(isset($data['status']['is_inventory_enable']) && $data['status']['is_inventory_enable'] == true){
            $userId = request()->get('_current_user')->id;
            $decodedPreference->physical = $data['status']['physical'] ?: false;
            $decodedPreference->accounting = $data['status']['accounting'] ?: false;
            $decodedPreference->is_inventory_enable = $data['status']['is_inventory_enable'] ?: false;
            $disabled_inventory_date = Organization::getCurrencyEditable($organizationId);
            // check to update inventory_start_date if an organization has no transactions
            if(isset($data['inventory_start_date']) && $disabled_inventory_date){
                $organization = Organization::where('id',$organizationId)->where('owner_id', $userId)->first();
                if($organization){
                    $data = [
                        'inventory_start_date' =>  $data['inventory_start_date'],
                    ];
                    $organization->update($data);
                }
            }
            return $preference->update(
                [
                    'preferences' => json_encode($decodedPreference),
                    'terms' => null,
                    'updated_by' => request()->get('_current_user')->id
                ]
            );
        }else{
            $decodedPreference->is_inventory_enable = $data['status']['is_inventory_enable'] ?: false;
            return $preference->update(
                [
                    'preferences' => json_encode($decodedPreference),
                    'terms' => null,
                    'updated_by' => request()->get('_current_user')->id
                ]
            );
        }
    }

    /**
     * update stock preference
     *
     * @param array $data
     * @return boolean
     */
    public function updateSalesReturnPolicyPreference( $data )
    {
        $organizationId = request()->get('_current_user')->current_organization_id;
        $preference = Preference::where('type', 'salereturnpolicy')->where('organization_id', $organizationId)
            ->WhereJsonContains('platform_type',config('app.platformtype_name'))->first();
        $decodedPreference = json_decode($preference->preferences);
        if(isset($data['status']['status']) && $data['status']['status'] == true ){
            $decodedPreference->status = $data['status']['status'] ?: false;
            $decodedPreference->adjustment = $data['status']['adjustment'] ?: 0;
            $decodedPreference->adjustement_criteria = $data['status']['adjustement_criteria'] ?: false;
            return $preference->update(
                [
                    'preferences' => json_encode($decodedPreference),
                    'terms' => null,
                    'updated_by' => request()->get('_current_user')->id
                ]
            );
        }else{
            $decodedPreference->status = $data['status']['status'] ?: false;

            return $preference->update(
                [
                    'preferences' => json_encode($decodedPreference),
                    'terms' => null,
                    'updated_by' => request()->get('_current_user')->id
                ]
            );
        }
    }

    public function updateDashboardPreference( $data )
    {
        $organizationId= request()->get('_current_user')->current_organization_id;
        $preference = Preference::where('type', 'dashboard')->where('organization_id',$organizationId)
            ->WhereJsonContains('platform_type',config('app.platformtype_name'))->first();
        $prefs = $data['status']['currPrefrences'];
        if($preference) {
            $decodedPreference = json_decode($preference->preferences);
            $decodedPreference->sales_information = $prefs['sales_information'] ? $prefs['sales_information'] : "total";
            $decodedPreference->package_and_shipment = $prefs['package_and_shipment'] ? $prefs['package_and_shipment'] : "total";
            $decodedPreference->purchase_information = $prefs['purchase_information'] ? $prefs['purchase_information'] : "total";
            $decodedPreference->receivables = $prefs['receivables'] ? $prefs['receivables'] : "total";
            $decodedPreference->payable = $prefs['payable'] ? $prefs['payable'] : "total";
            $decodedPreference->top_selling_items = $prefs['top_selling_items'] ? $prefs['top_selling_items'] : "total";
            $decodedPreference->top_selling_items_filter2 = (isset($prefs['top_selling_items_filter2']) && $prefs['top_selling_items_filter2'])
                ? $prefs['top_selling_items_filter2'] : "quantity";
            $decodedPreference->top_customers = $prefs['top_customers'] ? $prefs['top_customers'] : "total";
            $decodedPreference->sales_vs_purchase = $prefs['sales_vs_purchase'] ? $prefs['sales_vs_purchase'] : "month";
            $decodedPreference->sales_order_summary = $prefs['sales_order_summary'] ? $prefs['sales_order_summary'] : "month";
            return $preference->update(
                [
                    'preferences' => json_encode($decodedPreference),
                    'terms' => isset($data['terms']) ? $data['terms'] : null,
                    'updated_by' => request()->get('_current_user')->id
                ]
            );
        }
        else{
            $preference = Preference::create([
                'type' => 'dashboard',
                'preferences' => json_encode(
                    [
                        "sales_information" => $prefs['sales_information'] ? $prefs['sales_information'] : "total",
                        "package_and_shipment" => $prefs['package_and_shipment'] ? $prefs['package_and_shipment'] : "total",
                        "purchase_information" => $prefs['purchase_information'] ? $prefs['purchase_information'] : "total",
                        "receivables" => $prefs['receivables'] ? $prefs['receivables'] : "total",
                        "payable" => $prefs['payable'] ? $prefs['payable'] : "total",
                        "top_selling_items" => $prefs['top_selling_items'] ? $prefs['top_selling_items'] : "total",
                        "top_selling_items_filter2" => (isset($prefs['top_selling_items_filter2']) && $prefs['top_selling_items_filter2'])
                            ? $prefs['top_selling_items_filter2'] : "quantity",
                        "top_customers" => $prefs['top_customers'] ? $prefs['top_customers'] : "total",
                        "sales_vs_purchase" => $prefs['sales_vs_purchase'] ? $prefs['sales_vs_purchase'] : "month",
                        "sales_order_summary" => $prefs['sales_order_summary'] ? $prefs['sales_order_summary'] : "month"
                    ]
                ),
                'updated_by' => request()->get('_current_user')->id,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
                'deleted_at' => null,
                "created_by" => request()->get('_current_user')->id,
                "organization_id" => $organizationId,
            ]);
            return $preference;
        }
    }

    /**
     * update internet connectivity preference
     *
     * @param array $data
     * @return boolean
     */
    public function updateInternetConnectivityPreference( $data )
    {
        $organizationId= request()->get('_current_user')->current_organization_id;
        $preference = Preference::where('type', 'internet_connectivity')->where('organization_id',$organizationId)
            ->WhereJsonContains('platform_type',config('app.platformtype_name'))->first();
        $decodedPreference = json_decode($preference->preferences);
        $decodedPreference->show_status = isset($data['preference']['show_status']) ? $data['preference']['show_status'] : false;
        $decodedPreference->no_of_intervals = isset($data['preference']['no_of_intervals']) ? $data['preference']['no_of_intervals'] : 3;
        $decodedPreference->waiting_time = isset($data['preference']['waiting_time']) ? $data['preference']['waiting_time'] : 10;
        $decodedPreference->status = isset($data['preference']['status']) ? $data['preference']['status'] : 'active';
        return $preference->update(
            [
                'preferences' => json_encode($decodedPreference),
                'terms' => isset($data['terms']) ? $data['terms'] : null,
                'updated_by' => request()->get('_current_user')->id
            ]
        );
    }

    public static function insertOrgSalesReturnPolicyPreference( $org_id, $user_id )
    {
        $organizationId = $org_id;
        $preference = Preference::where('type', 'salereturnpolicy')->where('organization_id', $organizationId)
            ->WhereJsonContains('platform_type',config('app.platformtype_name'))->first();
        if(!$preference){
            $final_data = [
                [
                    "type" => 'salereturnpolicy',
                    "preferences" => '{"adjustment": 0, "adjustement_criteria": "amount"}',
                    "terms" => '',
                    "created_by" => $user_id,
                    "organization_id" => $organizationId,
                ]
            ];

            Preference::insert($final_data);
            return true;
        }
    }

    /**
     * update general preference
     *
     * @param array $data
     * @return boolean
     */
    public function updateGeneralPreference( $data )
    {
        $organizationId = request()->get('_current_user')->current_organization_id;
        $organization = Organization::where('id' , $organizationId)->first();
        DB::beginTransaction();

        $preference = Preference::where('type', 'general')->where('organization_id', $organizationId)
            ->WhereJsonContains('platform_type',config('app.platformtype_name'))->first();
        if(isset($data['status'])){
            $prefs = $data['status'];
            if ($preference) {
                $decodedPreference = json_decode($preference->preferences);
                $decodedPreference->item_column_label = $prefs['item_column_label'] ? $prefs['item_column_label'] : "Item(s)";
                $decodedPreference->item_column_value = $prefs['item_column_value'] ? $prefs['item_column_value'] : "items";
                $preference->update(
                    [
                        'preferences' => json_encode($decodedPreference),
                        'terms' => isset($data['terms']) ? $data['terms'] : null,
                        'updated_by' => request()->get('_current_user')->id,'platform_type' => '["books"]'
                    ]
                );
            } else {
                $preference = Preference::create([
                    'type' => 'general',
                    'preferences' => json_encode(
                        [
                            "item_column_label" => $prefs['item_column_label'] ? $prefs['item_column_label'] : "Item(s)",
                            "item_column_value" => $prefs['item_column_value'] ? $prefs['item_column_value'] : "items",
                        ]
                    ),
                    'updated_by' => request()->get('_current_user')->id,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                    'deleted_at' => null,
                    "created_by" => request()->get('_current_user')->id,
                    "organization_id" => $organizationId,
                    'platform_type' => '["books"]'
                ]);
            }
        }


        if ($data['currency_updated'] == true) {
            $updateOrgCurrency = with(new OrganizationService())->updateOrganizationCurrency($data['currency_id'], $organizationId);
            $organization->update([
                'base_currency_id' =>  $updateOrgCurrency,
            ]);
        }
        $organization->update([
            'time_zone' => isset($data['time_zone']) ? $data['time_zone'] : null,
//            'date_format' => isset($data['date_format']) ? $data['date_format'] : null,
            'language' => isset($data['language']) ? $data['language'] : null,
        ]);
        DB::commit();
    }

    /**
     * Get Custom Field Preference
     *
     * @param string $type
     * @return mixed
     */
    public function getCustomFieldPreference($type)
    {
        $defaultPreferencesArray = null;
        $userId = request()->get('_current_user')->id;
        $organizationId = request()->get('_current_user')->current_organization_id;
        $preferences = Preference::where('type', $type)->where('organization_id', $organizationId)->first();
        if(!empty($preferences)){
            $preferenceStatus = json_decode($preferences->preferences, true);
            $statuses = $preferenceStatus['customization_fields'];
            $fieldsPermission= array();
            $i = 0;
            foreach ($statuses as $status){
                $i++;
                $fieldsPermission[$status['field_name']] = $status['is_enabled'];
            }
            return $fieldsPermission;
        }else{
            switch ($type) {
                case 'expenses':
                    $defaultPreferencesArray = with(new OrganizationService())->getDefaultExpensePreferencesArray($userId, $organizationId);
                    break;
            }
                $preferences = Preference::create($defaultPreferencesArray);
                $preferenceStatus = json_decode($preferences->preferences, true);
                $statuses = $preferenceStatus['customization_fields'];
                $fieldsPermission= array();
                $i = 0;
                foreach ($statuses as $status){
                    $i++;
                    $fieldsPermission[$status['field_name']] = $status['is_enabled'];
                    }
                return $fieldsPermission;
        }
    }

}
