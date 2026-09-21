<?php

namespace App\Services\Report;

class BaseReportService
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
     * @var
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
     * @var
     */
    protected $item;

    /**
     * @var
     */
    protected $items;

    /**
     * @var
     */
    protected $contactId;

    /**
     * @var
     */
    protected $type;

    /**
     * BaseReportService constructor.
     *
     * @param $sortBy
     * @param $orderBy
     * @param $view
     * @param $page
     * @param $date_range
     * @param $start
     * @param $end
     * @param $warehouseId
     * @param $contactId
     * @param $status
     * @param string $item
     * @param string $type
     * @param string|array $items
     */
    public function __construct($sortBy, $orderBy, $view, $page, $date_range, $start, $end, $warehouseId, $status, $contactId, $item = 'all', $items = 'all',$type = null)
    {
        $this->sortBy = $sortBy;
        $this->orderBy = $orderBy;
        $this->view = $view;
        $this->page = $page;
        $this->date_range = $date_range;
        $this->start = $start;
        $this->end = $end;
        $this->warehouseId = $warehouseId;
        $this->status = $status;
        $this->item = $item;
        $this->items = $items;
        $this->contactId = $contactId;
        $this->type = $type;
    }
}
