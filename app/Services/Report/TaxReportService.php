<?php

namespace App\Services\Report;

use App\Models\Bill\Bill;
use App\Models\Bill\BillItemDetail;
use App\Models\Invoice\InvoiceItemDetail;
use App\Models\Organization\Organization;
use App\Models\Currency\Currency;
use App\Models\Item\Item;
use App\Models\Tax;
use App\Models\Warehouse;
use App\Models\TaxHistory;
use App\Models\Contact\Contact;
use App\Models\Invoice\Invoice;
use Carbon\Carbon;
use App\Helpers;

class TaxReportService extends BaseReportService
{
    /**
     * TaxReportService constructor.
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
     * @param $item
     * @param $items
     */
    public function __construct($sortBy, $orderBy, $view, $page,$date_range, $start, $end, $warehouseId, $status, $contactId, $item, $items)
    {
        parent::__construct($sortBy, $orderBy, $view, $page,$date_range, $start, $end, $warehouseId, $status, $contactId, $item, $items);
    }

    public function getTaxSummaryReport()
    {
        $dateRange = [];
        $today = convertTimeToUserZone(
            date('Y-m-d H:i:s'),
            request()->get('_current_organization')->time_zone,
            'Y-m-d 00:00:00'
        );
        if (!$this->date_range) {
            $this->date_range = 'this_month';
        }
        if ($this->date_range) {
            $dateRange = DateRangeFilter($this->date_range, $today, $this->start, $this->end);
        }
        $orgId = request()->get('_current_user')->current_organization_id;
        $taxHistory = Tax::where('organization_id', $orgId)
            ->whereNull('deleted_at')
            ->groupBy('taxes.id');
        $taxHistory = $this->view ? $taxHistory->paginate($this->view) : $taxHistory->get();
        //dd($taxHistory);
        $expected_tax_to_collect = $collected_tax = 0;
        $expected_tax_to_pay = $paid_tax = 0;
        foreach ($taxHistory as $key => $tax){
            // tax summary from invoices
            $totalTax = InvoiceItemDetail::where(['invoice_item_details.organization_id' => $orgId, 'invoice_item_details.tax_id' => $tax->id])
                ->join('invoices', 'invoices.id', '=','invoice_item_details.invoice_id')
                ->where('invoices.organization_id', $orgId)
                ->whereNull('invoices.deleted_at')
                ->whereNull('invoice_item_details.deleted_at');
            if ($dateRange['start'] === $dateRange['end']) {
                $totalTax->whereDate('invoices.invoice_date', $dateRange['start']);
            } else {
                $totalTax->whereBetween('invoices.invoice_date',[$dateRange['start'], $dateRange['end']]);
            }
            $totalTaxAmount = (clone $totalTax)->whereNotIn('invoices.status',['draft','void'])->sum('invoice_item_details.tax_amount');
            $totalTaxPaid = $totalTax->whereIn('invoices.status',['paid'])->sum('invoice_item_details.tax_amount');
            $taxHistory[$key]['invoice_tax_amount'] = formatNumber($totalTaxAmount, 'price');
            $taxHistory[$key]['invoice_paid_tax'] = formatNumber($totalTaxPaid, 'price');
            $expected_tax_to_collect += $totalTaxAmount;
            $collected_tax += $totalTaxPaid;
            // tax summary from bills
            $taxHistory[$key]['bill_tax_amount'] = 0;
            $taxHistory[$key]['bill_paid_tax'] = 0;
            $billTaxes = BillItemDetail::select('bill_item_details.*', 'bills.id as bill_id', 'bills.status as bill_status')
                ->where(['bill_item_details.organization_id' => $orgId, 'bill_item_details.tax_id' => $tax->id])
                ->join('bills', 'bills.id', '=','bill_item_details.bill_id')
                ->where('bills.organization_id', $orgId)
                ->whereNull('bills.deleted_at')
                ->whereNull('bill_item_details.deleted_at');
            if ($dateRange['start'] === $dateRange['end']) {
                $billTaxes->whereDate('bills.bill_date', $dateRange['start']);
            } else {
                $billTaxes->whereBetween('bills.bill_date',[$dateRange['start'], $dateRange['end']]);
            }
            $billTaxes = $billTaxes->whereNotIn('bills.status',['draft','void'])->get();
            foreach ($billTaxes as $billTax){
                $taxAmount = ($billTax['rate'] * ($billTax['tax_rate'] / 100)) * $billTax->quantity;
                $expected_tax_to_pay += $taxAmount;
                $billPaidTax = ($billTax->bill_status == 'paid') ? $taxAmount : 0;
                $paid_tax += $billPaidTax;
                $taxHistory[$key]['bill_tax_amount'] += formatNumber($taxAmount, 'price');
                $taxHistory[$key]['bill_paid_tax'] = formatNumber($paid_tax, 'price');
            }
        }

        return [
            'data' => $taxHistory,
            'expected_tax_to_collect' => formatNumber($expected_tax_to_collect, 'price'),
            'collected_tax' => formatNumber($collected_tax, 'price'),
            'expected_tax_to_pay' => formatNumber($expected_tax_to_pay, 'price'),
            'paid_tax' => formatNumber($paid_tax, 'price'),
            'organization' => Organization::where('id', request()->get('_current_user')->current_organization_id)->with(['baseCurrency'])->first(),
        ];
    }

    /**
     * Returns the Tax details report in pdf
     *
     * @return mixed
     */
    public function getTaxSummaryReportPdf()
    {
        $dateRange =[];
        $startingDate = null;
        $endingDate = null;
        $this->view = 0;
        $organization = Organization::where('id', request()->get('_current_user')->current_organization_id)->first();
        $currency = Currency::where('organization_id', $organization->id)->where('id', $organization->base_currency_id)->first();
        $taxSummary = $this->getTaxSummaryReport();
        $today = convertTimeToUserZone(
            date('Y-m-d H:i:s'),
            request()->get('_current_organization')->time_zone,
            'Y-m-d 00:00:00'
        );
        if (!$this->date_range) {
            $this->date_range = 'this_month';
        }
        if ($this->date_range) {
            $dateRange = DateRangeFilter($this->date_range, $today, $this->start, $this->end);
        }
        if(!empty($dateRange)){
            $startingDate = $dateRange['start'];
            $endingDate = $dateRange['end'];
        }
        return \PDF::loadView(
            'pdf.tax-summary-report-pdf',
            [
                'result' =>
                    [
                        $taxSummary['data'],
                        [
                            'expected_tax_to_collect' => $taxSummary['expected_tax_to_collect'],
                            'collected_tax' => $taxSummary['collected_tax'],
                            'expected_tax_to_pay' => $taxSummary['expected_tax_to_pay'],
                            'paid_tax' => $taxSummary['paid_tax'],
                        ],
                        $organization,
                        $startingDate,
                        $endingDate,
                        $currency,
                    ]
            ]
        )->stream();
    }


