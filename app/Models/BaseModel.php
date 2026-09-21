<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BaseModel extends Model
{
    /**
     * Returns the full table name with db prefix for a model
     *
     * @return string
     */
    public static function getFullTableName()
    {
        return \DB::getTablePrefix() . with(new static)->getTable();
    }

    /**
     * Accessor of created at attribute
     *
     * @param $value
     * @return string
     */
    public function getCreatedAtAttribute($value)
    {
        return isset(request()->get('_current_organization')->time_zone) ?
            convertTimeToUserZone($value, request()->get('_current_organization')->time_zone) : $value;
    }

    /**
     * Accessor of updated attribute
     *
     * @param $value
     * @return string
     */
    public function getUpdatedAtAttribute($value)
    {
        return isset(request()->get('_current_organization')->time_zone) ?
            convertTimeToUserZone($value, request()->get('_current_organization')->time_zone) : $value;
    }
}
