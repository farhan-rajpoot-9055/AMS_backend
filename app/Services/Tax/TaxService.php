<?php

namespace App\Services\Tax;

use App\Models\Tax;
use App\Models\TaxGroup;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use App\Services\ActivityLogService;
use App\Models\TaxHistory;
use Carbon\Carbon;

class TaxService
{
    private $activityLogService;

    public function __construct()
    {
        $this->activityLogService = new ActivityLogService();
    }
    /**
     * Get all taxes
     *
     * @param string $sortBy
     * @param string $orderBy
     * @param null|integer $view
     * @return mixed
     */
    public function list($sortBy = 'created_at', $orderBy = 'desc', $view = null)
    {
        $organizationId = request()->_current_user->current_organization_id;

        $result = Tax::where('organization_id', $organizationId)->whereNull('market_place')
            ->orderBy($sortBy, $orderBy);

        if ($view) {
            return $result->paginate($view);
        }
        return $result->get();


        return $result;
    }
    public function checkEnabledFixedTax()
    {
        $organizationId = request()->_current_user->current_organization_id;
        $enableTaxPerUnitMeasurement = true;
        $server = env('APP_SERVER');
        if($server && $server === 'live_server'){
            $userId = request()->get('_current_user')->id;
            if(!isset(request()->get('_current_user')->email)){
                $user =  User::where('id', $userId)->first();
                $userEmail = $user->email;
            }
            else{
                $userEmail = request()->get('_current_user')->email;
            }
            $envUSERs = explode(',',config('constants.EDIT_ITEM_UNIT_TAX_USER_EMAIL'));
            $envOrgIDs = explode(',',config('constants.EDIT_ITEM_UNIT_TAX_USER_ORG_ID'));
            $enableTaxPerUnitMeasurement = (in_array($organizationId,$envOrgIDs) && in_array($userEmail,$envUSERs)) ? true : false;
        }
        return $enableTaxPerUnitMeasurement;
    }

    public function list_books($sortBy = 'created_at', $orderBy = 'desc', $view = null)
    {
        $organizationId = request()->_current_user->current_organization_id;

        $result = Tax::where('organization_id', $organizationId)
//            ->where('platform_type',env('PLATFORM_TYPE'))
            ->orderBy($sortBy, $orderBy);
        $tax_null_org = Tax::where('organization_id', null)
            ->orderBy($sortBy, $orderBy);

        if ($view) {
            return $result->paginate($view);
        }

        $result = $result->get()->toArray();
        $tax_null_org = $tax_null_org->get()->toArray();
        $taxData =  array_unique(array_merge($result,$tax_null_org), SORT_REGULAR);
//        foreach($taxData as $taxDat){
//
//        }
        $taxData['group'] = '1';
//        $result = array_merge($result,$taxGroup);
        return $taxData;
    }

    public function listByName($sortBy = 'name', $orderBy = 'asc', $view = null)
    {
        $organizationId = request()->_current_user->current_organization_id;

        $result = Tax::where('organization_id', $organizationId)->whereNull('market_place')
            //->orderBy($sortBy, $orderBy);
            ->orderByRaw("CAST(".$sortBy." AS UNSIGNED), ".$sortBy." ".$orderBy);

        if ($view) {
            return $result->paginate($view);
        }

        return $result->get();
    }

    /**
     * Create a tax
     *
     * @param array $data
     * @return mixed
     */
    public function store($data)
    {
        $taxType = $this->getTaxType($data);
        $tax = Tax::create([
                'name' => $data['name'],
                'rate' => $data['rate'],
                'type' => $taxType['tax_type'],
                'is_compound' => isset($data['is_compound']) ? $data['is_compound'] : 0,
                'platform_type' => config('app.platform_type'),
                'store_id' => null,
                'authority' => isset($data['authority']) ? $data['authority'] : null,
                'created_by' => request()->_current_user->id,
                'organization_id' => request()->_current_user->current_organization_id,
            ]);
        $maxSortOrder =  TaxHistory::max('sortorder');
        $this->storeTaxHistory($tax,$data,$maxSortOrder);


        return $tax;
    }

    /**
     * Get a tax
     *
     * @param integer $taxId
     * @return mixed
     */
    public function show($taxId)
    {
        $organizationId = request()->_current_user->current_organization_id;

        if (!Tax::exists($taxId, $organizationId)) {
            abort(404, 'Tax ID not found.');
        }

        return Tax::where('id', $taxId)
            ->where('organization_id', $organizationId)
            ->first();
    }

    /**
     * Get a tax for edit
     *
     * @param integer $taxId
     * @return mixed
     */
    public function getEditData($taxId)
    {
        return $this->show($taxId);
    }

