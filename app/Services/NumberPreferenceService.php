<?php

namespace App\Services;

use App\Models\Item\Item;
use App\Models\NumberPreference;
use App\Models\Organization\Organization;
use App\Models\Preference;

class NumberPreferenceService
{
    /**
     * get all preferences
     *
     * @return mixed
     */
    public function getAll()
    {
        return[
            'sales_order_preference' => $this->getSalesOrderPreference(),
            'purchase_order_preference' => $this->getPurchaseOrderPreference(),
            'package_preference' => $this->getPackagePreference(),
            'shipment_preference' => $this->getShipmentPreference(),
            'invoice_preference' => $this->getInvoicePreference(),
            'bill_preference' => $this->getBillPreference(),
            'sales_return_preference' => $this->getSalesReturnPreference(),
            'return_receive_preference' => $this->getReturnReceivePreference(),
            'credit_note_preference' => $this->getCreditNotePreference(),
            'receive_preference' => $this->getReceivePreference(),
            'estimates_preference' => $this->getEstimatesPreference(),
            'sku_preference' => $this->getSkuPreference(),
            'account_preference' => $this->getAccountPreference(),
            'journal_preference' => $this->getJournalPreference(),
            //'advance_invoice_payment_preference' => $this->getAdvanceInvoicePaymentPreference(),
            //'advance_bill_payment_preference' => $this->getAdvanceBillPaymentPreference(),
        ];
    }
    /**
     * get sales order preference
     *
     * @return mixed
     */
    public function getSalesOrderPreference()
    {
        $organizationId = request()->get('_current_user')->current_organization_id;
        $preference = NumberPreference::where('type', 'salesorder')->where('organization_id', $organizationId)->first();
        if(isset($preference)) {
            $preference->preferences = json_decode($preference->preferences);
            return $preference;
        }else{
            $preference = new NumberPreference();
            $preference->preferences = (object) array('soFormat' => 'SO');
            $preference->terms = null;
            return $preference;
        }
    }

    /**
     * get package preference
     *
     * @return mixed
     */
    public function getPackagePreference($orgId = null)
    {
        if($orgId == null){
            $organizationId = request()->get('_current_user')->current_organization_id;
        }else{
            $organizationId = $orgId;
        }
        $preference = NumberPreference::where('type', 'package')->where('organization_id', $organizationId)->first();
        if(isset($preference)) {
            $preference->preferences = json_decode($preference->preferences);
            return $preference;
        }else{
            $preference = new NumberPreference();
            $preference->preferences = (object) array('pkFormat' => 'PKG');
            $preference->terms = null;
            return $preference;
        }
    }

    /**
     * get shipment preference
     *
     * @return mixed
     */
    public function getShipmentPreference($orgId = null)
    {
        if($orgId == null){
            $organizationId = request()->get('_current_user')->current_organization_id;
        }else{
            $organizationId = $orgId;
        }
        //$organizationId = request()->get('_current_user')->current_organization_id;
        $preference = NumberPreference::where('type', 'shipment')->where('organization_id', $organizationId)->first();
        if(isset($preference)) {
            $preference->preferences = json_decode($preference->preferences);
            return $preference;
        }else{
            $preference = new NumberPreference();
            $preference->preferences = (object) array('shFormat' => 'SHP');
            $preference->terms = null;
            return $preference;
        }
    }

    /**
     * get invoice preference
     *
     * @return mixed
     */
    public function getInvoicePreference($orgId = null)
    {
        if($orgId == null){
            $organizationId = request()->get('_current_user')->current_organization_id;
        }else{
            $organizationId = $orgId;
        }
        $preference = NumberPreference::where('type', 'invoice')->where('organization_id', $organizationId)->first();
        if(isset($preference)) {
            $preference->preferences = json_decode($preference->preferences);
            return $preference;
        }else{
            $preference = new NumberPreference();
            $preference->preferences = (object) array('invFormat' => 'INV');
            $preference->terms = null;
            return $preference;
        }
    }
    /**
     * get invoice preference
     *
     * @return mixed
     */
    public function getAccountPreference($orgId = null)
    {
        if($orgId == null){
            $organizationId = request()->get('_current_user')->current_organization_id;
        }else{
            $organizationId = $orgId;
        }
        $preference = NumberPreference::where('type', 'account')->where('organization_id', $organizationId)->first();
        if(isset($preference)) {
            $preference->preferences = json_decode($preference->preferences);
            return $preference;
        }else{
            $preference = new NumberPreference();
            $preference->preferences = (object) array('accFormat' => 'ACC');
            $preference->terms = null;
            return $preference;
        }
    }

