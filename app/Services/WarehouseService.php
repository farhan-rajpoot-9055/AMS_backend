<?php

namespace App\Services;

use App\Models\Bill\BillItemDetail;
use App\Models\Country;
use App\Models\Invoice\InvoiceItemDetail;
use App\Models\Organization\Organization;
use App\Models\SalesOrder\SalesOrderItemDetail;
use App\Models\SalesReturn\CreditNoteDetails;
use App\Models\SalesReturn\SalesReturnDetails;
use App\Models\Stock;
use App\Models\Warehouse;
use Illuminate\Support\Facades\DB;

class WarehouseService
{
    /**
     * Get all warehouses
     *
     * @param string $sortBy
     * @param string $orderBy
     * @param null|integer $view
     * @return mixed
     */
    public function list($sortBy = 'created_at', $orderBy = 'desc', $view = null)
    {
        $organizationId = request()->_current_user->current_organization_id;

        $result = Warehouse::where('organization_id', $organizationId)
            ->with('country')
            ->orderBy($sortBy, $orderBy);

        if ($view) {
            return $result->paginate($view);
        }

        return $result->get();
    }

  public function listByName($sortBy = 'name', $orderBy = 'asc', $view = null)
  {
    $organizationId = request()->_current_user->current_organization_id;

    $result = Warehouse::where('organization_id', $organizationId)
    ->select(               
        DB::raw('(name) AS label'),'id','name','address','city','state','country_id','zip_code',
        'phone','email','is_active', 'platform_type','created_by','organization_id','created_at',
        'updated_at','deleted_at')
      ->with('country')
      //->orderBy($sortBy, $orderBy);
      ->orderByRaw("CAST(".$sortBy." AS UNSIGNED), ".$sortBy." ".$orderBy);

    if ($view) {
      return $result->paginate($view);
    }

    return $result->get();
  }

    public function ActiveList($sortBy = 'created_at', $orderBy = 'desc', $view = null)
    {
      $organizationId = request()->_current_user->current_organization_id;

      $result = Warehouse::where(['organization_id'=> $organizationId, 'is_active'=> 1])
      ->select(               
        DB::raw('(name) AS label'),'id','name','address','city','state','country_id','zip_code',
        'phone','email','is_active', 'platform_type','created_by','organization_id','created_at',
        'updated_at','deleted_at')
        ->with('country')
        ->orderBy($sortBy, $orderBy);

      if ($view) {
        return $result->paginate($view);
      }

      return $result->get();
    }

    /**
     * Get create data for warehouse creation
     *
     * @return array
     */
    public function getCreateData()
    {
        return [
            'countries' => Country::where('is_active', 1)->get()
        ];
    }

    /**
     * Create a warehouse
     *
     * @param array $data
     * @return mixed
     */
    public function store($data)
    {
        if(Warehouse::nameExists($data['name'], request()->_current_user->current_organization_id)) {
            abort('400', "Warehouse of the same name is already added.");
        }
        return Warehouse::create(
            [
                'name' => $data['name'],
                'address' => isset($data['address']) ? $data['address'] : null,
                'city' => isset($data['city']) ? $data['city'] : null,
                'state' => isset($data['state']) ? $data['state'] : null,
                'country_id' => isset($data['country_id']) ? $data['country_id'] : null,
                'zip_code' => isset($data['zip_code']) ? $data['zip_code'] : null,
                'phone' => isset($data['phone']) ? $data['phone'] : null,
                'email' => isset($data['email']) ? $data['email'] : null,
                'platform_type' => config('app.platform_type'),
                'organization_id' => isset($data['organization_id']) ?
                    $data['organization_id'] :
                    request()->_current_user->current_organization_id,
                    'is_active' => isset($data['is_active'])?$data['is_active'] : 1,
                'created_by' => isset($data['created_by']) ?
                    $data['created_by'] :
                    request()->_current_user->id
            ]
        );
    }

    /**
     * Get a warehouse
     *
     * @param integer $warehouseId
     * @return mixed
     */
    public function show($warehouseId)
    {
        $organizationId = request()->_current_user->current_organization_id;

        $warehouse = Warehouse::where('id', $warehouseId)
            ->where('organization_id', $organizationId)
            ->first();
        if (!$warehouse) {
            abort(422, 'Warehouse not found.');
        }
        return $warehouse;
    }

    /**
     * Get required data for warehouse edit
     *
     * @param integer $warehouseId
     * @return mixed
     */
    public function getEditData($warehouseId)
    {
        return [
            'warehouse' => $this->show($warehouseId),
            'countries' => Country::where('is_active', 1)->get()
        ];
    }