    /**
     * Update a tax
     *
     * @param array $data
     * @param integer $taxId
     * @return mixed
     */
    public function update($data, $taxId)
    {
        $organizationId = request()->_current_user->current_organization_id;
        if (!Tax::exists($taxId, $organizationId)) {
            abort(404, 'Tax ID not found.');
        }
        $tax = Tax::where('id', $taxId)->where('organization_id', $organizationId)->first();
        if($data['name'] != $tax['name']){
            if (Tax::hasTransactions($taxId, $organizationId)) {
            abort(422, 'Can not update this tax name as it has ongoing transactions.');
            }
        }
        $taxArray = [
            'rate' => $data['rate'],
            'is_compound' => isset($data['is_compound']) ? $data['is_compound'] : 0,
            'authority' => isset($data['authority']) ? $data['authority'] : null
        ];
        $taxHistories = TaxHistory::get();
        $maxSortOrder = TaxHistory::max('sortorder');
        $oldTaxRate = $tax->rate;
        $tax->update($taxArray);
        $taxHistoryStartDate = Carbon::now(request()->get('_current_organization')->time_zone)->format('Y-m-d');
        $taxRateExistSameDay = $taxHistories->where('tax_id', $taxId)
        ->where('rate', $data['rate'])
        ->filter(function ($item) use ($taxHistoryStartDate) {
        return Carbon::parse($item->start_date)->format('Y-m-d') === $taxHistoryStartDate;
    })
        ->where('organization_id', $organizationId)
        ->first();
          if($data['rate'] != $oldTaxRate){
            $taxRateExist = $taxHistories->where('tax_id', $taxId)->where('rate', $oldTaxRate)->where('end_date', null)->where('organization_id', $organizationId)->first();
            if($taxRateExist){
                $dataTaxRate = [
                    'end_date' => Carbon::now(request()->get('_current_organization')->time_zone)->format('Y-m-d H:i:s'),
                ];
                $taxRateExist->update($dataTaxRate);
                if (!empty($taxRateExistSameDay) && isset($taxRateExistSameDay) && $taxRateExistSameDay != null) {
                    $dataTaxRateSameDate = [
                        'end_date' => null,
                    ];
                    $taxRateExistSameDay->update($dataTaxRateSameDate);
                }else{
                    $this->storeTaxHistory($tax,$data,$maxSortOrder);
                    /*TaxHistory::create([
                        'tax_id' => $tax['id'],
                        'name' => $tax['name'],
                        'rate' => $data['rate'],
                        'organization_id' => $tax['organization_id'],
                        'authority' => $tax['authority'],
                        'sortorder' => $maxSortOrder + 1,
                        'start_date' => Carbon::now(request()->get('_current_organization')->time_zone)->format('Y-m-d H:i:s'),
                        'end_date' => null,
                        'created_by' => $tax['created_by'],
                        'platform_type' => json_encode([$tax['platform_type']]),
                        'is_active' => isset($tax['is_active']) ? $tax['is_active'] : 1,
                      ]);*/
                }
            }
        }
        return $tax;
    }

    /**
     * Delete a tax
     *
     * @param integer $taxId
     * @return mixed
     */
    public function destroy($taxId)
    {
        $organizationId = request()->_current_user->current_organization_id;

        if (!Tax::exists($taxId, $organizationId)) {
            abort(404, 'Tax ID not found.');
        }

        if (Tax::hasTransactions($taxId, $organizationId)) {
            abort(422, 'Can not delete this tax as it has ongoing transactions.');
        }
        $tax = Tax::where('id', $taxId)
            ->where('organization_id', $organizationId)->first();

        return $tax->delete();
    }

    public  function storeTaxHistory($tax,$data,$maxSortOrder){
        TaxHistory::create([
            'tax_id' => $tax['id'],
            'name' => $tax['name'],
            'rate' => $data['rate'],
            'organization_id' => $tax['organization_id'],
            'authority' => $tax['authority'],
            'sortorder' => $maxSortOrder + 1,
            'start_date' => Carbon::now(request()->get('_current_organization')->time_zone)->format('Y-m-d H:i:s'),
            'end_date' => null,
            'created_by' => $tax['created_by'],
            'platform_type' => json_encode([$tax['platform_type']]),
            'is_active' => isset($tax['is_active']) ? $tax['is_active'] : 1,
        ]);
    }
    private function getTaxType($data)
    {
        $organizationId = request()->_current_user->current_organization_id;
        $server = env('APP_SERVER');
        if($server && $server === 'live_server'){
            $userId = request()->get('_current_user')->id;
            if(!isset(request()->get('_current_user')->email)){
                $user =  User::where('id', $userId)->first();
                $userEmail = $user->email;
            }
            else{
                $userEmail = request()->get('_current_user')->email;
            }
            $envUSERs = explode(',',config('constants.EDIT_ITEM_UNIT_TAX_USER_EMAIL'));
            $envOrgIDs = explode(',',config('constants.EDIT_ITEM_UNIT_TAX_USER_ORG_ID'));
            $taxType = (in_array($organizationId,$envOrgIDs) && in_array($userEmail,$envUSERs)) ? (isset($data['type']) ? $data['type'] : 'percentage') : 'percentage';
        }else{
            $taxType = isset($data['type']) ? $data['type'] : 'percentage';
        }
        return ['tax_type' => $taxType];

    }
}
