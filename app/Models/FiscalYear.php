<?php

namespace App\Models;

use App\Models\BaseModel;

use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class FiscalYear extends BaseModel
{
//    use SoftDeletes;
    use HasFactory;

    protected $table = 'fiscal_years';

    protected $fillable = ['fiscal_year'];
    // Disable timestamps
    public $timestamps = false;

    public static function defaultFiscalYears()
    {
        return [
            [
                
                'fiscal_year' => 'January - December'
            ],
            [
                
                'fiscal_year' => 'February - January'
            ],
            [
                
                'fiscal_year' => 'March - February'
            ],
            [
                
                'fiscal_year' => 'April - March'
            ],
            [
                
                'fiscal_year' => 'May - April'
            ],
            [
                
                'fiscal_year' => 'June - May'
            ],
            [
                
                'fiscal_year' => 'July - June'
            ],
            [
                
                'fiscal_year' => 'August - July'
            ],
            [
                
                'fiscal_year' => 'September - August'
            ],
            [
                
                'fiscal_year' => 'October - September'
            ],
            [
                
                'fiscal_year' => 'November - October'
            ],
            [
                
                'fiscal_year' => 'December - November'
            ]
        ];
    }

}
