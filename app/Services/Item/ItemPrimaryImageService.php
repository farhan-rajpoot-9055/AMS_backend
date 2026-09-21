<?php

namespace App\Services\Item;

use App\Models\Item\ItemPrimaryImage;

class ItemPrimaryImageService
{
    /**
     * Get all item units of an organization
     *
     * @param null|integer $view
     * @return mixed
     */
    public function list($view = null)
    {
        $itemPrimaryImage = ItemPrimaryImage::where('organization_id', request()->_current_user->current_organization_id);

        return $view ? $itemPrimaryImage->paginate($view) : $itemPrimaryImage->get();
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

        if (ItemPrimaryImage::imageExists($data['image'], $data['itemid'], $organizationId)) {
            ItemPrimaryImage::where('item_id', $data['itemid'])
              ->where('organization_id', $organizationId)
              ->delete();
            //return 'Item Primary Image already exists';
        }

        return ItemPrimaryImage::create([
            'image_path' => $data['image'],
            'item_id' => $data['itemid'],
            'created_by' => request()->_current_user->id,
            'organization_id' => $organizationId
        ]);
    }

    /**
     * Delete an item unit of an organization
     *
     * @param string $name
     * @return mixed
     */
    public function destroy($image, $itemid)
    {
        $organizationId = request()->_current_user->current_organization_id;

        if (!ItemPrimaryImage::imageExists($image, $itemid, $organizationId)) {
            abort(404, 'Item Primary Image not found.');
        }

        return ItemPrimaryImage::where('item_id', $itemid)
            ->where('organization_id', $organizationId)
            ->delete();
    }
}
