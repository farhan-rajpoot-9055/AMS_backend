<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

trait PlatformType
{

    /**
     * Get the name of the "deleted at" column.
     *
     * @return string
     */
    public function getplatformTypeAtColumn()
    {
        return defined('static::PLATFORM_TYPE') ? static::PLATFORM_TYPE : 'platform_type';
    }
    /**
     * Get the fully qualified "platform type" column.
     *
     * @return string
     */
    public function getQualifiedPlatformTypeColumn()
    {
        return $this->qualifyColumn($this->getplatformTypeAtColumn());
    }

    protected static function boot()
    {
        parent::boot();

        static::addGlobalScope('approve', function (Builder $builder) {
//            var_dump($builder->getModel()->getTable());
//            dd($model);
            $table = $builder->getModel()->getTable();
//            $builder->where($table.'.platform_type','=','books');
//            if(env('IMS_INTEGRATION') == true){
//                $builder->orwhere($table.'.platform_type',null);
//            }
        });
    }
}
