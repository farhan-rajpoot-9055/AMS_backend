<?php

namespace App\Services\Category;

use App\Models\Category\GeneralCategory;
use Illuminate\Support\Facades\DB;
use App\Models\Category\Category;
use App\Services\ActivityLogService;

class CategoryService
{
    private $category;
    private $activityLogService;
    public function __construct()
    {
        $this->category = new Category;
        $this->activityLogService = new ActivityLogService();
    }

    /**
     * logs the activity of Category
     *
     * @param Category $invoice
     * @param string $type
     * @param string $description
     */
    public function logActivity(Category $category, $type, $description)
    {
        $title = 'Category' . $type;
        $subject_id = $category->id;
        $subject = 'Category';
        $model_name = 'Category';
        $model_key = $category->id;
        $this->activityLogService->store($title,$type,$subject_id,$subject,$description,$model_name, $model_key);
    }

    /**
     * Get all Category
     *
     * @param string $sortBy
     * @param string $orderBy
     * @param null|integer $view
     * @param integer $page
     * @param string $filter
     * @return mixed
     */
    public function listCategory($sortBy = 'name', $orderBy = 'desc', $view = null, $page = null , $filter = 'all')
    {
        $organizationId = request()->_current_user->current_organization_id;
        $categoryData = Category::select('*',DB::raw('(name) AS label'))
            ->where('organization_id', $organizationId)->withCount('item')
            ->orderBy($sortBy, $orderBy)->get()->toArray();
        // hide this because this is mentioned in https://seebizz.atlassian.net/browse/BMS-3879
        /*if($filter == 'item'){
            $uncategorized = ['id'=>0,'name'=>'Uncategorized','slug'=>'uncategorized','label'=>'Uncategorized'];
            array_unshift($categoryData, $uncategorized);
        }*/
        if ($view) {
            return GetCustomPagination($categoryData, $page, $view);
        }
        return $categoryData;
    }

    /**
     * Get General Category
     * @param string $sortBy
     * @param string $orderBy
     * @param null|integer $view
     * @return mixed
     */
    public function getGeneralCategories($sortBy = 'name', $orderBy = 'desc', $view = null, $page = null)
    {
        $organizationId = request()->_current_user->current_organization_id;
        $category = Category::where('organization_id',$organizationId)->select('slug')->get()->toArray();
        $generalCategoryData = GeneralCategory::whereNotIn('slug', $category)->where('is_active',1)->orderBy($sortBy, $orderBy)->get()->toArray();
        if ($view) {
            return GetCustomPagination($generalCategoryData, $page, $view);
        }
        return $generalCategoryData;
    }

    /**
     * Create a  Category
     *
     * @param array $data
     * @return mixed
     */
    public function store($data)
    {
        $organizationId = request()->_current_user->current_organization_id;
//        $gcategoryExist = GeneralCategory::nameExists($data['name']);
        $categoryExist = Category::categoryNameExists($data['name'],$organizationId);

        if( $categoryExist) {
            abort(422, 'Category name already exists');
        }

//        $gCategory = GeneralCategory::where(['name' => $data['name']])->first();
//        dd($gCategory);
//        if(!$gCategory){
//            $gCategory = GeneralCategory::create([
//                'name' => $data['name'],
//                'slug' => str_replace([' ', '/', '@', '.', ',', '&'], '-', strtolower($data['name'])),
//                'organization_id' => $organizationId,
//                'is_active' => 0,
//                'description' => isset($data['description']) ? $data['description'] : null,
//                'created_by' => request()->_current_user->id,
//            ]);
//        }
        $Category = $this->storeCategory($data);

        $this->logActivity(
            $Category,
            $type = 'Created',
            $description = 'Category '.$Category->id.'created'
        );

        return $Category;
    }


    /**
     * import  Categories
     *
     * @param array $data
     * @return mixed
     */
    public function importCategories($data)
    {
        $organizationId = request()->_current_user->current_organization_id;
        $user_id = request()->_current_user->id;
        $generalCategory = GeneralCategory::whereIn('id', $data['categories'])->get()->toArray();
        $old_categories = Category::where(['created_by'=>$user_id,'organization_id'=>$organizationId])->get()->pluck('slug')->toArray();
        $categories = [];
        foreach($generalCategory as $category) {
            if (!in_array($category['slug'], $old_categories)) {
                $categories[] = Category::create([
                    'name' => $category['name'],
                    'slug' => $category['slug'],
                    'description' => isset($category['description']) ? $category['description'] : null,
                    'platform_type' => config('app.platform_type'),
                    'organization_id' => request()->_current_user->current_organization_id,
                    'created_by' => request()->_current_user->id,
                ]);
            }
//            else{
//                $categories[] = $category['name'].' Category Already Exist';
//            }
        }
        return $categories;
    }

