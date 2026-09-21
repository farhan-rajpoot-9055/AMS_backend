<?php

namespace App\ElasticIndexConfigurators;

use ScoutElastic\IndexConfigurator;
use ScoutElastic\Migratable;

class ItemIndexConfigurator extends IndexConfigurator
{
    use Migratable;

    protected $name = 'seebiz_ims_item';

    /**
     * @var array
     */
    protected $settings = [
        //
    ];
}