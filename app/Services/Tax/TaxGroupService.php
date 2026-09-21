<?php

namespace App\Services\Tax;

use App\Models\TaxGroup;
use App\Models\Tax;
use App\Models\TaxGroupDetails;
use App\Services\ActivityLogService;

class TaxGroupService
{
    private $activityLogService;

    public function __construct()
    {
        $this->activityLogService = new ActivityLogService();
    }
    /**
     * Get all tax Group
     *
     * @param string $sortBy
     * @param string $orderBy
     * @param null|integer $view
     * @return mixed
     */
    public function list($sortBy = 'created_at', $orderBy = 'desc', $view = null)
    {
        $organizationId = request()->_current_user->current_organization_id;

        $result = TaxGroup::where('organization_id', $organizationId)->whereNull('deleted_at')
            ->orderBy($sortBy, $orderBy);

        if ($view) {
            return $result->paginate($view);
        }

        return $result->get();
    }

    /**
     * Create a tax Group
     *
     * @param array $data
     * @return mixed
     */

    public function store($data)
    {
        $taxgroup =  TaxGroup::create([
            'name' => $data['name'],
            'created_by' => request()->_current_user->id,
            'organization_id' => request()->_current_user->current_organization_id,
            'platform_type' => config('app.platform_type'),
        ]);


        foreach ($data['_ids'] as $taxId){
            TaxGroupDetails::create([
                'tax_group_id' => $taxgroup->id,
                'tax_id' => $taxId,
                'platform_type' => config('app.platform_type'),
            ]);
        }

        $title = "TaxGroup Created";
        $subject_id = $taxgroup->id;
        $subject = 'TaxGroup';
        $model = "TaxGroup";
        $description = "TaxGroup ".$taxgroup->id." created";
        $this->activityLogService->store($title,'created',$subject_id,$subject,$description,$model);

        return $taxgroup;
    }

    /**
     * Get a tax group
     *
     * @param integer $taxgroupId
     * @return mixed
     */
    public function show($taxgroupId)
    {
        $organizationId = request()->_current_user->current_organization_id;

        if (!TaxGroup::exists($taxgroupId, $organizationId)) {
            abort(404, 'Tax Group ID not found.');
        }

        return TaxGroup::where('id', $taxgroupId)
            ->where('organization_id', $organizationId)
            ->with('taxGroupDetails')
            ->first();
    }


    /**
     * Get a tax group for edit
     *
     * @param integer $taxgroupId
     * @return mixed
     */
    public function getEditData($taxgroupId)
    {
        return $this->show($taxgroupId);
    }

    /**
     * Update a tax group
     *
     * @param array $data
     * @param integer $taxgroupId
     * @return mixed
     */
    public function update($data, $taxgroupId)
    {
        $organizationId = request()->_current_user->current_organization_id;

        if (!TaxGroup::exists($taxgroupId, $organizationId)) {
            abort(404, 'Tax Group ID not found.');
        }

//        if (TaxGroup::hasTransactions($taxgroupId, $organizationId)) {
//            abort(422, 'Can not update this tax group as it has ongoing transactions.');
//        }

        $tax = TaxGroup::where('id', $taxgroupId)->where('organization_id', $organizationId)->first();
        $dataTax = [
            'name' => $data['name'],
        ];
        $tax->update($dataTax);

        TaxGroupDetails::where('tax_group_id', $taxgroupId)->get()->each(function ($taxGroupDetails) {
            $taxGroupDetails->forceDelete();
                });
        foreach ($data['_ids'] as $taxId){
            TaxGroupDetails::create([
                'tax_group_id' => $taxgroupId,
                'tax_id' => $taxId,
                'platform_type' => config('app.platform_type'),
            ]);
        }

        $title = "TaxGroup Updated";
        $subject_id = $taxgroupId;
        $subject = 'TaxGroup';
        $model = "TaxGroup";
        $description = "TaxGroup ".$taxgroupId." Updated";
        $this->activityLogService->store($title,'Updated',$subject_id,$subject,$description,$model);

        return $tax;
    }


    /**
     * Delete a tax group
     *
     * @param integer $taxgroupId
     * @return mixed
     */
    public function destroy($taxgroupId)
    {
        $organizationId = request()->_current_user->current_organization_id;

        if (!TaxGroup::exists($taxgroupId, $organizationId)) {
            abort(404, 'Tax Group ID not found.');
        }

//        if (TaxGroup::hasTransactions($taxgroupId, $organizationId)) {
//            abort(422, 'Can not delete this tax as it has ongoing transactions.');
//        }
        $tax = TaxGroup::where('id', $taxgroupId)
            ->where('organization_id', $organizationId)->first();

        TaxGroupDetails::where('tax_group_id', $taxgroupId)->get()->each(function ($taxGroupDetails) {
            $taxGroupDetails->delete();
        });

        $title = "TaxGroup Deleted";
        $subject_id = $taxgroupId;
        $subject = 'TaxGroup';
        $model = "TaxGroup";
        $description = "TaxGroup ".$taxgroupId." Deleted";
        $this->activityLogService->store($title,'Deleted',$subject_id,$subject,$description,$model);

        return $tax->delete();
    }
}