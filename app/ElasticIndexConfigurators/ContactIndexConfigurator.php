<?php

namespace App\ElasticIndexConfigurators;

use ScoutElastic\IndexConfigurator;
use ScoutElastic\Migratable;

class ContactIndexConfigurator extends IndexConfigurator
{
    use Migratable;

    protected $name = 'seebiz_ims_contact';

    /**
     * @var array
     */
    protected $settings = [
        //
    ];
}