    /**
     * get journal preference
     *
     * @return mixed
     */
    public function getJournalPreference($orgId = null)
    {
        if($orgId == null){
            $organizationId = request()->get('_current_user')->current_organization_id;
        }else{
            $organizationId = $orgId;
        }
        $preference = NumberPreference::where('type', 'journal')->where('organization_id', $organizationId)->first();
        if(isset($preference)) {
            $preference->preferences = json_decode($preference->preferences);
            return $preference;
        }else{
            $preference = new NumberPreference();
            $preference->preferences = (object) array('journalFormat' => 'JOU');
            $preference->terms = null;
            return $preference;
        }
    }

    /**
     * get purchase order preference
     *
     * @return mixed
     */
    public function getPurchaseOrderPreference()
    {
        $organizationId = request()->get('_current_user')->current_organization_id;
        $preference = NumberPreference::where('type', 'purchaseorder')->where('organization_id', $organizationId)->first();
        if(isset($preference)) {
            $preference->preferences = json_decode($preference->preferences);
            return $preference;
        }else{
            $preference = new NumberPreference();
            $preference->preferences = (object) array('poFormat' => 'PO');
            $preference->terms = null;
            return $preference;
        }
    }

    /**
     * get bill preference
     *
     * @return mixed
     */
    public function getBillPreference()
    {
        $organizationId = request()->get('_current_user')->current_organization_id;
        $preference = NumberPreference::where('type', 'bill')->where('organization_id', $organizationId)->first();
        if(isset($preference)) {
            $preference->preferences = json_decode($preference->preferences);
            return $preference;
        }else{
            $preference = new NumberPreference();
            $preference->preferences = (object) array('blFormat' => 'BL');
            $preference->terms = null;
            return $preference;
        }
    }

    /**
     * get sales return preference
     *
     * @return mixed
     */
    public function getSalesReturnPreference()
    {
        $organizationId = request()->get('_current_user')->current_organization_id;
        $preference = NumberPreference::where('type', 'salesreturn')->where('organization_id', $organizationId)->first();
        if(isset($preference)) {
            $preference->preferences = json_decode($preference->preferences);
            return $preference;
        }else{
            $preference = new NumberPreference();
            $preference->preferences = (object) array('srFormat' => 'SOR');
            $preference->terms = null;
            return $preference;
        }
    }

    /**
     * get return receive preference
     *
     * @return mixed
     */
    public function getReturnReceivePreference()
    {
      $organizationId = request()->get('_current_user')->current_organization_id;
      $preference = NumberPreference::where('type', 'returnreceive')->where('organization_id', $organizationId)->first();
      if(isset($preference)) {
        $preference->preferences = json_decode($preference->preferences);
        return $preference;
      }else{
        $preference = new NumberPreference();
        $preference->preferences = (object) array('rrFormat' => 'RR');
        $preference->terms = null;
        return $preference;
      }
    }

    /**
     * get credit note preference
     *
     * @return mixed
     */
    public function getCreditNotePreference()
    {
      $organizationId = request()->get('_current_user')->current_organization_id;
      $preference = NumberPreference::where('type', 'creditnote')->where('organization_id', $organizationId)->first();
      if(isset($preference)) {
        $preference->preferences = json_decode($preference->preferences);
        return $preference;
      }else{
        $preference = new NumberPreference();
        $preference->preferences = (object) array('crFormat' => 'CR');
        $preference->terms = null;
        return $preference;
      }
    }

    /**
     * get receive preference
     *
     * @return mixed
     */
    public function getReceivePreference()
    {
      $organizationId = request()->get('_current_user')->current_organization_id;
      $preference = NumberPreference::where('type', 'receive')->where('organization_id', $organizationId)->first();
      if(isset($preference)) {
        $preference->preferences = json_decode($preference->preferences);
        return $preference;
      }else{
        $preference = new NumberPreference();
        $preference->preferences = (object) array('rcvFormat' => 'RCV');
        $preference->terms = null;
        return $preference;
      }
    }