    /**
     * Update a warehouse
     *
     * @param array $data
     * @param integer $warehouseId
     * @return mixed
     */
    public function update($data, $warehouseId)
    {
        $organizationId = request()->_current_user->current_organization_id;

        if (!Warehouse::exists($warehouseId, $organizationId)) {
            abort(422, 'Warehouse not found.');
        }
        $update = [
            'name' => $data['name'],
            'address' => isset($data['address']) ? $data['address'] : null,
            'city' => isset($data['city']) ? $data['city'] : null,
            'state' => isset($data['state']) ? $data['state'] : null,
            'country_id' => isset($data['country_id']) ? $data['country_id'] : null,
            'zip_code' => isset($data['zip_code']) ? $data['zip_code'] : null,
            'phone' => isset($data['phone']) ? $data['phone'] : null,
            'email' => isset($data['email']) ? $data['email'] : null,
        ];
        $wareHouse = Warehouse::where('id', $warehouseId)->where('organization_id', $organizationId)->first();
        $wareHouse->update($update);
        return $wareHouse;
    }

    /**
     * Delete a warehouse
     *
     * @param integer $warehouseId
     * @return mixed
     */
    public function destroy($warehouseId)
    {
        $organizationId = request()->_current_user->current_organization_id;
        if (!Warehouse::exists($warehouseId, $organizationId)) {
            abort(422, 'Warehouse not found.');
        }
        if (Warehouse::isWarehousePrimary($warehouseId)) {
            abort(422, 'You can not delete a primary warehouse.');
        }
        if (Warehouse::hasTransactions($warehouseId, $organizationId)) {
            abort(422, 'Can not delete this warehouse as it is already in use.');
        }

        $warehouse = Warehouse::where('id', $warehouseId)
            ->where('organization_id', $organizationId)
            ->first();
        return $warehouse->delete();
    }

    /**
     * Delete bulk warehouse
     *
     * @param array $warehouseIds
     * @return mixed
     */
    public function bulkDestroy($warehouseIds)
    {
        $organizationId = request()->_current_user->current_organization_id;

        $warehouseIdsWithStock = Stock::where('organization_id', $organizationId)
            ->distinct()
            ->pluck('warehouse_id')
            ->toArray();
        $primaryWarehouseId = Organization::where('id', request()->get('_current_user')->current_organization_id)
            ->pluck('primary_warehouse_id')
            ->toArray();
        $warehouseIdsWithSalesItems = SalesOrderItemDetail::where('organization_id', $organizationId)
            ->distinct()
            ->pluck('warehouse_id')
            ->toArray();
        $warehouseIdsWithInvoicesItems = InvoiceItemDetail::where('organization_id', $organizationId)
            ->distinct()
            ->pluck('warehouse_id')
            ->toArray();
        $warehouseIdsWithBillsItems = BillItemDetail::where('organization_id', $organizationId)
            ->distinct()
            ->pluck('warehouse_id')
            ->toArray();
        $warehouseIdsWithSalesReturn = SalesReturnDetails::where('organization_id', $organizationId)
            ->distinct()
            ->pluck('warehouse_id')
            ->toArray();
        $warehouseIdsWithCreditNotes = CreditNoteDetails::where('organization_id', $organizationId)
            ->distinct()
            ->pluck('warehouse_id')
            ->toArray();
        $inUseWarehouseIds = array_unique(array_merge($warehouseIdsWithStock, $primaryWarehouseId,$warehouseIdsWithSalesItems,
            $warehouseIdsWithInvoicesItems,$warehouseIdsWithBillsItems,$warehouseIdsWithSalesReturn,$warehouseIdsWithCreditNotes));
        $idsTobeDeleted = array_values(array_diff($warehouseIds, $inUseWarehouseIds));

        DB::beginTransaction();

        foreach($idsTobeDeleted as $id) {
            $w = Warehouse::where('id', $id)
                ->where('organization_id', $organizationId)
                ->first();
            $w->delete();
        }

        DB::commit();
        if(count($idsTobeDeleted) == 0) {
            abort(422, 'Cannot delete warehouses that are already in use.');
        }
        return count($warehouseIds) != count($idsTobeDeleted)
            ? ['message' => 'Successfully deleted your selected Warehouses that are not in use. Could not delete the rest.']
            : ['message' => 'Successfully deleted all of your selected Warehouses.'];
    }

    /**
     * Mark a warehouse as primary
     *
     * @param $warehouseId
     */
    public function markAsPrimary($warehouseId)
    {
        $organization = Organization::find(request()->get('_current_user')->current_organization_id);
        if (!Warehouse::find($warehouseId)) {
            abort(422, 'Warehouse not found.');
        }
        if ($organization->primary_warehouse_id == $warehouseId) {
            abort(422, "Warehouse already marked as primary.");
        }
        $organization->update([
            'primary_warehouse_id' => $warehouseId
        ]);
    }
}