    /**
     * Get a Category
     *
     * @param integer $categotyId
     * @return mixed
     */
    public function show($categotyId)
    {
        $organizationId = request()->_current_user->current_organization_id;
        if (!Category::exists($categotyId, $organizationId)) {
            abort(404, 'Category ID not found.');
        }
        $category =  Category::where('id', $categotyId)->where('organization_id', $organizationId)->first();
        $category->category_owner = true;
        return $category;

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
     * @param integer $categoryId
     * @return mixed
     */
    public function update($data, $categoryId)
    {
        $organizationId = request()->_current_user->current_organization_id;
//        $gcategoryExist = GeneralCategory::nameExists($data['name']);
        $categoryExist = Category::where('name', $data['name'])
            ->where('organization_id', $organizationId)
            ->whereNotIn('id',[$categoryId])
            ->exists();

        if (!Category::exists($categoryId, $organizationId)) {
            abort(404, 'Category not found.');
        }
        $category = Category::where('id', $categoryId)->where('organization_id', $organizationId)->first();

        if ($categoryExist ) {
            //$category->update(['description' => isset($data['description']) ? $data['description'] : null]);
            abort(422, 'Category name already exists');
        } else {

            $category->update([
                'name' => $data['name'],
                'description' => isset($data['description']) ? $data['description'] : null,
            ]);
        }


        $this->logActivity(
            $category,
            $type = 'Updated',
            $description = 'Category '.$categoryId.'Updated'
        );

        return $category;
    }

    /**
     * Category mark as active or inactive
     *
     * @param integer $categoryId
     * @param string $status
     * @return mixed
     */
    public function markAsActiveOrInactive($categoryId, $status)
    {
        $organizationId = request()->_current_user->current_organization_id;

        if (!Category::exists($categoryId, $organizationId)) {
            abort(404, 'Category ID not found.');
        }

        DB::beginTransaction();
        $category = Category::where(['organization_id' => $organizationId, 'id' => $categoryId])->first();
        $update = [
            'is_active' => $status == 'inactive' ? 0 : 1
        ];
        $category->update($update);
        DB::commit();

        return $category;
    }

    /**
     * Bulk Category mark as active or inactive
     *
     * @param integer $categoryId
     * @param string $status
     * @return mixed
     */
    public function bulkMarkAsActiveOrInactive($categoryId, $status)
    {
        DB::beginTransaction();

        $category = Category::whereIn('id', $categoryId)
            ->where('organization_id', request()->_current_user->current_organization_id)->get();
        $update = ['is_active' => $status == 'inactive' ? 0 : 1];
        foreach ($category as $row) {
            $row->update($update);
        };
        DB::commit();

        return $category;
    }

    /**
     * Delete a Category
     *
     * @param integer $categoryId
     * @return mixed
     */
    public function destroy($categoryId)
    {
        $organizationId = request()->_current_user->current_organization_id;
        $category = Category::where('id', $categoryId)->where('organization_id', $organizationId)->first();
        if (!$category) {
            abort(404, 'Category not found.');
        }

        $checkCategory = Category::existInItem($categoryId, $organizationId);
        if ($checkCategory) {
            abort(404, 'The category cannot be deleted as it is associated with products.');
        }

        $title = ' Category Deleted';
        $type = 'Deleted';
        $subject_id = $categoryId;
        $subject = ' Category';
        $model = ' Category';
        $description = ' Category '.$categoryId.' Deleted';
        $this->activityLogService->store($title, $type, $subject_id, $subject, $description, $model);

        return $category->delete();
    }

    private function storeCategory($data)
    {
        $Category =  Category::create([
                'name'              => $data['name'],
                'slug'              => str_replace([' ', '/', '@', '.', ',', '&'], '-', strtolower($data['name'])),
                'description'       => isset($data['description']) ? $data['description'] : null,
                'is_active'         => 1,
                'sortorder'         => isset($data['sortorder']) ? $data['sortorder'] : 0,
                'created_by'        => request()->_current_user->id,
                'organization_id'   => request()->_current_user->current_organization_id,
                'platform_type'     => config('app.platform_type'),
            ]);
        return $Category;
    }
}