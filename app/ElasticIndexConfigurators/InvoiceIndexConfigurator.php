<?php

namespace App\ElasticIndexConfigurators;

use ScoutElastic\IndexConfigurator;
use ScoutElastic\Migratable;

class InvoiceIndexConfigurator extends IndexConfigurator
{
    use Migratable;

    protected $name = 'seebiz_ims_invoice';

    /**
     * @var array
     */
    protected $settings = [
        //
    ];
}