    /**
     * Returns the tax details report
     *
     * @return array
     */
    public function getTaxDetailsReport()
    {
        $dateRange = [];
        $today = convertTimeToUserZone(
            date('Y-m-d H:i:s'),
            request()->get('_current_organization')->time_zone,
            'Y-m-d 00:00:00'
        );
        if (!$this->date_range) {
            $this->date_range = 'this_month';
        }
        if ($this->date_range) {
            $dateRange = DateRangeFilter($this->date_range, $today, $this->start, $this->end);
        }
        $orgId = request()->get('_current_user')->current_organization_id;
        $itemIds = $this->getItemIds($orgId,$dateRange);
        $items = Item::select('id', 'name', 'sku', 'unit', 'purchase_unit_price', 'sales_unit_price')
            ->where('organization_id', $orgId)->whereNull('deleted_at')->orderBy('name','asc');
        $items = ($this->items !== 'all') ? $items->whereIn('items.id', $this->items) : $items->whereIn('items.id', $itemIds);
        $items = $this->view ? $items->paginate($this->view) : $items->get();
        $total_tax_amount = $total_tax_paid = 0;
        $total_tax_bill_amount = $total_tax_bill_paid = 0;
        foreach ($items as $key => $item){
            // tax details from invoices
            $ItemTaxDetails = InvoiceItemDetail::select('invoice_item_details.*', 'invoices.id as invoice_id', 'invoices.status as invoice_status')
                ->where(['invoice_item_details.organization_id' => $orgId, 'invoice_item_details.item_id' => $item->id])
                ->join('invoices', 'invoices.id', '=','invoice_item_details.invoice_id')
                ->where('invoices.organization_id', $orgId)
                ->whereNull('invoices.deleted_at')
                ->whereNotNull('invoice_item_details.tax_id')
                ->whereNull('invoice_item_details.deleted_at')
                ->whereNotIn('invoices.status',['draft','void']);
                //->groupBy('invoice_item_details.tax_id');
            if ($dateRange['start'] === $dateRange['end']) {
                $ItemTaxDetails->whereDate('invoices.invoice_date', $dateRange['start']);
            } else {
                $ItemTaxDetails->whereBetween('invoices.invoice_date',[$dateRange['start'], $dateRange['end']]);
            }
            $ItemTaxDetails = $ItemTaxDetails->get();
            $itemTaxes = [];
            $taxIds = [];

            foreach ($ItemTaxDetails as $j=>$ItemTaxDetail){
                if(!in_array($ItemTaxDetail->tax_id, $taxIds)){
                    $taxIds[] = $ItemTaxDetail->tax_id;
                    $itemTaxes[$ItemTaxDetail->tax_id]['tax_id'] = $ItemTaxDetail->tax_id;
                    $itemTaxes[$ItemTaxDetail->tax_id]['tax_name'] = $ItemTaxDetail->tax_name;
                    $itemTaxes[$ItemTaxDetail->tax_id]['tax_rate'] = $ItemTaxDetail->tax_rate.'%';
                    $itemTaxes[$ItemTaxDetail->tax_id]['invoice_tax_amount'] = $ItemTaxDetail->tax_amount;
                    $itemTaxes[$ItemTaxDetail->tax_id]['quantity'] = formatNumber($ItemTaxDetail->quantity,'quantity');
                    $itemTaxes[$ItemTaxDetail->tax_id]['invoice_paid_tax'] = ($ItemTaxDetail['invoice_status'] == 'paid') ? formatNumber($ItemTaxDetail->tax_amount, 'price') : 0;
                    $itemTaxes[$ItemTaxDetail->tax_id]['bill_tax_amount'] = 0;
                    $itemTaxes[$ItemTaxDetail->tax_id]['bill_paid_tax'] = 0;
                    $total_tax_amount += $ItemTaxDetail->tax_amount;
                    $total_tax_paid += $itemTaxes[$ItemTaxDetail->tax_id]['invoice_paid_tax'];
                }else{
                    $itemTaxes[$ItemTaxDetail->tax_id]['invoice_tax_amount'] += $ItemTaxDetail->tax_amount;
                    $itemTaxes[$ItemTaxDetail->tax_id]['quantity'] += formatNumber($ItemTaxDetail->quantity,'quantity');
                    $paidTax = ($ItemTaxDetail['invoice_status'] == 'paid') ? formatNumber($ItemTaxDetail->tax_amount, 'price') : 0;
                    $itemTaxes[$ItemTaxDetail->tax_id]['invoice_paid_tax'] += $paidTax;
                    $total_tax_amount += $ItemTaxDetail->tax_amount;
                    $total_tax_paid += $paidTax;
                }
            }
            // tax details from bills
            $ItemBillTaxDetails = BillItemDetail::select('bill_item_details.*', 'bills.id as bill_id', 'bills.status as bill_status')
                ->where(['bill_item_details.organization_id' => $orgId, 'bill_item_details.item_id' => $item->id])
                ->join('bills', 'bills.id', '=','bill_item_details.bill_id')
                ->where('bills.organization_id', $orgId)
                ->whereNull('bills.deleted_at')
                ->whereNotNull('bill_item_details.tax_id')
                ->whereNull('bill_item_details.deleted_at')
                ->whereNotIn('bills.status',['draft','void']);
            if ($dateRange['start'] === $dateRange['end']) {
                $ItemBillTaxDetails->whereDate('bills.bill_date', $dateRange['start']);
            } else {
                $ItemBillTaxDetails->whereBetween('bills.bill_date',[$dateRange['start'], $dateRange['end']]);
            }
            $ItemBillTaxDetails = $ItemBillTaxDetails->get();
            foreach ($ItemBillTaxDetails as $j=>$ItemBillTaxDetail){
                if(!in_array($ItemBillTaxDetail->tax_id, $taxIds)){
                    $taxBillIds[] = $ItemBillTaxDetail->tax_id;
                    $taxAmount = ($ItemBillTaxDetail['rate'] * ($ItemBillTaxDetail['tax_rate'] / 100))* $ItemBillTaxDetail->quantity;
                    $itemTaxes[$ItemBillTaxDetail->tax_id]['tax_id'] = $ItemBillTaxDetail->tax_id;
                    $itemTaxes[$ItemBillTaxDetail->tax_id]['tax_name'] = $ItemBillTaxDetail->tax_name;
                    $itemTaxes[$ItemBillTaxDetail->tax_id]['tax_rate'] = $ItemBillTaxDetail->tax_rate.'%';
                    $itemTaxes[$ItemBillTaxDetail->tax_id]['bill_tax_amount'] = $taxAmount;
                    $itemTaxes[$ItemBillTaxDetail->tax_id]['quantity'] = formatNumber($ItemBillTaxDetail->quantity,'quantity');
                    $itemTaxes[$ItemBillTaxDetail->tax_id]['bill_paid_tax'] = ($ItemBillTaxDetail['bill_status'] == 'paid') ? formatNumber($taxAmount, 'price') : 0;
                    $itemTaxes[$ItemBillTaxDetail->tax_id]['invoice_tax_amount'] = 0;
                    $itemTaxes[$ItemBillTaxDetail->tax_id]['invoice_paid_tax'] = 0;
                    $total_tax_bill_amount += $taxAmount;
                    $total_tax_bill_paid += $itemTaxes[$ItemBillTaxDetail->tax_id]['bill_paid_tax'];
                }else{
                    $taxAmount = ($ItemBillTaxDetail['rate'] * ($ItemBillTaxDetail['tax_rate'] / 100))* $ItemBillTaxDetail->quantity;
                    $itemTaxes[$ItemBillTaxDetail->tax_id]['bill_tax_amount'] += $taxAmount;
                    $itemTaxes[$ItemBillTaxDetail->tax_id]['quantity'] += formatNumber($ItemBillTaxDetail->quantity,'quantity');
                    $paidTax = ($ItemBillTaxDetail['bill_status'] == 'paid') ? formatNumber($taxAmount, 'price') : 0;
                    $itemTaxes[$ItemBillTaxDetail->tax_id]['bill_paid_tax'] += $paidTax;
                    $total_tax_bill_amount += $taxAmount;
                    $total_tax_bill_paid += $paidTax;
                }
            }
            $item['taxes'] = array_values($itemTaxes);
        }
        $filter = $this->setFilterForTaxDetails($this->items);
        //$itemList = Item::where('organization_id', request()->get('_current_user')->current_organization_id)->orderBy('name','asc')->get();
        $orgDetails = Organization::where('id', request()->get('_current_user')->current_organization_id)->with(['baseCurrency'])->first();
        return [
            'data' => $items,
            'expected_tax_to_collect' => formatNumber($total_tax_amount,'price'),
            'collected_tax' => formatNumber($total_tax_paid,'price'),
            'expected_tax_to_pay' => formatNumber($total_tax_bill_amount,'price'),
            'paid_tax' => formatNumber($total_tax_bill_paid,'price'),
            //'item_list' => $itemList,
            'organization' => $orgDetails,
            'filter' => $filter
        ];
    }