    /**
     * get advance invoice payment preference
     *
     * @return mixed
     */
    public function getAdvanceInvoicePaymentPreference()
    {
        $organizationId = request()->get('_current_user')->current_organization_id;
        $preference = NumberPreference::where('type', 'advance_invoice_payment')->where('organization_id', $organizationId)->first();
        if(isset($preference)) {
            $preference->preferences = json_decode($preference->preferences);
            return $preference;
        }else{
            $preference = new NumberPreference();
            $preference->preferences = (object) array('advInvFormat' => 'CP');
            $preference->terms = null;
            return $preference;
        }
    }

    /**
     * get advance bill payment preference
     *
     * @return mixed
     */
    public function getAdvanceBillPaymentPreference()
    {
        $organizationId = request()->get('_current_user')->current_organization_id;
        $preference = NumberPreference::where('type', 'advance_bill_payment')->where('organization_id', $organizationId)->first();
        if(isset($preference)) {
            $preference->preferences = json_decode($preference->preferences);
            return $preference;
        }else{
            $preference = new NumberPreference();
            $preference->preferences = (object) array('advBilFormat' => 'VP');
            $preference->terms = null;
            return $preference;
        }
    }

    public function getSkuPreference()
    {
        $organizationId = request()->get('_current_user')->current_organization_id;
        $organization = Organization::where("id", $organizationId)->first();
        $items = Item::select('id','sku')
            ->where('organization_id', $organizationId)
            ->get();
        $organizationNames = explode(" ", $organization->name);
        $orgPrefix = null;
        if(isset($organizationNames[0])){
            $orgPrefix = strtoupper($organizationNames[0][0]);
        }

        if(isset($organizationNames[1]) && $organizationNames[1] != ""){
            $orgPrefix = $orgPrefix.strtoupper($organizationNames[1][0]);
        }

        $preference = NumberPreference::where('type', 'sku')->where('organization_id', $organizationId)->first();
        if(isset($preference)) {
            $preference->preferences = json_decode($preference->preferences);
            if(count($items) >= 1){
                if($preference->preferences->startFromLocked === 0){
                    $preference->preferences->startFromLocked = 1;
                    /*$preference->update([
                      'preferences' => json_encode($preference->preferences),
                      'terms' => isset($preference->terms) ? $preference->terms : auto,
                      'updated_by' => request()->get('_current_user')->id
                    ]);*/
                }else{
                    $preference->preferences->startFromLocked = 1;
                }
            }else{
                $preference->preferences->startFromLocked = 0;
            }
            if(isset($preference->terms) && $preference->terms !== null){
                $preference->terms = $preference->terms;
            }else{
                $preference->terms = "auto";
            }
            return $preference;
        }else{
            $preference = new NumberPreference();
            if(count($items) >= 1){
                $preference->preferences = (object) array('skuFormat' => $orgPrefix, 'startFrom' => 100, 'startFromLocked' => 1);
            }else{
                $preference->preferences = (object) array('skuFormat' => $orgPrefix, 'startFrom' => 100, 'startFromLocked' => 0);
            }
            $preference->terms = "auto";
            return $preference;
        }
    }

    /**
     * get discount preference
     *
     * @return mixed
     */
    public function getDiscountPreference()
    {
        $organizationId = request()->get('_current_user')->current_organization_id;
        $preference = NumberPreference::where('type', 'discount')->where('organization_id',$organizationId)->first();
        $preference->preferences = json_decode($preference->preferences);
        return $preference;
    }


    /**
     * get stock preference
     *
     * @return mixed
     */
    public function getStockPreference()
    {
        $organizationId= request()->get('_current_user')->current_organization_id;
        $preference = NumberPreference::where('type', 'stocktracking')->where('organization_id',$organizationId)->first();
        $preference->preferences = json_decode($preference->preferences);
        return $preference;
    }

    public static function getOrganizationStockPreference($org_id)
    {
        $preference = NumberPreference::where('type', 'stocktracking')->where('organization_id',$org_id)->first();
        $preference->preferences = json_decode($preference->preferences);
        return $preference;
    }

    public static function getOrgSalesReturnPolicyPreference($org_id)
    {
        $preference = NumberPreference::where('type', 'salereturnpolicy')->where('organization_id', $org_id)->first();
        if($preference) {
            $preference->preferences = json_decode($preference->preferences);
            return $preference;
        }
        return false;
    }

