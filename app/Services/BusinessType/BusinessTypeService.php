<?php

namespace App\Services\BusinessType;

use Illuminate\Support\Facades\DB;
use App\Models\BusinessType;
use App\Services\ActivityLogService;

class BusinessTypeService
{
    private $activityLogService;
    public function __construct()
    {
        $this->activityLogService = new ActivityLogService();
    }

    /**
     * Get all Business Type
     *
     * @param integer $view
     * @param integer $page
     * @param integer $search
     * @return mixed
     */
    public function listBusinessType($view,$page,$search)
    {
        $business_type = BusinessType::get();
        if($search){
            $business_type = BusinessType::where('name', 'like', '%' .$search. '%' )
                ->orderByRaw('CASE
               WHEN name LIKE "'.$search.'%" THEN 1
               WHEN name LIKE "%'.$search.'%" THEN 2
               ELSE 3
               END');
        }else{
            $business_type = BusinessType::orderByRaw("CAST(name AS UNSIGNED), name ASC");
        }
        if($view){
            $business_type = $business_type->orderBy('name', 'asc')->paginate($view);
            return $business_type;
        }
        $business_type = $business_type->orderBy('name', 'asc')->get();
        return $business_type;
    }
}