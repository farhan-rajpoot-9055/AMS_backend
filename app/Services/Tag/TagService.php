<?php

namespace App\Services\Tag;

use App\Models\Tag\Tag;
use App\Models\Tag\TagDetails;
use Illuminate\Support\Facades\DB;

class TagService
{
    /**
     * Get all Tages
     *
     * @param string $sortBy
     * @param string $orderBy
     * @param null|integer $view
     * @param null|integer $search
     * @return mixed
     */
    public function listTags($sortBy = 'created_at', $orderBy = 'desc', $view = null, $search= null)
    {
        $organizationId = request()->_current_user->current_organization_id;
        $result = Tag::where('organization_id', $organizationId)->with(['tagDetails'])
            ->orderBy($sortBy, $orderBy)->select('*', DB::raw('(name) AS label'));
        if($search){
            $result = $result->where('name', 'like', '%' .$search. '%' )
                ->orderByRaw('CASE
               WHEN name LIKE "'.$search.'%" THEN 1
               WHEN name LIKE "%'.$search.'%" THEN 2
               ELSE 3
               END');
        }
        if ($view) {
            return $result->paginate($view);
        }
        $result = $result->get();
        return $result;
    }

    /**
     * Create a Tag
     *
     * @param array $data
     * @return mixed
     */
    public function store($data)
    {
        $tag = Tag::create([
            'name'           => $data['name'],
            'mandatory'      => $data['mandatory'],
            'is_active'      => isset($data['is_active'])?$data['is_active'] : 1,
            'sortorder'      => isset($data['sortorder'])?$data['sortorder'] : 0,
            'platform_type'  => config('app.platform_type'),
            'created_by'     => request()->_current_user->id,
            'organization_id'=> request()->_current_user->current_organization_id,
        ]);
        
        foreach ($data['tag_options'] as $value) {
            $tagOptions[] = TagDetails::create([
        
                'tag_id'         => $tag->id,
                'name'           => $value['name'],
                'is_active'      => isset($value['is_active'])?$value['is_active'] : 1,
                'sortorder'      => isset($value['sortorder'])?$value['sortorder'] : 0,
                'created_by'     => request()->get('_current_user')->id,
                'organization_id'=> request()->_current_user->current_organization_id,
            ]);
        }

        return [
            'tag'           =>  $tag,
            'tag_options'   =>  $tagOptions,
        ];
    } 

    /**
     * Get a Tag
     *
     * @param integer $tagId
     * @return mixed
     */
    public function show($tagId)
    {
        $organizationId = request()->_current_user->current_organization_id;

        if (!Tag::exists($tagId, $organizationId)) {
            abort(404, 'Tag ID not found.');
        }

        return Tag::where('id', $tagId)
            ->where('organization_id', $organizationId)->with('tagDetails')
            ->first();
    }

    /**
     * Get a Tag for edit
     *
     * @param integer $tagId
     * @return mixed
     */
    public function getEditData($tagId)
    {
        return $this->show($tagId);
    }

    /**
     * Update a Tag
     *
     * @param array $data
     * @param integer $tagId
     * @return mixed
     */
    public function update($data, $tagId)
    {
        $organizationId = request()->_current_user->current_organization_id;

        if (!Tag::exists($tagId, $organizationId)) {
            abort(404, 'Tag ID not found.');
        }

         // update Tag Data.         
        $tag = Tag::where('id', $tagId)->first()->update([

            'name'           => $data['name'],
            'mandatory'      => $data['mandatory'],
            'is_active'      => isset($data['is_active'])?$data['is_active'] : 1,
            'sortorder'      => isset($data['sortorder'])?$data['sortorder'] : 0,
            'platform_type'  => config('app.platform_type'),
            'created_by'     => request()->_current_user->id,
            'organization_id'=> request()->_current_user->current_organization_id,
        ]);
        
         // Delete tagDetails Data.
        $tagDetails = TagDetails::where('tag_id', $tagId)->get();
        foreach ($tagDetails as $tagDetail) {
            $tagDetail->forceDelete();
        }
         
        //Add TagDetails New Data.
        foreach ($data['tag_options'] as $value) {
            $tagOptions[] = TagDetails::create([
        
                'tag_id'         => $tagId,
                'name'           => $value['name'],
                'is_active'      => isset($value['is_active'])?$value['is_active'] : 1,
                'sortorder'      => isset($value['sortorder'])?$value['sortorder'] : 0,
                'created_by'     => request()->get('_current_user')->id,
                'organization_id'=> request()->_current_user->current_organization_id,
            ]);
        }

        return [
            'tag'           =>  $tag,
            'tag_options'   =>  $tagOptions,
        ];
    }

    /**
     * Delete a Tag
     *
     * @param integer $tagId
     * @return mixed
     */
    public function destroy($tagId)
    {
        $this->tag = Tag::where('id', $tagId)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->first();
        if (!$this->tag) {
            abort(404, "tag not found");
        }

        DB::beginTransaction();
        $this->tag->delete();
        $tagDetails = TagDetails::where('tag_id', $tagId)->get();
        $tagDetails->each(function ($tagDetail) {
            $tagDetail->delete();
        });
        DB::commit();
    }

     /**
     * Tag mark as active or inactive
     *
     * @param integer $tagId
     * @param string $status
     * @return mixed
     */
    public function markAsActiveOrInactive($tagId, $status)
    {
        $organizationId = request()->_current_user->current_organization_id;

        if (!Tag::exists($tagId, $organizationId)) {
            abort(404, 'Tag ID not found.');
        }

        DB::beginTransaction();
        $tag = Tag::where(['organization_id' => $organizationId, 'id' => $tagId])->first();
        $update = [
            'is_active' => $status == 'inactive' ? 0 : 1
        ];
        $tag->update($update);
        DB::commit();

        return $tag;
    }


}