    public function getEstimatesPreference()
    {
        $organizationId = request()->get('_current_user')->current_organization_id;
        $preference = NumberPreference::where('type', 'estimates')->where('organization_id', $organizationId)->first();
//     dd($preference);
        if(isset($preference)) {
            $preference->preferences = json_decode($preference->preferences);
            return $preference;
        }else{
            $preference = new NumberPreference();
            $preference->preferences = (object) array('estFormat' => 'EST');
            $preference->terms = null;
            return $preference;
        }
    }
    /**
     * update all preference
     *
     * @param array $data
     * @return mixed
     */
    public function updateAllPreference( $data )
    {
        $this->updateSalesOrderPreference($data['soFormat']);
        if(isset($data['pkFormat']) && isset($data['shFormat']) && isset($data['srFormat']) && isset($data['rrFormat']) && isset($data['rcvFormat'])){
            $this->updatePackagePreference($data['pkFormat']);
            $this->updateShipmentPreference($data['shFormat']);
            $this->updateSalesReturnPreference($data['srFormat']);
            $this->updateReturnReceivePreference($data['rrFormat']);
            $this->updateReceivePreference($data['rcvFormat']);
        }
        $this->updateInvoicePreference($data['invFormat']);
        $this->updatePurchaseOrderPreference($data['poFormat']);
        $this->updateBillPreference($data['blFormat']);
        $this->updateCreditNotePreference($data['crFormat']);
        $this->updateSkuPreference($data['skuFormat'], $data['skuTerms'], $data['startFrom']);
        $this->updateEstimatesPreference($data['estFormat']);

        //$this->updateAdvanceInvoicePaymentPreference($data['advInvFormat']);
        //$this->updateAdvanceBillPaymentPreference($data['advBilFormat']);
        return ['message' => 'Update Prefix Preferences Successfully'];
    }

    /**
     * update sales order preference
     *
     * @param array $data
     * @return object
     */
    public function updateSalesOrderPreference( $data )
    {
        $organizationId= request()->get('_current_user')->current_organization_id;
        $preference = NumberPreference::where('type', 'salesorder')->where('organization_id',$organizationId)->first();
        if($preference) {
            $decodedPreference = json_decode($preference->preferences);
            $decodedPreference->soFormat = isset($data['status']) ? $data['status']['soFormat'] : $data;
            return $preference->update([
                    'preferences' => json_encode($decodedPreference),
                    'terms' => isset($data['terms']) ? $data['terms'] : null,
                    'updated_by' => request()->get('_current_user')->id
                ]);
        }else{
            $temp = json_encode(array('soFormat' => isset($data['status']) ? $data['status']['soFormat'] : $data));
            $preference = $this->newPreference('salesorder',$data,$organizationId,$temp);
            return $preference;
        }
    }

    /**
     * update package preference
     *
     * @param array $data
     * @return object
     */
    public function updatePackagePreference( $data )
    {
    
        $organizationId= request()->get('_current_user')->current_organization_id;
        $preference = NumberPreference::where('type', 'package')->where('organization_id',$organizationId)->first();
        if($preference) {
            $decodedPreference = json_decode($preference->preferences);
            $decodedPreference->pkFormat = isset($data['status']) ? $data['status']['pkFormat'] : $data;
            return $preference->update([
                    'preferences' => json_encode($decodedPreference),
                    'terms' => isset($data['terms']) ? $data['terms'] : null,
                    'updated_by' => request()->get('_current_user')->id
                ]);
        }else{
            $temp = json_encode(array('pkFormat' => isset($data['status']) ? $data['status']['pkFormat'] : $data));
            $preference = $this->newPreference('package',$data,$organizationId,$temp);
            return $preference;
        }
    }

    /**
     * update shipment preference
     *
     * @param array $data
     * @return object
     */
    public function updateShipmentPreference( $data )
    {
        $organizationId= request()->get('_current_user')->current_organization_id;
        $preference = NumberPreference::where('type', 'shipment')->where('organization_id',$organizationId)->first();
        if($preference) {
            $decodedPreference = json_decode($preference->preferences);
            $decodedPreference->shFormat = isset($data['status']) ? $data['status']['shFormat'] : $data;
            return $preference->update([
                    'preferences' => json_encode($decodedPreference),
                    'terms' => isset($data['terms']) ? $data['terms'] : null,
                    'updated_by' => request()->get('_current_user')->id
                ]);
        }else{
            $temp = json_encode(array('shFormat' => isset($data['status']) ? $data['status']['shFormat'] : $data));
            $preference = $this->newPreference('shipment',$data,$organizationId,$temp);
            return $preference;
        }
    }

