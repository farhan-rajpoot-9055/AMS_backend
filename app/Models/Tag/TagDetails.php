<?php

namespace App\Models\Tag;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

//use Illuminate\Database\Eloquent\Factories\HasFactory;

class TagDetails extends BaseModel
{
    use SoftDeletes;

    protected $table = 'tags_details';

    protected $fillable = [
        'tag_id',
        'name',
        'is_active',
        'sortorder',
        'created_by',
        'organization_id'
    ];

    /**
     * Find tag id for a specific organization
     *
     * @param  integer $tagId
     * @param  integer $organizationId
     * @return mixed
     */
    public static function exists($tagId, $organizationId)
    {
        return self::where('id', $tagId)
            ->where('organization_id', $organizationId)
            ->exists();
    }

    /**
     * Make relation with tag Model.
     */
    public function tag()
    {
        return $this->belongsTo(Tag::class, 'tag_id');
    }


}
