<?php

namespace App\Traits;


trait ModulesTrait
{
    public function modules()
    {
        return '{"salesorder":"false","invoices":"false","estimates":"false","expenses":"false","paymentreceives":"false","purchaseorders":"false","bills":"false",}';
    }
}