    /**
     * update invoice preference
     *
     * @param array $data
     * @return object
     */
    public function updateInvoicePreference( $data )
    {
        $organizationId= request()->get('_current_user')->current_organization_id;
        $preference = NumberPreference::where('type', 'invoice')->where('organization_id',$organizationId)->first();
        if($preference) {
            $decodedPreference = json_decode($preference->preferences);
            $decodedPreference->invFormat = isset($data['status']) ? $data['status']['invFormat'] : $data;
            return $preference->update([
                    'preferences' => json_encode($decodedPreference),
                    'terms' => isset($data['terms']) ? $data['terms'] : null,
                    'updated_by' => request()->get('_current_user')->id
                ]);
        }else{
            $temp = json_encode(array('invFormat' => isset($data['status']) ? $data['status']['invFormat'] : $data));
            $preference = $this->newPreference('invoice',$data,$organizationId,$temp);
            return $preference;
        }
    }

    /**
     * update purchase order preference
     *
     * @param array $data
     * @return object
     */
    public function updatePurchaseOrderPreference( $data )
    {
        $organizationId= request()->get('_current_user')->current_organization_id;
        $preference = NumberPreference::where('type', 'purchaseorder')->where('organization_id',$organizationId)->first();
        if($preference) {
            $decodedPreference = json_decode($preference->preferences);
            $decodedPreference->poFormat = isset($data['status']) ? $data['status']['poFormat'] : $data;
            return $preference->update([
                    'preferences' => json_encode($decodedPreference),
                    'terms' => isset($data['terms']) ? $data['terms'] : null,
                    'updated_by' => request()->get('_current_user')->id
                ]);
        }else{
            $temp = json_encode(array('poFormat' => isset($data['status']) ? $data['status']['poFormat'] : $data));
            $preference = $this->newPreference('purchaseorder',$data,$organizationId,$temp);
            return $preference;
        }
    }

    /**
     * update bill preference
     *
     * @param array $data
     * @return object
     */
    public function updateBillPreference( $data )
    {
        $organizationId= request()->get('_current_user')->current_organization_id;
        $preference = NumberPreference::where('type', 'bill')->where('organization_id',$organizationId)->first();
        if($preference) {
            $decodedPreference = json_decode($preference->preferences);
            $decodedPreference->blFormat = isset($data['status']) ? $data['status']['blFormat'] : $data;
            return $preference->update([
                    'preferences' => json_encode($decodedPreference),
                    'terms' => isset($data['terms']) ? $data['terms'] : null,
                    'updated_by' => request()->get('_current_user')->id
                ]);
        }else{
            $temp = json_encode(array('blFormat' => isset($data['status']) ? $data['status']['blFormat'] : $data));
            $preference = $this->newPreference('bill',$data,$organizationId,$temp);
            return $preference;
        }
    }

    /**
     * update sales return preference
     *
     * @param array $data
     * @return object
     */
    public function updateSalesReturnPreference( $data )
    {
        $organizationId= request()->get('_current_user')->current_organization_id;
        $preference = NumberPreference::where('type', 'salesreturn')->where('organization_id',$organizationId)->first();
        if($preference) {
            $decodedPreference = json_decode($preference->preferences);
            $decodedPreference->srFormat = isset($data['status']) ? $data['status']['srFormat'] : $data;
            return $preference->update([
                    'preferences' => json_encode($decodedPreference),
                    'terms' => isset($data['terms']) ? $data['terms'] : null,
                    'updated_by' => request()->get('_current_user')->id
                ]);
        }else{
            $temp = json_encode(array('srFormat' => isset($data['status']) ? $data['status']['srFormat'] : $data));
            $preference = $this->newPreference('salesreturn',$data,$organizationId,$temp);
            return $preference;
        }
    }

    /**
     * update return receive preference
     *
     * @param array $data
     * @return object
     */
    public function updateReturnReceivePreference( $data )
    {
        $organizationId= request()->get('_current_user')->current_organization_id;
        $preference = NumberPreference::where('type', 'returnreceive')->where('organization_id',$organizationId)->first();
        if($preference) {
            $decodedPreference = json_decode($preference->preferences);
            $decodedPreference->rrFormat = isset($data['status']) ? $data['status']['rrFormat'] : $data;
            return $preference->update([
                    'preferences' => json_encode($decodedPreference),
                    'terms' => isset($data['terms']) ? $data['terms'] : null,
                    'updated_by' => request()->get('_current_user')->id
                ]);
        }else{
            $temp = json_encode(array('rrFormat' => isset($data['status']) ? $data['status']['rrFormat'] : $data));
            $preference = $this->newPreference('returnreceive',$data,$organizationId,$temp);
            return $preference;
        }
    }

