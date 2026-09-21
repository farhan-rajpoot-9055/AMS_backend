<?php

namespace App\Services;

use App\Models\PaymentMode;
use Illuminate\Support\Facades\DB;

class PaymentModeService
{
    /**
     * Payment Mode list
     *
     * @param integer $view
     * @return mixed
     */
    public function list($page = null, $view = null)
    {
        $userId = request()->get('_current_user')->id;
        $org_id = request()->get('_current_user')->current_organization_id;
        $paymentModeNull = [];

        if( GetSharedOrganization($userId,$org_id) != true){
            $paymentModeNull = PaymentMode::where('organization_id', null)->orWhere('organization_id', 0)->where('is_active',1);
            $paymentModeNull = $paymentModeNull->orderBy('name')->select(DB::raw('(name) AS label'),
                DB::raw('(name) AS value'),'id','name','deletable','is_active', 'platform_type','created_by','organization_id','created_at',
                'updated_at','deleted_at')->get()->toArray();
        }
        $paymentMode = PaymentMode::where('organization_id', request()->_current_user->current_organization_id)->where('is_active',1);
        $paymentMode = $paymentMode->orderBy('name')->select(  DB::raw('(name) AS label'),
            DB::raw('(name) AS value'),'id','name','deletable','is_active', 'platform_type','created_by','organization_id','created_at',
            'updated_at','deleted_at')->get()->toArray();


        $paymentData =  array_unique(array_merge($paymentMode,$paymentModeNull), SORT_REGULAR);
        if ($view) {
            return GetCustomPagination($paymentData, $page, $view);
        }

        return $paymentData;
    }

    /**
     * Create payment mode for new organization
     *
     * @param array $data
     * @return array
     */
    public function store($data)
    {
        return PaymentMode::create([
            'name' => $data['name'],
            'is_active' => isset($data['is_active'])?$data['is_active'] : 1,
            'created_by' => request()->_current_user->id,
            'organization_id' => request()->_current_user->current_organization_id,
            'platform_type' => config('app.platform_type'),
        ]);
    }


    /**
     * Get a payment mode
     *
     * @param integer $paymentMethodId
     * @return mixed
     */
    public function show($paymentMethodId)
    {
        $organizationId = request()->_current_user->current_organization_id;

        if (!PaymentMode::exists($paymentMethodId, $organizationId)) {
            abort(404, 'Payment Mode ID not found.');
        }

        return PaymentMode::where('id', $paymentMethodId)
            ->where('organization_id', $organizationId)
            ->first();
    }

    /**
     * Update a payment mode
     *
     * @param array $data
     * @param integer $paymentMethodId
     * @return mixed
     */
    public function update($data, $paymentMethodId)
    {
        $organizationId = request()->_current_user->current_organization_id;

        if (!PaymentMode::exists($paymentMethodId, $organizationId)) {
            abort(404, 'Payment Mode ID not found.');
        }

        $d = PaymentMode::where('id', $paymentMethodId)->where('organization_id', $organizationId)->first();
        $d->update(['name' => $data['name']]);
        return $d;
    }

    /**
     * Delete a payment mode
     *
     * @param integer $paymentMethodId
     * @return mixed
     */
    public function destroy($paymentMethodId)
    {
        $organizationId = request()->_current_user->current_organization_id;

        if (!PaymentMode::exists($paymentMethodId, $organizationId)) {
            abort(404, 'Payment Mode ID not found.');
        }

        $d = PaymentMode::where('id', $paymentMethodId)->where('organization_id', $organizationId)->first();
        if ($d->deletable == 0){
            abort(422, 'Can not delete this payment mode as it is default.');
        }
        return $d->delete();
    }

}
