<?php
namespace App\Http\Controllers\SalesOrder;

use Illuminate\Http\Request;
use App\Models\SalesOrder\SalesOrder;
use App\Models\SalesOrder\SalesOrderItemDetail;
use App\Models\Package\Package;
use App\Models\Package\PackageItemDetail;
use App\Models\Contact\Contact;
use App\Models\User;
use App\Models\Role;
use DB;
use App\Models\DeliveryMethod;
use App\Models\Stock;
use App\Models\Warehouse;
use App\Models\Item\Item;
use App\Http\Requests;
use App\Http\Controllers\Controller;

class SalesChartController extends Controller
{
    //
    public function index($dateRange)
    {
        if( $dateRange == 'today' ) 
        {
            // $up     = date('Y-m-d H:i:s',mktime(0, 0, 0, date("m")  , date("d"), date("Y"))) ;
            // $down     = date('Y-m-d H:i:s',mktime($diff, 0, 0, date("m")  , date("d"), date("Y"))) ;
            // $down   = mktime($diff, 0, 0, date("m")  , date("d"), date("Y"));
            $timezone  = +6; //(GMT -5:00) EST (U.S. & Canada) 
            $now =  gmdate("Y-m-d H:i:s", time() + 3600*($timezone)); 
            $totalHour = date( 'H', strtotime( $now ) ) +1;
            $time = [];
            $loopLimit = ceil($totalHour/3)*3;
            for ($i=0; $i <= $loopLimit ; $i=$i+3) { 
                # code...
                $time[] = $i;
            }
    
            $sales = [];
            foreach($time as $key=>$value)
            {
                $up         =   date('Y-m-d H:i:s',mktime($value, 0, 0, date("m")  , date("d"), date("Y"))) ;
                $down       =   date('Y-m-d H:i:s',mktime($value+3, 0, 0, date("m")  , date("d"), date("Y"))) ;
                // $salesOrder->whereBetween( 'orderDate', [ $up, $down ] )->sum('total');
                $sales[$value.'h'] =   SalesOrder::where( 'orgId', \Request::get('_current_user')->current_organization_id )
                                ->where('status','!=', 'Draft')
                                ->whereBetween( 'orderDate', [ $up, $down ] )->sum('total');
            }
            return response()->json($sales);
        }
        else if( $dateRange == 'week' )
        {
            $timezone   = +6; //(GMT -5:00) EST (U.S. & Canada)
            $thisWeek   = gmdate("Y-m-d", strtotime("this week"));
            $nextWeek   = gmdate("Y-m-d", strtotime("this sunday"));
            // $test       = date('Y-m-d', strtotime('+1 day', strtotime($thisWeek)));
            $weekDays=[];
            // $test=[];
            for ($i=0; $i<=6 ; $i++) 
            { 
                $days = date('D', strtotime('+'.$i.' day', strtotime($thisWeek)));
                $weekDays[$days]     = SalesOrder::where( 'orgId', \Request::get('_current_user')->current_organization_id )
                                ->where('status','!=', 'Draft')
                                ->whereDate( 'orderDate', date('Y-m-d', strtotime('+'.$i.' day', strtotime($thisWeek))) )->sum('total');
                // $weekDays[] = date('l', strtotime('+'.$i.' day', strtotime($thisWeek)));
            }
            // $test = gmdate("Y-m-d H:i:s", strtotime("this week") + 3600*($timezone));
            // $test = date("Y-m-d H:i:s", strtotime("this week"));
            // $test = date("Y-m-d H:i:s", strtotime("this week", strtotime('today')));
            // $test = date("Y-m-d H:i:s", strtotime("1 week ago", strtotime('today')));
            // $test = date('Y-m-d H:i:s',strtotime('last week'));
            return response()->json($weekDays);
            // return response()->json([$thisWeek,$nextWeek,$test]);
        }
        else if( $dateRange == 'month' )
        {
            // $first = date('Y-m-d',strtotime('first day of previous month'));
            // $last = date('Y-m-d',strtotime('last day of previous month'));
            // $totalDays = (int)date('d',strtotime('last day of previous month'));
            $first = date('Y-m-d',strtotime('first day of this month'));
            $last = date('Y-m-d',strtotime('last day of this month'));
            $next3days = date('j M', strtotime('+3 day', strtotime($first)));
            $totalDays = (int)date('d',strtotime('last day of this month'));
            // $test = date('Y-m-d');
            $monthDays = [];
            for ($i=0; $i<=27 ; $i = $i+3) 
            { 
                $days = date('j M', strtotime('+'.$i.' day', strtotime($first)));
                $up = date('Y-m-d', strtotime('+'.$i.' day', strtotime($first)));
                $down = date('Y-m-d', strtotime('+'.$i+'3'.' day', strtotime($first)));
                $monthDays[$days]     = SalesOrder::where( 'orgId', \Request::get('_current_user')->current_organization_id )
                                ->where('status','!=', 'Draft')
                                ->whereBetween( 'orderDate', [ $up, $down ] )->sum('total');
                // $weekDays[] = date('l', strtotime('+'.$i.' day', strtotime($thisWeek)));
            }
            if($totalDays > 28)
            {
                $days = date('j M',  strtotime($last));
                $beforeLast = date('Y-m-d', strtotime('+27 day', strtotime($first)));
                $monthDays[$days]     = SalesOrder::where( 'orgId', \Request::get('_current_user')->current_organization_id )
                                ->where('status','!=', 'Draft')
                                // ->whereDate( 'orderDate', date('Y-m-d',  strtotime($last)) )->sum('total');
                                ->whereBetween( 'orderDate', [ $beforeLast, $last ] )->sum('total');
            }
            // $test = date('j M', strtotime('+27 day', strtotime($first)));
            // return response()->json([$test,$next3days]);
            // return response()->json([$first,$next3days]);
            return response()->json($monthDays);
        }
        else if( $dateRange == 'sixMonth' )
        {
            $first = date('Y-m-d',strtotime('first day of -6 month'));
            // $last = date('Y-m-d',strtotime('this month'));
            // $test = SalesOrder::where( DB::raw('MONTH(orderDate)'), '=', date('n', strtotime('first day of -6 month')) )->sum('total');
            $months = [];

            for ($i=0; $i<=5 ; $i++) 
            { 
                $days = date('M y', strtotime('+'.$i.' month', strtotime($first)));
                $months[$days]     = SalesOrder::where( 'orgId', \Request::get('_current_user')->current_organization_id )
                                ->where('status','!=', 'Draft')
                                ->where( DB::raw('MONTH(orderDate)'), '=', date('n', strtotime('+'.$i.' month', strtotime($first))) )->sum('total');
            }
            return response()->json($months);
        }     
        else if( $dateRange == 'year' )
        {
            $first = date('Y-m-d',strtotime('first day of january'));
            // $last = date('Y-m-d',strtotime('this month'));
            // $test = SalesOrder::where( DB::raw('MONTH(orderDate)'), '=', date('n', strtotime('first day of -6 month')) )->sum('total');
            $months = [];

            for ($i=0; $i<=11 ; $i++) 
            { 
                $days = date('M y', strtotime('+'.$i.' month', strtotime($first)));
                $months[$days]     = SalesOrder::where( 'orgId', \Request::get('_current_user')->current_organization_id )
                                ->where('status','!=', 'Draft')
                                ->where( DB::raw('MONTH(orderDate)'), '=', date('n', strtotime('+'.$i.' month', strtotime($first))) )->sum('total');
            }
            return response()->json($months);
        }     

        // return response()->json([$test,$dateRange,"labooh",$up,$down,(int)$totalHour,$time,$loopLimit]);
    }


    
}
