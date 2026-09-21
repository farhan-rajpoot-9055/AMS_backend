<?php

namespace App\Services\Item;

use App\Models\Item\ItemUnit;
use Illuminate\Support\Facades\DB;


class ItemUnitService
{
    /**
     * Get all item units of an organization
     *
     * @param null|integer $view
     * @return mixed
     */
    public function list($view = null)
    {
        $userId = request()->get('_current_user')->id;
        $org_id = request()->get('_current_user')->current_organization_id;

        $itemUnitsWithOrg = ItemUnit::where('organization_id', request()->_current_user->current_organization_id)
            ->select(
                DB::raw('(name) AS value'),
                'id', 'name', 'platform_type', 'created_by', 'organization_id', 'created_at', 'updated_at', 'deleted_at'
            );
        if( GetSharedOrganization($userId,$org_id) == true){
            $itemUnitsWithOrg = $itemUnitsWithOrg->whereNotNull('created_by')
                ->where('organization_id',$org_id);
        }
        $itemUnitsWithOrg=$itemUnitsWithOrg->get();

        $itemUnitsWithoutOrg = ItemUnit::whereNull('organization_id')
            ->select(
                DB::raw('(name) AS value'),
                'id', 'name', 'platform_type', 'created_by', 'organization_id', 'created_at', 'updated_at', 'deleted_at'
            );
//        if( GetSharedOrganization($userId,$org_id) == true){
//            $itemUnitsWithoutOrg = $itemUnitsWithoutOrg->whereNotNull('created_by')
//                ->where('organization_id',$org_id);
//        }
        $itemUnitsWithoutOrg=$itemUnitsWithoutOrg->get();

        // Merge both collections
        $allItemUnits = $itemUnitsWithOrg->merge($itemUnitsWithoutOrg);
        return $allItemUnits->unique('name')->values()->all();
        
    }

    /**
     * Create an item unit of an organization
     *
     * @param array $data
     * @return mixed
     */
    public function store($data)
    {
        $organizationId = request()->_current_user->current_organization_id;

        if (ItemUnit::nameExists($data['name'], $organizationId)) {
            return 'Item unit name already exists';
        }

        return ItemUnit::create([
            'name' => $data['name'],
            'created_by' => request()->_current_user->id,
            'organization_id' => $organizationId,
            'platform_type' => config('app.platform_type'),
        ]);
    }

    /**
     * Delete an item unit of an organization
     *
     * @param string $name
     * @return mixed
     */
    public function destroy($name)
    {
        $organizationId = request()->_current_user->current_organization_id;

        if (!ItemUnit::nameExists($name, $organizationId)) {
            abort(404, 'Item unit not found.');
        }

        return ItemUnit::where('name', $name)
            ->where('organization_id', $organizationId)
            ->delete();
    }
}
