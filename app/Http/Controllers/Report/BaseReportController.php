<?php

namespace App\Http\Controllers\Report;

use App\Http\Controllers\Controller;
use App\Models\Organization\Organization;

class BaseReportController extends Controller
{
    /**
     * @var mixed|string
     */
    protected $sortBy;

    /**
     * @var string
     */
    protected $orderBy;

    /**
     * @var int
     */
    protected $view;

    /**
     * @var int
     */
    protected $page;

    /**
     * @var mixed
     */
    protected $date_range;

    /**
     * @var mixed
     */
    protected $start;

    /**
     * @var mixed
     */
    protected $end;

    /**
     * @var int|string
     */
    protected $warehouseId;

    /**
     * @var mixed
     */
    protected $status;

    /**
     * @var int|string
     */
    protected $item;

    /**
     * @var array|string
     */
    protected $items;

    /**
     * @var int|string
     */
    protected $contactId;

    /**
     * @var int|string
     */
    protected $type;

    /**
     * BaseReportController constructor.
     */
    public function __construct()
    {
        $organization = Organization::find(request()->header('organization'));
        $this->sortBy = request()->get('sort_by') ? strtolower(request()->get('sort_by')) : 'created_at';
        $this->orderBy = strtolower(request()->get('order_by')) === 'asc' ? 'asc' : 'desc';
        $this->view = (int)request()->get('view');
        $this->page = (int)request()->get('page');
        //$this->startingDate = isset($organization->time_zone) ? convertTimeToUtcZone(request()->get('starting_date'), $organization->time_zone) : request()->get('starting_date');
        $this->date_range = (request()->date_range) ? request()->date_range : 'this_week';
        $this->start =  date("Y-m-d", strtotime(request()->get('start')))." 00:00:00";
        //dd($this->startingDate);
        //$this->endingDate = isset($organization->time_zone) ? convertTimeToUtcZone(request()->get('ending_date'), $organization->time_zone) : request()->get('ending_date');
        $this->end = request()->get('end');
        //dd($this->endingDate);
        $this->warehouseId = request()->get('warehouse_id') == null || strtolower(request()->get('warehouse_id')) == 'all'
            ? 'all' : (int)request()->get('warehouse_id');
        //var_dump(request()->get('contact_id'));
        $this->contactId = (request()->get('contact_id') == null || strtolower(request()->get('contact_id')) == 'all'
            || strtolower(request()->get('contact_id')) == "null")
            ? 'all' : (int)request()->get('contact_id');
        //var_dump($this->contactId);
        //dd('exit');
        $this->status = request()->get('status') == null || strtolower(request()->get('status')) == 'all'
            ? 'all' : strtolower(request()->get('status'));
        $this->item = request()->get('item') && strtolower(request()->get('item')) != 'all'
            ? (int)request()->get('item') : 'all';
        $this->items = request()->get('items') && strtolower(request()->get('items')) != 'all' ?
            explode(",", request()->get('items')) : 'all';
        //dd('exit');
        $this->type = request()->get('type') == null || strtolower(request()->get('type')) == ''
            ? null : strtolower(request()->get('type'));
    }
}