    /**
     * update estimates preference
     *
     * @param array $data
     * @return object
     */
    public function updateEstimatesPreference( $data )
    {
        $organizationId= request()->get('_current_user')->current_organization_id;
        $preference = NumberPreference::where('type', 'estimates')->where('organization_id',$organizationId)->first();
        if($preference) {
            $decodedPreference = json_decode($preference->preferences);
            $decodedPreference->estFormat = isset($data['status']) ? $data['status']['estFormat'] : $data;
            return $preference->update([
                'preferences' => json_encode($decodedPreference),
                'terms' => isset($data['terms']) ? $data['terms'] : null,
                'updated_by' => request()->get('_current_user')->id
            ]);
        }else{
            $temp = json_encode(array('estFormat' => isset($data['status']) ? $data['status']['estFormat'] : $data));
            $preference = $this->newPreference('estimates',$data,$organizationId,$temp);
            return $preference;
        }
    }

    /**
     * update credit note preference
     *
     * @param array $data
     * @return object
     */
    public function updateCreditNotePreference( $data )
    {
        $organizationId= request()->get('_current_user')->current_organization_id;
        $preference = NumberPreference::where('type', 'creditnote')->where('organization_id',$organizationId)->first();
        if($preference) {
            $decodedPreference = json_decode($preference->preferences);
            $decodedPreference->crFormat = isset($data['status']) ? $data['status']['crFormat'] : $data;
            return $preference->update([
                    'preferences' => json_encode($decodedPreference),
                    'terms' => isset($data['terms']) ? $data['terms'] : null,
                    'updated_by' => request()->get('_current_user')->id
                ]);
        }else{
            $temp = json_encode(array('crFormat' => isset($data['status']) ? $data['status']['crFormat'] : $data));
            $preference = $this->newPreference('creditnote',$data,$organizationId,$temp);
            return $preference;
        }
    }

    /**
     * update receive preference
     *
     * @param array $data
     * @return object
     */
    public function updateReceivePreference( $data )
    {
        $organizationId= request()->get('_current_user')->current_organization_id;
        $preference = NumberPreference::where('type', 'receive')->where('organization_id',$organizationId)->first();
        if($preference) {
            $decodedPreference = json_decode($preference->preferences);
            $decodedPreference->rcvFormat = isset($data['status']) ? $data['status']['rcvFormat'] : $data;
            return $preference->update([
                    'preferences' => json_encode($decodedPreference),
                    'terms' => isset($data['terms']) ? $data['terms'] : null,
                    'updated_by' => request()->get('_current_user')->id
                ]);
        }else{
            $temp = json_encode(array('rcvFormat' => isset($data['status']) ? $data['status']['rcvFormat'] : $data));
            $preference = $this->newPreference('receive',$data,$organizationId,$temp);
            return $preference;
        }
    }

    public function updateSkuPreference( $skudata, $termsdata, $startFrom = null )
    {
        //dd($skudata."---->".$termsdata."---->".$startFrom);
        $organizationId = request()->get('_current_user')->current_organization_id;
        $items = Item::select('id','sku')
          ->where('organization_id', $organizationId)
          ->get();
        $preference = NumberPreference::where('type', 'sku')->where('organization_id',$organizationId)->first();
        if($preference) {
            $decodedPreference = json_decode($preference->preferences);
            $decodedPreference->skuFormat = isset($skudata['status']) ? $skudata['status']['skuFormat'] : $skudata;
            //dd($decodedPreference);
            if(count($items) === 0){
              $decodedPreference->startFrom = ($startFrom) ? $startFrom : $decodedPreference->startFrom;
            }else if($decodedPreference->startFromLocked === 0 && count($items) >= 1){
              $decodedPreference->startFrom = ($startFrom) ? $startFrom : $decodedPreference->startFrom;
              $decodedPreference->startFromLocked = 1;
            }
            //dd($termsdata);
            return $preference->update([
              'preferences' => json_encode($decodedPreference),
              'terms' => isset($termsdata) ? $termsdata : "auto",
              'updated_by' => request()->get('_current_user')->id
            ]);
        }else{
            if(count($items) === 0 || !isset($preference)){
              $temp = json_encode(array('skuFormat' => isset($skudata['status']) ? $skudata['status']['skuFormat'] : $skudata, 'startFrom' => $startFrom, 'startFromLocked' => 0));
            }else{
              $temp = json_encode(array('skuFormat' => isset($skudata['status']) ? $skudata['status']['skuFormat'] : $skudata, 'startFrom' => $startFrom, 'startFromLocked' => 1));
            }
            $preference = $this->newPreference('sku',$skudata,$organizationId,$temp, $termsdata);
            return $preference;
        }
    }