    /**
     * Returns the Tax details report in pdf
     *
     * @return mixed
     */
    public function getTaxDetailsReportPdf()
    {
        $dateRange =[];
        $startingDate = null;
        $endingDate = null;
        $this->view = 0;
        $organization = Organization::where('id', request()->get('_current_user')->current_organization_id)->first();
        $currency = Currency::where('organization_id', $organization->id)->where('id', $organization->base_currency_id)->first();
        $report = $this->getTaxDetailsReport();
        $today = convertTimeToUserZone(
            date('Y-m-d H:i:s'),
            request()->get('_current_organization')->time_zone,
            'Y-m-d 00:00:00'
        );
        if (!$this->date_range) {
            $this->date_range = 'this_month';
        }
        if ($this->date_range) {
            $dateRange = DateRangeFilter($this->date_range, $today, $this->start, $this->end);
        }
        if(!empty($dateRange)){
            $startingDate = $dateRange['start'];
            $endingDate = $dateRange['end'];
        }
        return \PDF::loadView(
            'pdf.tax-details-report-pdf',
            [
                'result' => [
                    $report['data'],
                    [
                        'expected_tax_to_collect' => $report['expected_tax_to_collect'],
                        'collected_tax' => $report['collected_tax'],
                        'expected_tax_to_pay' => $report['expected_tax_to_pay'],
                        'paid_tax' => $report['paid_tax'],
                    ],
                    $organization,
                    $startingDate,
                    $endingDate,
                    $currency,
                    $report['filter'],
                ]
            ]
        )->stream();
    }

