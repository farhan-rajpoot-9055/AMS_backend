<?php

namespace App\Services\Expense;

use Illuminate\Support\Facades\DB;
use App\Models\ExpenseCategory;
use App\Services\ActivityLogService;

class ExpenseCategoryService
{
    private $activityLogService;
    public function __construct()
    {
        $this->activityLogService = new ActivityLogService();
    }

    /**
     * logs the activity of invoice
     *
     * @param ExpenseCategory $expenseCategory
     * @param string $type
     * @param string $description
     */
    public function logActivity(ExpenseCategory $expenseCategory, $type, $description)
    {
        $title = 'ExpenseCategory ' . $type;
        $subject_id = $expenseCategory->id;
        $subject = 'ExpenseCategory';
        $model_name = 'ExpenseCategory';
        $model_key = $expenseCategory->id;
        $this->activityLogService->store($title,$type,$subject_id,$subject,$description,$model_name, $model_key);
    }

    /**
     * Get all Category
     *
     * @param string $sortBy
     * @param string $orderBy
     * @param null|integer $view
     * @param null|integer $page
     * @return mixed
     */
    public function listExpenseCategory($sortBy = 'name', $orderBy = 'desc', $view = null, $page = null)
    {
        $organizationId = request()->_current_user->current_organization_id;
        $result = ExpenseCategory::where('organization_id', $organizationId)->orWhere('organization_id', null)
            ->orderBy($sortBy, $orderBy)->select('*', DB::raw('(name) AS label'))->get()->toArray();
        if ($view) {
            return GetCustomPagination($result, $page, $view);
        }
        return $result;
    }

    /**
     * Create a Expense Category
     *
     * @param array $data
     * @return mixed
     */
    public function store($data)
    {
        $expenseCategory =  ExpenseCategory::create([
            'name'              => $data['name'],
            'is_active'         => isset($data['is_active'])?$data['is_active'] : 1,
            'sortorder'         => isset($data['sortorder'])?$data['sortorder'] : 0,
            'created_by'        => request()->_current_user->id,
            'organization_id'   => request()->_current_user->current_organization_id,
            'platform_type'     => config('app.platform_type'),
        ]);

        $this->logActivity($expenseCategory, 'Created', 'ExpenseCategory '.$expenseCategory->id.' Created');

        return $expenseCategory;
    }

    /**
     * Get a Category
     *
     * @param integer $id
     * @return mixed
     */
    public function show($id)
    {
        $organizationId = request()->_current_user->current_organization_id;

        if (!ExpenseCategory::exists($id, $organizationId)) {
            abort(404, 'Category ID not found.');
        }

        return ExpenseCategory::where('id', $id)
            ->where('organization_id', $organizationId)
            ->first();
    }

    /**
     * Get a Category for edit
     *
     * @param integer $categotyId
     * @return mixed
     */
    public function getEditData($categotyId)
    {
        return $this->show($categotyId);
    }

    /**
     * Update a Category
     *
     * @param array $data
     * @param integer $id
     * @return mixed
     */
    public function update($data, $id)
    {
        $organizationId = request()->_current_user->current_organization_id;

        if (!ExpenseCategory::exists($id, $organizationId)) {
            abort(404, 'Category not found.');
        }
        $data = [
            'name'              => $data['name'],
            'is_active'         => isset($data['is_active'])?$data['is_active'] : 1,
            'sortorder'         => isset($data['sortorder'])?$data['sortorder'] : 0,
        ];
        $expenseCategory = ExpenseCategory::where(['id' => $id, 'organization_id' => $organizationId])->first();
        $expenseCategory->update($data);

        $this->logActivity($expenseCategory, 'Updated', 'ExpenseCategory '.$id.' Updated');

        return $expenseCategory;
    }

    /**
     * Expense Category mark as active or inactive
     *
     * @param integer $id
     * @param string $status
     * @return mixed
     */
    public function markAsActiveOrInactive($id, $status)
    {
        $organizationId = request()->_current_user->current_organization_id;

        if (!ExpenseCategory::exists($id, $organizationId)) {
            abort(404, 'Expense Category ID not found.');
        }

        DB::beginTransaction();
        $expenseCategory = ExpenseCategory::where(['organization_id' => $organizationId, 'id' => $id])->first();
        $update = [
            'is_active' => $status == 'inactive' ? 0 : 1
        ];
        $expenseCategory->update($update);
        DB::commit();

        return $expenseCategory;
    }

    /**
     * Bulk Expense Category mark as active or inactive
     *
     * @param integer $id
     * @param string $status
     * @return mixed
     */
    public function bulkMarkAsActiveOrInactive($id, $status)
    {
        DB::beginTransaction();

        $expenseCategory = ExpenseCategory::whereIn('id', $id)->where('organization_id', request()->_current_user->current_organization_id)->get();
        $update = ['is_active' => $status == 'inactive' ? 0 : 1];
        foreach ($expenseCategory as $row) {
            $row->update($update);
        };
        DB::commit();

        return $expenseCategory;
    }

    /**
     * Delete a Expense Category
     *
     * @param integer $id
     * @return mixed
     */
    public function destroy($id)
    {
        $organizationId = request()->_current_user->current_organization_id;

        if (!ExpenseCategory::exists($id, $organizationId)) {
            abort(404, 'Expense Category not found.');
        }

        $expenseCategory = ExpenseCategory::where(['id' => $id, 'organization_id' => $organizationId])->first();

        $this->logActivity($expenseCategory, 'Deleted', 'ExpenseCategory '.$id.' Deleted');

        return $expenseCategory->delete();
    }
}