    /**
     * create new preference
     *
     * @param string $type
     * @param array $data
     * @param integer $orgId
     * @param string $temp
     * @return array
     */
    public function newPreference($type,$data,$orgId,$temp, $skuterms = null){
        // dd($type);
        return NumberPreference::create([
            'type' => $type,
            'preferences' => $temp,
            'terms' => ($type === "sku") ? (isset($skuterms) ? $skuterms : "auto") : (isset($data['terms']) ? $data['terms'] : null),
            'organization_id' => $orgId,
            'created_by' => request()->get('_current_user')->id,
            'platform_type' => config('app.platform_type'),
        ]);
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
        $preference = NumberPreference::where('type', 'discount')->where('organization_id', $organizationId)->first();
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
     * update stock preference
     *
     * @param array $data
     * @return boolean
     */
    public function updateStockPreference( $data )
    {
        $organizationId = request()->get('_current_user')->current_organization_id;
        $preference = NumberPreference::where('type', 'stocktracking')->where('organization_id', $organizationId)->first();
        $decodedPreference = json_decode($preference->preferences);
        $decodedPreference->physical = $data['status']['physical'] ?: false;
        $decodedPreference->accounting = $data['status']['accounting'] ?: false;
        return $preference->update(
            [
                'preferences' => json_encode($decodedPreference),
                'terms' => null,
                'updated_by' => request()->get('_current_user')->id
            ]
        );
    }

    /**
     * update advance invoice payment preference
     *
     * @param array $data
     * @return object
     */
    public function updateAdvanceInvoicePaymentPreference( $data )
    {
        $organizationId= request()->get('_current_user')->current_organization_id;
        $preference = NumberPreference::where('type', 'advance_invoice_payment')->where('organization_id',$organizationId)->first();
        if($preference) {
            $decodedPreference = json_decode($preference->preferences);
            $decodedPreference->advInvFormat = isset($data['status']) ? $data['status']['advInvFormat'] : $data;
            return $preference->update([
                'preferences' => json_encode($decodedPreference),
                'terms' => isset($data['terms']) ? $data['terms'] : null,
                'updated_by' => request()->get('_current_user')->id
            ]);
        }else{
            $temp = json_encode(array('advInvFormat' => isset($data['status']) ? $data['status']['advInvFormat'] : $data));
            $preference = $this->newPreference('advance_invoice_payment',$data,$organizationId,$temp);
            return $preference;
        }
    }

    /**
     * update advance bill payment preference
     *
     * @param array $data
     * @return object
     */
    public function updateAdvanceBillPaymentPreference( $data )
    {
        $organizationId= request()->get('_current_user')->current_organization_id;
        $preference = NumberPreference::where('type', 'advance_bill_payment')->where('organization_id',$organizationId)->first();
        if($preference) {
            $decodedPreference = json_decode($preference->preferences);
            $decodedPreference->advBilFormat = isset($data['status']) ? $data['status']['advBilFormat'] : $data;
            return $preference->update([
                'preferences' => json_encode($decodedPreference),
                'terms' => isset($data['terms']) ? $data['terms'] : null,
                'updated_by' => request()->get('_current_user')->id
            ]);
        }else{
            $temp = json_encode(array('advBilFormat' => isset($data['status']) ? $data['status']['advBilFormat'] : $data));
            $preference = $this->newPreference('advance_bill_payment',$data,$organizationId,$temp);
            return $preference;
        }
    }

    public static function insertOrgSalesReturnPolicyPreference( $org_id, $user_id )
    {
        $organizationId = $org_id;
        $preference = NumberPreference::where('type', 'salereturnpolicy')->where('organization_id', $organizationId)->first();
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
}