    public function getTaxSummaryReportTimeDuration()
{
    $organization = Organization::where('id', request()->get('_current_user')->current_organization_id)->with(['baseCurrency'])->first();
    $dateRange = [];
    $startDate = null;
    $endDate = null;
    $today = convertTimeToUserZone(
        date('Y-m-d H:i:s'),
        request()->get('_current_organization')->time_zone,
        'Y-m-d 00:00:00'
    );
    if (!$this->date_range) {
        $this->date_range = 'this_month';
    }
    if ($this->date_range) {
        $dateRange = DateRangeFilter($this->date_range, $today, $this->start, $this->end);
        $startDate = $dateRange['start'];
        $endDate = $dateRange['end'];
    }
    $orgId = request()->get('_current_user')->current_organization_id;
    $taxHistory = TaxHistory::where('organization_id', $orgId)
        ->whereNull('deleted_at')
        ->whereBetween('start_date', [$startDate, $endDate])
        ->groupBy('tax_history.id');
    $taxHistory = $this->view ? $taxHistory->paginate($this->view) : $taxHistory->get();
    $expected_tax_to_collect = $collected_tax = 0;
    $expected_tax_to_pay = $paid_tax = $billPaidTax = 0;
    foreach ($taxHistory as $key => $tax){
        $startDateWithoutTime = date('Y-m-d', strtotime($tax->start_date)). ' 00:00:00';
        $endDateWithoutTime = date('Y-m-d', strtotime($tax->end_date)). ' 23:59:59';
        $now = Carbon::now(request()->get('_current_organization')->time_zone)->format('Y-m-d'). ' 23:59:59';
        // dump($tax->name.' '.'('.$tax->rate.')'.' start => '. $startDateWithoutTime . ' end => '. $endDateWithoutTime . ' now => '. $now);
        $totalTax = InvoiceItemDetail::where(['invoice_item_details.organization_id' => $orgId, 'invoice_item_details.tax_id' => $tax->tax_id, 'invoice_item_details.tax_rate' => $tax->rate])
            ->join('invoices', 'invoices.id', '=','invoice_item_details.invoice_id')
            ->where('invoices.organization_id', $orgId)
            ->whereNull('invoices.deleted_at')
            ->whereNull('invoice_item_details.deleted_at');
        if ($dateRange['start'] === $dateRange['end']) {
            $totalTax->whereDate('invoices.invoice_date', $startDateWithoutTime);
        } else {
            if(!empty($tax->end_date) && $tax->end_date != null){
                $totalTax->whereBetween('invoices.invoice_date',[$startDateWithoutTime, $endDateWithoutTime]);
            }else{
                $totalTax->whereBetween('invoices.invoice_date',[$startDateWithoutTime, $now]);
            }
        }
        $totalTaxAmount = (clone $totalTax)->whereNotIn('invoices.status',['draft','void','paid'])->sum('invoice_item_details.tax_amount');
        $totalTaxPaid = $totalTax->whereIn('invoices.status',['paid'])->sum('invoice_item_details.tax_amount');
        $taxHistory[$key]['invoice_tax_amount'] = formatNumber($totalTaxAmount, 'price');
        $taxHistory[$key]['invoice_paid_tax'] = formatNumber($totalTaxPaid, 'price');
        $expected_tax_to_collect += $totalTaxAmount;
        $collected_tax += $totalTaxPaid;
        $taxHistory[$key]['bill_tax_amount'] = 0;
        $taxHistory[$key]['bill_paid_tax'] = 0;
        $billTaxes = BillItemDetail::select('bill_item_details.*', 'bills.id as bill_id', 'bills.status as bill_status')
            ->where(['bill_item_details.organization_id' => $orgId, 'bill_item_details.tax_id' => $tax->tax_id, 'bill_item_details.tax_rate' => $tax->rate])
            ->join('bills', 'bills.id', '=','bill_item_details.bill_id')
            ->where('bills.organization_id', $orgId)
            ->whereNull('bills.deleted_at')
            ->whereNull('bill_item_details.deleted_at');
        if ($dateRange['start'] === $dateRange['end']) {
            $billTaxes->whereDate('bills.bill_date', $startDateWithoutTime);
        } else {
            if(!empty($tax->end_date) && $tax->end_date != null){
                $billTaxes->whereBetween('bills.bill_date',[$startDateWithoutTime, $endDateWithoutTime]);
            }else{
                $billTaxes->whereBetween('bills.bill_date',[$startDateWithoutTime, $now]);
            }
        }
        $billsNotPaid = (clone $billTaxes)->whereNotIn('bills.status',['draft','void', 'paid'])->get();
        $billsPaid = (clone $billTaxes)->whereIn('bills.status',['paid'])->get();
        foreach ($billsNotPaid as $billTaxNotPaid){
            $taxAmount = ($billTaxNotPaid['rate'] * ($billTaxNotPaid['tax_rate'] / 100)) * $billTaxNotPaid->quantity;
            $expected_tax_to_pay += $taxAmount;
            $taxHistory[$key]['bill_tax_amount'] += formatNumber($taxAmount, 'price');
        }
        foreach ($billsPaid as $billPaid){
            $taxAmountPaid = ($billPaid['rate'] * ($billPaid['tax_rate'] / 100)) * $billPaid->quantity;
            $billPaidTax += $taxAmountPaid;
            $taxHistory[$key]['bill_paid_tax'] += formatNumber($taxAmountPaid, 'price');
        }
        if(empty($tax->end_date) || $tax->end_date == null || !isset($tax->end_date)){
            $tax->end_date = Carbon::now(request()->get('_current_organization')->time_zone)->format('Y-m-d H:i:s');
        }
        $taxHistory[$key]['end_date'] = $tax->end_date;
    }
    // // Transforming the taxHistory collection to the desired format
    // $formattedTaxHistory = [];
    // foreach ($taxHistory as $keyTax=> $tax) {
    //     $taxName = $tax['name'];
    //     $start_date = $tax['start_date'];
    //     // $start_date = date('Y-m-d', strtotime($tax['start_date']));
    //     $end_date = $tax['end_date'];
    //     if(empty($end_date) || $end_date == null || !isset($end_date)){
    //         $end_date = Carbon::now(request()->get('_current_organization')->time_zone)->format('Y-m-d H:i:s');
    //     }
    //     // $end_date = date('Y-m-d', strtotime($end_date));
    //     // $dateRangeKey = \App\Helpers\formatDate($start_date, $organization) . ' - ' . \App\Helpers\formatDate($end_date, $organization);
    //     $dateRangeKey = $start_date . ' - ' . $end_date;
    //     if (!isset($formattedTaxHistory[$taxName])) {
    //         $formattedTaxHistory[$taxName] = [];
    //     }
    //     $formattedTaxHistory[$taxName][$dateRangeKey] = $tax;
    //     // $formattedTaxHistory[$taxName][$keyTax] = $tax;
    // }
    $formattedTaxHistory = $this->getFormattedTaxHistoryTimeDuration($taxHistory);
    return [
        // 'data' => $taxHistory,
        'expected_tax_to_collect' => formatNumber($expected_tax_to_collect, 'price'),
        'collected_tax' => formatNumber($collected_tax, 'price'),
        'expected_tax_to_pay' => formatNumber($expected_tax_to_pay, 'price'),
        'paid_tax' => formatNumber($billPaidTax, 'price'),
        'organization' => Organization::where('id', request()->get('_current_user')->current_organization_id)->with(['baseCurrency'])->first(),
        'taxes' => $formattedTaxHistory,
    ];
}

    public function getFormattedTaxHistoryTimeDuration($taxHistory)
    {
        $formattedTaxHistory = [];
        foreach ($taxHistory as $tax) {
            $taxId = $tax['tax_id'];
            $start_date = $tax['start_date'];
            $end_date = $tax['end_date'];
            if (empty($end_date) || $end_date === null || !isset($end_date)) {
                $end_date = Carbon::now(request()->get('_current_organization')->time_zone)->format('Y-m-d H:i:s');
            }
            $dateRangeKey = $start_date . ' - ' . $end_date;
            if (!isset($formattedTaxHistory[$taxId])) {
                $formattedTaxHistory[$taxId] = [
                    'tax_id' => $tax['tax_id'],
                    'tax_name' => $tax['name'],
                    'authority' => $tax['authority'],
                    'organization_id' => $tax['organization_id'],
                    'tax_history' => [] // Initialize the tax_history array
                ];
            }
            $taxHistoryEntry = $tax;
            unset($taxHistoryEntry['tax_id']);
            unset($taxHistoryEntry['name']);
            unset($taxHistoryEntry['authority']);
            unset($taxHistoryEntry['organization_id']);
            $formattedTaxHistory[$taxId]['tax_history'][] = $taxHistoryEntry;
        }
        $finalFormattedTaxHistory = array_values($formattedTaxHistory);
        return $finalFormattedTaxHistory;
    }

    /**
     * Returns the Tax details report in pdf
     *
     * @return mixed
     */
    public function getTaxSummaryReportPdfTimeDuration()
    {
        $dateRange =[];
        $startingDate = null;
        $endingDate = null;
        $this->view = 0;
        $organization = Organization::where('id', request()->get('_current_user')->current_organization_id)->first();
        $currency = Currency::where('organization_id', $organization->id)->where('id', $organization->base_currency_id)->first();
        $taxSummary = $this->getTaxSummaryReportTimeDuration();
        $today = convertTimeToUserZone(
            date('Y-m-d H:i:s'),
            request()->get('_current_organization')->time_zone,
            'Y-m-d 00:00:00'
        );
        $currentDate = Carbon::now(request()->get('_current_organization')->time_zone)->format('Y-m-d H:i:s');
        if (!$this->date_range) {
            $this->date_range = 'this_month';
        }
        if ($this->date_range) {
            $dateRange = DateRangeFilter($this->date_range, $today, $this->start, $this->end);
        }
        if(!empty($dateRange)){
            $startingDate = $dateRange['start'];
            $endingDate = $dateRange['end'];
        }
        return \PDF::loadView(
            'pdf.tax-summary-report-time-duration-pdf',
            [
                'result' =>
                    [
                        // $taxSummary['data'],
                        [
                            'expected_tax_to_collect' => $taxSummary['expected_tax_to_collect'],
                            'collected_tax' => $taxSummary['collected_tax'],
                            'expected_tax_to_pay' => $taxSummary['expected_tax_to_pay'],
                            'paid_tax' => $taxSummary['paid_tax'],
                        ],
                        $organization,
                        $startingDate,
                        $endingDate,
                        $currency,
                        $currentDate,
                        $taxSummary['taxes'],
                    ]
            ]
        )->stream();
    }

    /**
     * Returns the tax details report
     *
     * @return array
     */
    public function getTaxDetailsReportTimeDuration()
    {
        $dateRange = [];
        $today = convertTimeToUserZone(
            date('Y-m-d H:i:s'),
            request()->get('_current_organization')->time_zone,
            'Y-m-d 00:00:00'
        );
        if (!$this->date_range) {
            $this->date_range = 'this_month';
        }
        if ($this->date_range) {
            $dateRange = DateRangeFilter($this->date_range, $today, $this->start, $this->end);
        }
        $orgId = request()->get('_current_user')->current_organization_id;
        $itemIds = $this->getItemIds($orgId,$dateRange);
        $items = Item::select('id', 'name', 'sku', 'unit', 'purchase_unit_price', 'sales_unit_price')
            ->where('organization_id', $orgId)->whereNull('deleted_at')->orderBy('name','asc');
        $items =  ($this->items !== 'all') ? $items->whereIn('items.id', $this->items) : $items->whereIn('items.id', $itemIds);
        $items = $this->view ? $items->paginate($this->view) : $items->get();
        $total_tax_amount = $total_tax_paid = 0;
        $total_tax_bill_amount = $total_tax_bill_paid = 0;
        foreach ($items as $key => $item){
            // tax details from invoices
            $ItemTaxDetails = InvoiceItemDetail::select('invoice_item_details.*', 'invoices.id as invoice_id', 'invoices.status as invoice_status')
                ->where(['invoice_item_details.organization_id' => $orgId, 'invoice_item_details.item_id' => $item->id])
                ->join('invoices', 'invoices.id', '=','invoice_item_details.invoice_id')
                ->where('invoices.organization_id', $orgId)
                ->whereNull('invoices.deleted_at')
                ->whereNotNull('invoice_item_details.tax_id')
                ->whereNull('invoice_item_details.deleted_at')
                ->whereNotIn('invoices.status',['draft','void']);
                //->groupBy('invoice_item_details.tax_id');
            if ($dateRange['start'] === $dateRange['end']) {
                $ItemTaxDetails->whereDate('invoices.invoice_date', $dateRange['start']);
            } else {
                $ItemTaxDetails->whereBetween('invoices.invoice_date',[$dateRange['start'], $dateRange['end']]);
            }
            $ItemTaxDetails = $ItemTaxDetails->get();
            $itemTaxes = [];
            $taxIds = [];
            foreach ($ItemTaxDetails as $j=>$ItemTaxDetail){
                if(!in_array($ItemTaxDetail->tax_id, $taxIds)){
                    $taxIds[] = $ItemTaxDetail->tax_id;
                    $itemTaxes[$ItemTaxDetail->tax_id]['tax_id'] = $ItemTaxDetail->tax_id;
                    $itemTaxes[$ItemTaxDetail->tax_id]['tax_name'] = $ItemTaxDetail->tax_name;
                    $itemTaxes[$ItemTaxDetail->tax_id]['tax_rate'] = $ItemTaxDetail->tax_rate.'%';
                    $invoice_tax_amount = ($ItemTaxDetail['invoice_status'] == 'paid') ? 0 : $ItemTaxDetail->tax_amount;
                    $itemTaxes[$ItemTaxDetail->tax_id]['invoice_tax_amount'] = $invoice_tax_amount;
                    $itemTaxes[$ItemTaxDetail->tax_id]['quantity'] = formatNumber($ItemTaxDetail->quantity,'quantity');
                    $paidTax = ($ItemTaxDetail['invoice_status'] == 'paid') ? formatNumber($ItemTaxDetail->tax_amount, 'price') : 0;
                    $itemTaxes[$ItemTaxDetail->tax_id]['invoice_paid_tax'] = $paidTax;
                    $itemTaxes[$ItemTaxDetail->tax_id]['bill_tax_amount'] = 0;
                    $itemTaxes[$ItemTaxDetail->tax_id]['bill_paid_tax'] = 0;
                    $total_tax_amount += $invoice_tax_amount;
                    $total_tax_paid += $paidTax;
                }else{
                    $invoice_tax_amount = ($ItemTaxDetail['invoice_status'] == 'paid') ? 0 : $ItemTaxDetail->tax_amount;
                    $itemTaxes[$ItemTaxDetail->tax_id]['invoice_tax_amount'] += $invoice_tax_amount;
                    $itemTaxes[$ItemTaxDetail->tax_id]['quantity'] += formatNumber($ItemTaxDetail->quantity,'quantity');
                    $paidTax = ($ItemTaxDetail['invoice_status'] == 'paid') ? formatNumber($ItemTaxDetail->tax_amount, 'price') : 0;
                    $itemTaxes[$ItemTaxDetail->tax_id]['invoice_paid_tax'] += $paidTax;
                    $total_tax_amount += $invoice_tax_amount;
                    $total_tax_paid += $paidTax;
                }
            }
            // tax details from bills
            $ItemBillTaxDetails = BillItemDetail::select('bill_item_details.*', 'bills.id as bill_id', 'bills.status as bill_status')
                ->where(['bill_item_details.organization_id' => $orgId, 'bill_item_details.item_id' => $item->id])
                ->join('bills', 'bills.id', '=','bill_item_details.bill_id')
                ->where('bills.organization_id', $orgId)
                ->whereNull('bills.deleted_at')
                ->whereNotNull('bill_item_details.tax_id')
                ->whereNull('bill_item_details.deleted_at')
                ->whereNotIn('bills.status',['draft','void']);
            if ($dateRange['start'] === $dateRange['end']) {
                $ItemBillTaxDetails->whereDate('bills.bill_date', $dateRange['start']);
            } else {
                $ItemBillTaxDetails->whereBetween('bills.bill_date',[$dateRange['start'], $dateRange['end']]);
            }
            $ItemBillTaxDetails = $ItemBillTaxDetails->get();
            $taxBillIds = [];
            foreach ($ItemBillTaxDetails as $j=>$ItemBillTaxDetail){
                if(!in_array($ItemBillTaxDetail->tax_id, $taxBillIds)){
                    $taxBillIds[] = $ItemBillTaxDetail->tax_id;
                    $taxAmount = ($ItemBillTaxDetail['rate'] * ($ItemBillTaxDetail['tax_rate'] / 100))* $ItemBillTaxDetail->quantity;
                    $bill_tax_amount = ($ItemBillTaxDetail['bill_status'] == 'paid') ? 0 : $taxAmount;
                    $itemTaxes[$ItemBillTaxDetail->tax_id]['tax_id'] = $ItemBillTaxDetail->tax_id;
                    $itemTaxes[$ItemBillTaxDetail->tax_id]['tax_name'] = $ItemBillTaxDetail->tax_name;
                    $itemTaxes[$ItemBillTaxDetail->tax_id]['tax_rate'] = $ItemBillTaxDetail->tax_rate.'%';
                    $itemTaxes[$ItemBillTaxDetail->tax_id]['bill_tax_amount'] = $bill_tax_amount;
                    $itemTaxes[$ItemBillTaxDetail->tax_id]['quantity'] = formatNumber($ItemBillTaxDetail->quantity,'quantity');
                    $paidTax = ($ItemBillTaxDetail['bill_status'] == 'paid') ? formatNumber($taxAmount, 'price') : 0;
                    $itemTaxes[$ItemBillTaxDetail->tax_id]['bill_paid_tax'] = $paidTax;
                    $itemTaxes[$ItemBillTaxDetail->tax_id]['invoice_tax_amount'] = 0;
                    $itemTaxes[$ItemBillTaxDetail->tax_id]['invoice_paid_tax'] = 0;
                    $total_tax_bill_amount += $bill_tax_amount;
                    $total_tax_bill_paid += $paidTax;
                }else{
                    $taxAmount = ($ItemBillTaxDetail['rate'] * ($ItemBillTaxDetail['tax_rate'] / 100))* $ItemBillTaxDetail->quantity;
                    $bill_tax_amount = ($ItemBillTaxDetail['bill_status'] == 'paid') ? 0 : $taxAmount;
                    $itemTaxes[$ItemBillTaxDetail->tax_id]['bill_tax_amount'] += $bill_tax_amount;
                    $itemTaxes[$ItemBillTaxDetail->tax_id]['quantity'] += formatNumber($ItemBillTaxDetail->quantity,'quantity');
                    $paidTax = ($ItemBillTaxDetail['bill_status'] == 'paid') ? formatNumber($taxAmount, 'price') : 0;
                    $itemTaxes[$ItemBillTaxDetail->tax_id]['bill_paid_tax'] += $paidTax;
                    $total_tax_bill_amount += $bill_tax_amount;
                    $total_tax_bill_paid += $paidTax;
                }
            }
            $item['taxes'] = array_values($itemTaxes);
        }
        $filter = $this->setFilterForTaxDetails($this->items);
        //$itemList = Item::where('organization_id', request()->get('_current_user')->current_organization_id)->orderBy('name','asc')->get();
        $orgDetails = Organization::where('id', request()->get('_current_user')->current_organization_id)->with(['baseCurrency'])->first();
        return [
            'data' => $items,
            'expected_tax_to_collect' => formatNumber($total_tax_amount,'price'),
            'collected_tax' => formatNumber($total_tax_paid,'price'),
            'expected_tax_to_pay' => formatNumber($total_tax_bill_amount,'price'),
            'paid_tax' => formatNumber($total_tax_bill_paid,'price'),
            //'item_list' => $itemList,
            'organization' => $orgDetails,
            'filter' => $filter
        ];
    }

    /**
     * Returns the Tax details report in pdf
     *
     * @return mixed
     */
    public function getTaxDetailsReportPdfTimeDuration()
    {
        $dateRange =[];
        $startingDate = null;
        $endingDate = null;
        // $this->view = 0;
        $organization = Organization::where('id', request()->get('_current_user')->current_organization_id)->first();
        $currency = Currency::where('organization_id', $organization->id)->where('id', $organization->base_currency_id)->first();
        $report = $this->getTaxDetailsReportTimeDuration();
        $today = convertTimeToUserZone(
            date('Y-m-d H:i:s'),
            request()->get('_current_organization')->time_zone,
            'Y-m-d 00:00:00'
        );
        if (!$this->date_range) {
            $this->date_range = 'this_month';
        }
        if ($this->date_range) {
            $dateRange = DateRangeFilter($this->date_range, $today, $this->start, $this->end);
        }
        if(!empty($dateRange)){
            $startingDate = $dateRange['start'];
            $endingDate = $dateRange['end'];
        }
        return \PDF::loadView(
            'pdf.tax-details-report-time-duration-pdf',
            [
                'result' => [
                    $report['data'],
                    [
                        'expected_tax_to_collect' => $report['expected_tax_to_collect'],
                        'collected_tax' => $report['collected_tax'],
                        'expected_tax_to_pay' => $report['expected_tax_to_pay'],
                        'paid_tax' => $report['paid_tax'],
                    ],
                    $organization,
                    $startingDate,
                    $endingDate,
                    $currency,
                    $report['filter'],
                ]
            ]
        )->stream();
    }

    /**
     * Returns the tax details customers report
     *
     * @return array
     */
    public function getTaxDetailsCustomersReportTimeDuration()
    {
        $dateRange = [];
        $today = convertTimeToUserZone(
            date('Y-m-d H:i:s'),
            request()->get('_current_organization')->time_zone,
            'Y-m-d 00:00:00'
        );
        if (!$this->date_range) {
            $this->date_range = 'this_month';
        }
        if ($this->date_range) {
            $dateRange = DateRangeFilter($this->date_range, $today, $this->start, $this->end);
        }
        $orgId = request()->get('_current_user')->current_organization_id;
        $customerIds = Invoice::select('customer_id')->whereNotIn('invoices.status',['draft','void'])
            ->join('invoice_item_details', 'invoice_item_details.invoice_id', '=','invoices.id')
            ->whereNull('invoices.deleted_at')->whereNotNull('invoice_item_details.tax_id')
            ->where('invoices.organization_id', $orgId);
        if ($dateRange['start'] === $dateRange['end']) {
            $customerIds->whereDate('invoice_date', $dateRange['start']);
        } else {
            $customerIds->whereBetween('invoice_date',[$dateRange['start'], $dateRange['end']]);
        }
        $customerIds = $customerIds->groupBy('customer_id')->get()->pluck('customer_id')->toArray();
        $customers = Contact::select('id', 'display_name', 'email', 'company_name')
            ->where('contact_type_id', 2)->where('organization_id', $orgId)->whereNull('deleted_at')->orderBy('id','desc');
        $customers = ($this->contactId != 'all') ? $customers->whereIn('id', [$this->contactId]) : $customers->whereIn('id', $customerIds);
        $customers = $this->view ? $customers->paginate($this->view) : $customers->get();
        $total_tax_amount = $total_tax_paid = 0;
        $total_tax_bill_amount = $total_tax_bill_paid = 0;
        foreach ($customers as $key=>$customer){
            // tax details from invoices
            $CustomerTaxDetails = InvoiceItemDetail::select('invoice_item_details.*', 'invoices.id as invoice_id', 'invoices.status as invoice_status')
            ->where(['invoice_item_details.organization_id' => $orgId])
            ->join('invoices', 'invoices.id', '=','invoice_item_details.invoice_id')
            ->where('invoices.organization_id', $orgId)
            ->where('invoices.customer_id', $customer->id)
            ->whereNull('invoices.deleted_at')
            ->whereNotNull('invoice_item_details.tax_id')
            ->whereNull('invoice_item_details.deleted_at')
            ->whereNotIn('invoices.status',['draft','void']);
                //->groupBy('invoice_item_details.tax_id');
            if ($dateRange['start'] === $dateRange['end']) {
                $CustomerTaxDetails->whereDate('invoice_date', $dateRange['start']);
            } else {
                $CustomerTaxDetails->whereBetween('invoice_date',[$dateRange['start'], $dateRange['end']]);
            }
            $CustomerTaxDetails = $CustomerTaxDetails->get();
            $customerTaxes = [];
            $taxIds = [];
            foreach ($CustomerTaxDetails as $j=>$CustomerTaxDetail){
                if(!in_array($CustomerTaxDetail->tax_id, $taxIds)){
                    $taxIds[] = $CustomerTaxDetail->tax_id;
                    $customerTaxes[$CustomerTaxDetail->tax_id]['tax_id'] = $CustomerTaxDetail->tax_id;
                    $customerTaxes[$CustomerTaxDetail->tax_id]['tax_name'] = $CustomerTaxDetail->tax_name;
                    $customerTaxes[$CustomerTaxDetail->tax_id]['tax_rate'] = $CustomerTaxDetail->tax_rate.'%';
                    $invoice_tax_amount = ($CustomerTaxDetail['invoice_status'] == 'paid') ? 0 : $CustomerTaxDetail->tax_amount;
                    $customerTaxes[$CustomerTaxDetail->tax_id]['invoice_tax_amount'] = $invoice_tax_amount;
                    $customerTaxes[$CustomerTaxDetail->tax_id]['quantity'] = formatNumber($CustomerTaxDetail->quantity,'quantity');
                    $paidTax = ($CustomerTaxDetail['invoice_status'] == 'paid') ? formatNumber($CustomerTaxDetail->tax_amount, 'price') : 0;
                    $customerTaxes[$CustomerTaxDetail->tax_id]['invoice_paid_tax'] = $paidTax;
                    $total_tax_amount += $invoice_tax_amount;
                    $total_tax_paid += $paidTax;
                }else{
                    $invoice_tax_amount = ($CustomerTaxDetail['invoice_status'] == 'paid') ? 0 : $CustomerTaxDetail->tax_amount;
                    $customerTaxes[$CustomerTaxDetail->tax_id]['invoice_tax_amount'] += $invoice_tax_amount;
                    $customerTaxes[$CustomerTaxDetail->tax_id]['quantity'] += formatNumber($CustomerTaxDetail->quantity,'quantity');
                    $paidTax = ($CustomerTaxDetail['invoice_status'] == 'paid') ? formatNumber($CustomerTaxDetail->tax_amount, 'price') : 0;
                    $customerTaxes[$CustomerTaxDetail->tax_id]['invoice_paid_tax'] += $paidTax;
                    $total_tax_amount += $invoice_tax_amount;
                    $total_tax_paid += $paidTax;
                }
            }
            $customer['taxes'] = array_values($customerTaxes);
        }
        $filter = $this->setFilterForTaxDetails($this->items);
        $orgDetails = Organization::where('id', request()->get('_current_user')->current_organization_id)->with(['baseCurrency'])->first();
        return [
            'data' => $customers,
            'expected_tax_to_collect' => formatNumber($total_tax_amount,'price'),
            'collected_tax' => formatNumber($total_tax_paid,'price'),
            'organization' => $orgDetails,
            'filter' => $filter
        ];
    }

    /**
     * Returns the Tax details customers report in pdf
     *
     * @return mixed
     */
    public function getTaxDetailsCustomersReportPdfTimeDuration()
    {
        $dateRange =[];
        $startingDate = null;
        $endingDate = null;
        // $this->view = 0;
        $organization = Organization::where('id', request()->get('_current_user')->current_organization_id)->first();
        $currency = Currency::where('organization_id', $organization->id)->where('id', $organization->base_currency_id)->first();
        $report = $this->getTaxDetailsCustomersReportTimeDuration();
        $today = convertTimeToUserZone(
            date('Y-m-d H:i:s'),
            request()->get('_current_organization')->time_zone,
            'Y-m-d 00:00:00'
        );
        if (!$this->date_range) {
            $this->date_range = 'this_month';
        }
        if ($this->date_range) {
            $dateRange = DateRangeFilter($this->date_range, $today, $this->start, $this->end);
        }
        if(!empty($dateRange)){
            $startingDate = $dateRange['start'];
            $endingDate = $dateRange['end'];
        }
        return \PDF::loadView(
            'pdf.tax-details-customers-report-time-duration-pdf',
            [
                'result' => [
                    $report['data'],
                    [
                        'expected_tax_to_collect' => $report['expected_tax_to_collect'],
                        'collected_tax' => $report['collected_tax'],
                    ],
                    $organization,
                    $startingDate,
                    $endingDate,
                    $currency,
                    $report['filter'],
                ]
            ]
        )->stream();
    }

    /**
     * Returns the tax details suppliers report
     *
     * @return array
     */
    public function getTaxDetailsSuppliersReportTimeDuration()
    {
        $dateRange = [];
        $today = convertTimeToUserZone(
            date('Y-m-d H:i:s'),
            request()->get('_current_organization')->time_zone,
            'Y-m-d 00:00:00'
        );
        if (!$this->date_range) {
            $this->date_range = 'this_month';
        }
        if ($this->date_range) {
            $dateRange = DateRangeFilter($this->date_range, $today, $this->start, $this->end);
        }
        $orgId = request()->get('_current_user')->current_organization_id;
        $vendorIds = Bill::select('vendor_id')->whereNotIn('bills.status',['draft','void'])
            ->join('bill_item_details', 'bill_item_details.bill_id', '=','bills.id')
            ->whereNull('bills.deleted_at')->whereNotNull('bill_item_details.tax_id')
            ->where('bills.organization_id', $orgId);
        if ($dateRange['start'] === $dateRange['end']) {
            $vendorIds->whereDate('bill_date', $dateRange['start']);
        } else {
            $vendorIds->whereBetween('bill_date',[$dateRange['start'], $dateRange['end']]);
        }
        $vendorIds = $vendorIds->groupBy('vendor_id')->get()->pluck('vendor_id')->toArray();
        $suppliers = Contact::select('id', 'display_name', 'email', 'company_name')
        ->where('contact_type_id', 1)->where('organization_id', $orgId)->whereNull('deleted_at')->orderBy('id','desc');
        $suppliers = ($this->contactId != 'all') ? $suppliers->whereIn('id', [$this->contactId]) : $suppliers->whereIn('id', $vendorIds);
        $suppliers = $this->view ? $suppliers->paginate($this->view) : $suppliers->get();
        $total_tax_amount = $total_tax_paid = 0;
        $total_tax_bill_amount = $total_tax_bill_paid = 0;
        foreach ($suppliers as $key=>$supplier){
            // tax details from bills
            $SupplierTaxDetails = BillItemDetail::select('bill_item_details.*', 'bills.id as bill_id', 'bills.status as bill_status')
                ->where(['bill_item_details.organization_id' => $orgId])
                ->join('bills', 'bills.id', '=','bill_item_details.bill_id')
                ->where('bills.organization_id', $orgId)
                ->where('bills.vendor_id', $supplier->id)
                ->whereNull('bills.deleted_at')
                ->whereNotNull('bill_item_details.tax_id')
                ->whereNull('bill_item_details.deleted_at')
                ->whereNotIn('bills.status',['draft','void']);
            if ($dateRange['start'] === $dateRange['end']) {
                $SupplierTaxDetails->whereDate('bills.bill_date', $dateRange['start']);
            } else {
                $SupplierTaxDetails->whereBetween('bills.bill_date',[$dateRange['start'], $dateRange['end']]);
            }
            $SupplierTaxDetails = $SupplierTaxDetails->get();
            $supplierTaxes = [];
            $taxBillIds = [];
            foreach ($SupplierTaxDetails as $j=>$SupplierTaxDetail){
                if(!in_array($SupplierTaxDetail->tax_id, $taxBillIds)){
                    $taxBillIds[] = $SupplierTaxDetail->tax_id;
                    $taxAmount = ($SupplierTaxDetail['rate'] * ($SupplierTaxDetail['tax_rate'] / 100))* $SupplierTaxDetail->quantity;
                    $bill_tax_amount = ($SupplierTaxDetail['bill_status'] == 'paid') ? 0 : $taxAmount;
                    $supplierTaxes[$SupplierTaxDetail->tax_id]['tax_id'] = $SupplierTaxDetail->tax_id;
                    $supplierTaxes[$SupplierTaxDetail->tax_id]['tax_name'] = $SupplierTaxDetail->tax_name;
                    $supplierTaxes[$SupplierTaxDetail->tax_id]['tax_rate'] = $SupplierTaxDetail->tax_rate.'%';
                    $supplierTaxes[$SupplierTaxDetail->tax_id]['bill_tax_amount'] = $bill_tax_amount;
                    $supplierTaxes[$SupplierTaxDetail->tax_id]['quantity'] = formatNumber($SupplierTaxDetail->quantity,'quantity');
                    $paidTax = ($SupplierTaxDetail['bill_status'] == 'paid') ? formatNumber($taxAmount, 'price') : 0;
                    $supplierTaxes[$SupplierTaxDetail->tax_id]['bill_paid_tax'] = $paidTax;
                    $total_tax_bill_amount += $bill_tax_amount;
                    $total_tax_bill_paid += $paidTax;
                }else{
                    $taxAmount = ($SupplierTaxDetail['rate'] * ($SupplierTaxDetail['tax_rate'] / 100))* $SupplierTaxDetail->quantity;
                    $bill_tax_amount = ($SupplierTaxDetail['bill_status'] == 'paid') ? 0 : $taxAmount;
                    $supplierTaxes[$SupplierTaxDetail->tax_id]['bill_tax_amount'] += $bill_tax_amount;
                    $supplierTaxes[$SupplierTaxDetail->tax_id]['quantity'] += formatNumber($SupplierTaxDetail->quantity,'quantity');
                    $paidTax = ($SupplierTaxDetail['bill_status'] == 'paid') ? formatNumber($taxAmount, 'price') : 0;
                    $supplierTaxes[$SupplierTaxDetail->tax_id]['bill_paid_tax'] += $paidTax;
                    $total_tax_bill_amount += $bill_tax_amount;
                    $total_tax_bill_paid += $paidTax;
                }
            }
            $supplier['taxes'] = array_values($supplierTaxes);
        }
        $filter = $this->setFilterForTaxDetails($this->items);
        $orgDetails = Organization::where('id', request()->get('_current_user')->current_organization_id)->with(['baseCurrency'])->first();
        return [
            'data' => $suppliers,
            'expected_tax_to_pay' => formatNumber($total_tax_bill_amount,'price'),
            'paid_tax' => formatNumber($total_tax_bill_paid,'price'),
            'organization' => $orgDetails,
            'filter' => $filter
        ];
    }

    /**
     * Returns the Tax details report suppliers in pdf
     *
     * @return mixed
     */
    public function getTaxDetailsSuppliersReportPdfTimeDuration()
    {
        $dateRange =[];
        $startingDate = null;
        $endingDate = null;
        // $this->view = 0;
        $organization = Organization::where('id', request()->get('_current_user')->current_organization_id)->first();
        $currency = Currency::where('organization_id', $organization->id)->where('id', $organization->base_currency_id)->first();
        $report = $this->getTaxDetailsSuppliersReportTimeDuration();
        $today = convertTimeToUserZone(
            date('Y-m-d H:i:s'),
            request()->get('_current_organization')->time_zone,
            'Y-m-d 00:00:00'
        );
        if (!$this->date_range) {
            $this->date_range = 'this_month';
        }
        if ($this->date_range) {
            $dateRange = DateRangeFilter($this->date_range, $today, $this->start, $this->end);
        }
        if(!empty($dateRange)){
            $startingDate = $dateRange['start'];
            $endingDate = $dateRange['end'];
        }
        return \PDF::loadView(
            'pdf.tax-details-suppliers-report-time-duration-pdf',
            [
                'result' => [
                    $report['data'],
                    [
                        'expected_tax_to_pay' => $report['expected_tax_to_pay'],
                        'paid_tax' => $report['paid_tax'],
                    ],
                    $organization,
                    $startingDate,
                    $endingDate,
                    $currency,
                    $report['filter'],
                ]
            ]
        )->stream();
    }
    /**
     * Returns the filter
     * @param $items
     *
     * @return mixed
     */
    public function setFilterForTaxDetails($items)
    {
        return [
            'items' => $items
        ];
    }

    public function getItemIds($orgId,$dateRange){
        $itemIds = [];
        // get items from invoice_item_details_table
        $invoiceItemIds = InvoiceItemDetail::select('invoice_item_details.item_id')
            ->where(['invoice_item_details.organization_id' => $orgId])
            ->wherenotnull('invoice_item_details.tax_id')
            ->join('invoices', 'invoices.id', '=','invoice_item_details.invoice_id')
            ->where('invoices.organization_id', $orgId)
            ->whereNull('invoices.deleted_at')
            ->whereNotIn('invoices.status',['draft','void']);
        if ($dateRange['start'] === $dateRange['end']) {
            $invoiceItemIds->whereDate('invoices.invoice_date', $dateRange['start']);
        } else {
            $invoiceItemIds->whereBetween('invoices.invoice_date',[$dateRange['start'], $dateRange['end']]);
        }
        $invoiceItemIds = $invoiceItemIds->groupBy('item_id')->get()->pluck('item_id')->toArray();
        // get items from bill_item_details_table
        $billItemIds = BillItemDetail::select('bill_item_details.item_id')
            ->where(['bill_item_details.organization_id' => $orgId])
            ->wherenotnull('bill_item_details.tax_id')
            ->join('bills', 'bills.id', '=','bill_item_details.bill_id')
            ->where('bills.organization_id', $orgId)
            ->whereNull('bills.deleted_at')
            ->whereNotIn('bills.status',['draft','void']);
        if ($dateRange['start'] === $dateRange['end']) {
            $billItemIds->whereDate('bills.bill_date', $dateRange['start']);
        } else {
            $billItemIds->whereBetween('bills.bill_date',[$dateRange['start'], $dateRange['end']]);
        }
        $billItemIds = $billItemIds->groupBy('item_id')->get()->pluck('item_id')->toArray();
        $itemIds = array_unique(array_merge($invoiceItemIds, $billItemIds));
        return $itemIds;
    }

}
