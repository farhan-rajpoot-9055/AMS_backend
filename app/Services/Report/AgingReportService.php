<?php

namespace App\Services\Report;

use App\Models\Account\Account;
use App\Models\Journal\JournalEntries;
use App\Models\Organization\Organization;
use App\Models\Currency\Currency;
use App\Models\Account\AccountBalance;
use App\Models\Contact\Contact;
use App\Models\Invoice\Invoice;
use App\Services\Ledger\LedgerService;
use App\Services\ContactService;
use App\Models\SalesReturn\CreditNotes;
use App\Traits\SearchContactTrait;
use App\Traits\SearchItemsTrait;

class AgingReportService extends BaseReportService
{

    private $ledgerService;
    private $contactService;
    use SearchContactTrait;
    use SearchItemsTrait;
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
    public function __construct($sortBy, $orderBy, $view, $page, $date_range, $start, $end, $warehouseId, $status, $contactId, $item, $items)
    {
        parent::__construct($sortBy, $orderBy, $view, $page, $date_range, $start, $end, $warehouseId, $status, $contactId, $item, $items);
        $this->ledgerService = new LedgerService();
        $this->contactService = new ContactService();
    }


    /**
     * Returns the tax details report
     *
     * @param boolean $includeCreditNotes
     * @return array
     */

    public function agingReportSummary($page, $view, $sortBy, $orderBy, $dateRange, $start, $end, $agingBy, $intervalType, $numberOfColumns, $intervalRange, $includeCreditNotes, $showBy, $type= null)
    {
        $organizationId = request()->_current_user->current_organization_id;
        $baseCurrency = Currency::getOrganizationBaseCurrency();
        $date = convertTimeToUserZone(date('Y-m-d'), request()->get('_current_organization')->time_zone, 'Y-m-d');
        $organization = Organization::find($organizationId);
        if (!$organization) {
            return response()->json(['error' => 'Organization not found'], 404);
        }
        $dateRangeResult = DateRangeFilter($dateRange, $date, $start, $end);
        $asOfDate = $dateRangeResult['end'];
        $dateColumn = $agingBy === 'invoicedate' ? 'invoice_date' : 'due_date';
        $dateRangesForHeader = [];
        //$customers = $this->contactService->list('customer', $sortBy, $orderBy, $view, null, null, $page, null, null, null, null, null);
        $customers = Contact::leftJoin('contact_types', function ($join) {
            $join->on('contacts.contact_type_id', '=', 'contact_types.id')
                ->where('contact_types.deleted_at', null);
        })->select('contacts.*', 'contact_types.contact_type')
            ->where('contacts.organization_id', $organizationId)
            ->where('contacts.contact_type_id', 2)
            ->where('contacts.is_active', 1)
            ->groupBy('contacts.id')->orderByRaw("contacts.display_name REGEXP '^[^A-Za-z]' ASC, contacts.display_name ASC");
        $customers = ($type != 'pdf') ? $customers->paginate($view) : $customers->get();
        $dateRangesForHeader = $this->findIntervalDurationDaysOrWeeksForHeaders($asOfDate, $numberOfColumns, $intervalType, $intervalRange, $organization, $headrsOnly = false);
        $agingSummary = [];
        $creditNotesTotalSum = 0;
        $invoiceTotalSum = 0;
        if ($showBy == 'amount') {
            $sumIntervals = array_fill(0, count($dateRangesForHeader), [
                'amount' => 0,
                'interval' => '',
            ]);
        }elseif ($showBy == 'count') {
            $sumIntervals = array_fill(0, count($dateRangesForHeader), [
                'count' => 0,
                'interval' => '',
            ]);
        }
        foreach ($customers as $key => $customer) {
            $customerIntervals = [];
            foreach ($dateRangesForHeader as $index => $dateRangeForInterval) {
                if($dateRangeForInterval['interval'] !== 'customer_name'){
                    $startDate = $dateRangeForInterval['start_date'];
                    $endDate = $dateRangeForInterval['end_date'];
                    $interval = $dateRangeForInterval['interval'];
                    $invoices = $this->getInvoices($customer['id'], $organizationId, $startDate, $endDate, $dateColumn);
                    $invoicesTotal = $invoices->sum('total');
                    $invoicesCount = count($invoices);
                    $finalAmount = $invoicesTotal;
                    $invoiceTotalSum += $invoicesTotal;

                    if ($includeCreditNotes == true) {
                        $creditNotes = $this->getCreditNotes($customer['id'], $organizationId, $startDate, $endDate);
                        $creditNotesTotal = $creditNotes->sum('issued_credits');
                        $creditNotesTotalSum += $creditNotesTotal;
                        $creditNotesCount = count($creditNotes);
                        $finalAmount -= $creditNotesTotal;
                        // $invoicesCount += $creditNotesCount;
                    }

                    if ($showBy == 'amount') {
                        $customerIntervals[] = [
                            // 'start_date' => $startDate,
                            // 'end_date' => $endDate,
                            'amount' => formatNumber($finalAmount, 'price'),
                            'interval' => $interval,
                            // 'amount_formatted' => $baseCurrency->symbol . formatNumber($finalAmount, 'price'),
                        ];
                        $sumIntervals[$index]['amount'] += $finalAmount;
                    } elseif ($showBy == 'count') {
                        $customerIntervals[] = [
                            // 'start_date' => $startDate,
                            // 'end_date' => $endDate,
                            'count' => $invoicesCount,
                            'interval' => $interval,
                            // 'count_formatted' => $invoicesCount,
                        ];
                        $sumIntervals[$index]['count'] += $invoicesCount;
                    }
                    $sumIntervals[$index]['interval'] = $interval;
                }

            }

            $totalAmount = array_sum(array_column($customerIntervals, 'amount'));
            $totalCount = array_sum(array_column($customerIntervals, 'count'));
            $agingSummary[] = [
                'customer_id' => (string)$customer['id'],
                'customer_name' => $customer['display_name'],
                'currency_id' => (string)$organization->base_currency_id,
                'intervals' => $customerIntervals,
                'total' => ($showBy == 'amount') ? formatNumber($totalAmount, 'price') : $totalCount,
                'credit_note_total' => ($includeCreditNotes) ? formatNumber($creditNotesTotalSum, 'price') : 0,
                'invoices_total' => ($invoiceTotalSum) ? formatNumber($invoiceTotalSum, 'price') : 0,
                'invoices_count' => ($invoicesCount) ? $invoicesCount : 0,
                'credit_notes_count' => isset($creditNotesCount) ? $creditNotesCount : 0,
            ];
        }

        $totalAmountForSum = array_sum(array_column($sumIntervals, 'amount'));
        $totalCountForSum = array_sum(array_column($sumIntervals, 'count'));
        if ($showBy == 'amount') {
            $totalColumn = [
                'amount' => ($showBy == 'amount') ? formatNumber($totalAmountForSum, 'price') : $totalCountForSum,
                'interval' => 'total'
            ];
        }elseif ($showBy == 'count') {
            $totalColumn = [
                'count' => ($showBy == 'amount') ? formatNumber($totalAmountForSum, 'price') : $totalCountForSum,
                'interval' => 'total'
            ];
        }
        $currency = $base_currency = Currency::getOrganizationBaseCurrency();
        $sumIntervals[] = $totalColumn;
        $cust = $customers->toArray();
        if($type == 'pdf'){
            $data =  $agingSummary;
        }else{
            $data = [
                'current_page' => $cust['current_page'],
                'data' => $agingSummary,
                'first_page_url' => $cust['first_page_url'],
                'from' => $cust['from'],
                'last_page' => $cust['last_page'],
                'last_page_url' => $cust['last_page_url'],
                'next_page_url' => $cust['next_page_url'],
                'path' => $cust['path'],
                'per_page' => $cust['per_page'],
                'prev_page_url' => $cust['prev_page_url'],
                'to' => $cust['to'],
                'total' => $cust['total'],
            ];
        }
        $response = [
            'message' => 'success',
            'headers' => $dateRangesForHeader,
            'aging_summary_data' => $data,
            'sum_columns' => $sumIntervals,
            'as_of_date' => $asOfDate,
            'currency' => $currency
        ];

        return $response;
    }

    public function findIntervalDurationDaysOrWeeksForHeaders($asOfDate,$numberOfColumns, $intervalType, $intervalRange, $organization, $headersOnly = true) {
        $dateRangesForHeader[] = [
            'start_date' => null,
            'end_date' => null,
            'header' => 'Customer Name',
            'interval' => 'customer_name',
        ];

        $dateRangesForHeader[] = [
            'start_date' => date('Y-m-d', strtotime($asOfDate)) . ' 00:00:00',
            'end_date' => date('Y-m-d', strtotime($asOfDate)) . ' 23:59:59',
            'header' => 'Current',
            'interval' => 'current',
        ];

        for ($i = 0; $i < $numberOfColumns; $i++) {
            if ($intervalType === 'weeks') {
                $startWeeksForHeader = $i * $intervalRange;
                $endWeeksForHeader = ($i + 1) * $intervalRange;
                $previousDay = date('Y-m-d', strtotime('-1 day', strtotime($asOfDate))) . ' 23:59:59';

                if ($i == $numberOfColumns - 1) {
                    $startDateForHeader = date('Y-m-d', strtotime($organization->inventory_start_date)) . ' 00:00:00';
                } else {
                    $startDateForHeader = date('Y-m-d', strtotime("-$endWeeksForHeader weeks", strtotime($previousDay))) . ' 00:00:00';
                }
                $endDateForHeader = date('Y-m-d', strtotime("-$startWeeksForHeader weeks", strtotime($previousDay))) . ' 23:59:59';
                $startDateForHeader = date('Y-m-d', strtotime(-$i . ' day', strtotime($startDateForHeader))) . ' 00:00:00';
                $endDateForHeader = date('Y-m-d', strtotime(-$i . ' day', strtotime($endDateForHeader))) . ' 23:59:59';
                if ($i == $numberOfColumns - 1) {
                    $startDateForHeader = date('Y-m-d', strtotime($organization->inventory_start_date)) . ' 00:00:00';
                }

                $dateRangesForHeader[] = [
                    'start_date' => $startDateForHeader,
                    'end_date' => $endDateForHeader,
                    'header' => "Weeks ". (($i == $numberOfColumns - 1) ? '>' : '') . (($i * $intervalRange) + 1) . (($i == $numberOfColumns - 1) ? '' : '-') . (($i == $numberOfColumns - 1) ? '' : (($i + 1) * $intervalRange)),
                    'interval' => "weeks_" . (($i * $intervalRange) + 1) . "-" . (($i == $numberOfColumns - 1) ? '' : (($i + 1) * $intervalRange)),
                ];
            } elseif ($intervalType === 'days') {
                $startDaysForHeader = $i * $intervalRange + 1;
                $endDaysForHeader = ($i + 1) * $intervalRange;

                if ($i == $numberOfColumns - 1) {
                    $startDateForHeader = date('Y-m-d', strtotime($organization->inventory_start_date)) . ' 00:00:00';
                } else {
                    $startDateForHeader = date('Y-m-d', strtotime("-$endDaysForHeader days", strtotime($asOfDate))) . ' 00:00:00';
                }
                $endDateForHeader = date('Y-m-d', strtotime("-$startDaysForHeader days", strtotime($asOfDate))) . ' 23:59:59';
                $dateRangesForHeader[] = [
                    'start_date' => $startDateForHeader,
                    'end_date' => $endDateForHeader,
                    'header' =>  "Days ". (($i == $numberOfColumns - 1) ? '>' : '') . (($i * $intervalRange) + 1) . (($i == $numberOfColumns - 1) ? '' : '-') . (($i == $numberOfColumns - 1) ? '' : (($i + 1) * $intervalRange)),
                    'interval' => "days_" . (($i * $intervalRange) + 1) . "-" . (($i == $numberOfColumns - 1) ? '' : (($i + 1) * $intervalRange)),
                ];
            }
        }
        return $dateRangesForHeader;
    }

    public function getCreditNotes($customerId, $organizationId, $startDate, $endDate) {
        $creditNotes = CreditNotes::where('organization_id', $organizationId)
            ->whereIn('status', ['partially applied', 'open', 'consumed'])
            ->whereBetween('credit_note_date', [$startDate, $endDate]);
        $creditNotes->where('customer_id', $customerId);
        $creditNotes = $creditNotes->get();
        return $creditNotes;
    }

    public function getInvoices($customerId, $organizationId, $startDate, $endDate, $dateColumn) {
        // dd($customerId, $organizationId, $startDate, $endDate, $dateColumn);
        $invoices = Invoice::where('organization_id', $organizationId)
            ->whereIn('status', ['partially paid', 'paid', 'sent'])
            ->whereBetween($dateColumn, [$startDate, $endDate]);
        $invoices->where('customer_id', $customerId);
        $invoices = $invoices->get();
        return $invoices;
    }

    public function agingReportSummaryDetails($customerId, $page, $view, $sortBy, $orderBy, $dateRange, $start, $end, $agingBy, $intervalType, $numberOfColumns, $intervalRange, $includeCreditNotes, $showBy, $interval)
    {
        $organizationId = request()->_current_user->current_organization_id;
        $baseCurrency = Currency::getOrganizationBaseCurrency();
        $date = convertTimeToUserZone(date('Y-m-d'), request()->get('_current_organization')->time_zone, 'Y-m-d');
        $organization = Organization::find($organizationId);
        if (!$organization) {
            return response()->json(['error' => 'Organization not found'], 404);
        }
        $dateRangeResult = DateRangeFilter($dateRange, $date, $start, $end);
        $asOfDate = $dateRangeResult['end'];
        $dateColumn = $agingBy === 'invoicedate' ? 'invoice_date' : 'due_date';

        $customers = $this->contactService->list('customer', $sortBy, $orderBy, $view, null, null, $page, null, null, null, null, null);
        $dateRangesForHeader = $this->findIntervalDurationDaysOrWeeksForHeaders($asOfDate, $numberOfColumns, $intervalType, $intervalRange, $organization, $headrsOnly = false);
        $headerIntervalArray = [];
        foreach($dateRangesForHeader as $headerInterval){
            $headerIntervalArray[] = $headerInterval['interval'];
        }
        $invoiceAgingSummary = [];
        $grandTotal = 0;
        $sum_columns = [];
        $invoicesGrandTotal = 0;
        $creditNotesGrandTotal = 0;
        $grandBalanceDueTotal = 0;
        $grandIntervalTotal = 0;
        $finalBalanceDue = 0;
        $intervalBalanceDueTotal = 0;
        $intervalTotalCount = 0;
        if (in_array($interval, $headerIntervalArray) && $customerId == null && !isset($customerId) || $customerId == 'undefined' || ($interval == 'total' && $customerId == null && !isset($customerId))) {
            foreach ($customers['data'] as $customer) {
                $grandIntervalTotal = 0;
                $intervalBalanceDueTotal = 0;
                $intervalTotalCount = 0;
                $details = $this->findInvoicesCreditNotesDetails($interval, $customer['id'], $organizationId, $dateColumn, $customer, $includeCreditNotes, $dateRangesForHeader, $customersArray = true);
                $customerSummary = [
                    'customer_id' => $customer['id'],
                    'customer_name' => $customer['display_name'],
                    'currency_id' => $baseCurrency->id,
                    'intervals' => [],
                ];
                foreach ($details['invoicesCreditNotes'] as $intervalKey => $intervalData) {
                    $intervalTotal = 0;
                    $customerTransactions = [
                        'customer_total' => 0,
                        'customer_invoices_balance_due_total' => 0,
                        'customer_credit_notes_balance_due_total' => 0,
                        'customer_credit_note_total' => 0,
                        'customer_invoices_total' => 0,
                        'customer_invoices_count' => 0,
                        'customer_credit_notes_count' => 0,
                        'customer_balance_due_total' => 0,
                    ];
                    if (!isset($customerSummary['intervals'][$intervalKey])) {
                        $customerSummary['intervals'][$intervalKey] = ['invoices' => [], 'credit_notes' => []];
                    }

                    if (isset($intervalData['invoices'])) {
                        foreach ($intervalData['invoices'] as $invoice) {
                            $invoice['customer_name'] = $customer['display_name'];
                            $customerSummary['intervals'][$intervalKey]['invoices'][] = $invoice;
                        }
                        $customerTransactions['customer_invoices_count'] += count($intervalData['invoices']);
                        $customerTransactions['customer_invoices_total'] += array_sum(array_column($intervalData['invoices'], 'amount'));
                        $customerTransactions['customer_invoices_balance_due_total'] += array_sum(array_column($intervalData['invoices'], 'balance_due'));
                    }

                    if (isset($intervalData['credit_notes'])) {
                        foreach ($intervalData['credit_notes'] as $creditNote) {
                            $creditNote['customer_name'] = $customer['display_name'];
                            $customerSummary['intervals'][$intervalKey]['credit_notes'][] = $creditNote;
                        }
                        $customerTransactions['customer_credit_notes_count'] += count($intervalData['credit_notes']);
                        $customerTransactions['customer_credit_note_total'] += array_sum(array_column($intervalData['credit_notes'], 'amount'));
                        $customerTransactions['customer_credit_notes_balance_due_total'] += array_sum(array_column($intervalData['credit_notes'], 'balance_due'));
                    }
                    $intervalTotal = $customerTransactions['customer_invoices_total'] - $customerTransactions['customer_credit_note_total'];
                    $intervalTotal = formatNumber($intervalTotal, 'price');
                    $grandIntervalTotal += $intervalTotal;
                    $invoicesGrandTotal += $customerTransactions['customer_invoices_count'];
                    $creditNotesGrandTotal += $customerTransactions['customer_credit_notes_count'];
                    $intervalTotalCount = $invoicesGrandTotal + $creditNotesGrandTotal;
                    $finalBalanceDue = $customerTransactions['customer_invoices_balance_due_total'] - $customerTransactions['customer_credit_notes_balance_due_total'];
                    $finalBalanceDue = formatNumber($finalBalanceDue, 'price');
                    $intervalBalanceDueTotal += $finalBalanceDue;
                    $sum_columns[] = [
                        'interval' => $intervalKey,
                        'interval_total' => ($showBy == 'amount') ? formatNumber($intervalTotal, 'price') : $intervalTotalCount,
                        'interval_balance_due_total' => ($showBy == 'amount') ? formatNumber($finalBalanceDue, 'price') : $intervalTotalCount,
                        'customer_id' => $customer['id'],
                    ];
                }
                $customerTransactions['customer_total'] = formatNumber($grandIntervalTotal, 'price');
                $grandTotal += formatNumber($customerTransactions['customer_total'], 'price');
                $customerTransactions['customer_invoices_count'] = $invoicesGrandTotal;
                $customerTransactions['customer_credit_notes_count'] = $creditNotesGrandTotal;
                $intervalTotalCount = $intervalTotalCount;
                $customerTransactions['customer_balance_due_total'] = $intervalBalanceDueTotal;
                $customerSummary = array_merge($customerSummary, $customerTransactions);
                $invoiceAgingSummary[] = $customerSummary;
            }
        } else {
            $customer = Contact::find($customerId);
            $details = $this->findInvoicesCreditNotesDetails($interval, $customerId, $organizationId, $dateColumn, $customer, $includeCreditNotes, $dateRangesForHeader);
            $customerSummary = [
                'customer_id' => $customer->id,
                'customer_name' => $customer->display_name,
                'currency_id' => $baseCurrency->id,
                'intervals' => [],
            ];
            foreach ($details['invoicesCreditNotes'] as $intervalKey => $intervalData) {
                $intervalTotal = 0;
                $customerTransactions = [
                    'customer_total' => 0,
                    'customer_credit_note_total' => 0,
                    'customer_invoices_total' => 0,
                    'customer_invoices_count' => 0,
                    'customer_credit_notes_count' => 0,
                    'customer_invoices_balance_due_total' => 0,
                    'customer_credit_notes_balance_due_total' => 0,
                    'customer_balance_due_total' => 0,
                ];
                if (!isset($customerSummary['intervals'][$intervalKey])) {
                    $customerSummary['intervals'][$intervalKey] = ['invoices' => [], 'credit_notes' => []];
                }
                if (isset($intervalData['invoices'])) {
                    foreach ($intervalData['invoices'] as $invoice) {
                        $invoice['customer_name'] = $customer->display_name;
                        $customerSummary['intervals'][$intervalKey]['invoices'][] = $invoice;
                    }
                    $customerTransactions['customer_invoices_count'] += count($intervalData['invoices']);
                    $customerTransactions['customer_invoices_total'] += array_sum(array_column($intervalData['invoices'], 'amount'));
                    $customerTransactions['customer_invoices_balance_due_total'] += array_sum(array_column($intervalData['invoices'], 'balance_due'));
                }
                if (isset($intervalData['credit_notes'])) {
                    foreach ($intervalData['credit_notes'] as $creditNote) {
                        $creditNote['customer_name'] = $customer->display_name;
                        $customerSummary['intervals'][$intervalKey]['credit_notes'][] = $creditNote;
                    }
                    $customerTransactions['customer_credit_notes_count'] += count($intervalData['credit_notes']);
                    $customerTransactions['customer_credit_note_total'] += array_sum(array_column($intervalData['credit_notes'], 'amount'));
                    $customerTransactions['customer_credit_notes_balance_due_total'] += array_sum(array_column($intervalData['credit_notes'], 'balance_due'));
                }
                $intervalTotal = $customerTransactions['customer_invoices_total'] - $customerTransactions['customer_credit_note_total'];
                $intervalTotal = formatNumber($intervalTotal, 'price');
                $grandIntervalTotal += $intervalTotal;
                $invoicesGrandTotal += $customerTransactions['customer_invoices_count'];
                $creditNotesGrandTotal += $customerTransactions['customer_credit_notes_count'];
                $intervalTotalCount = $invoicesGrandTotal + $creditNotesGrandTotal;
                $finalBalanceDue = $customerTransactions['customer_invoices_balance_due_total'] - $customerTransactions['customer_credit_notes_balance_due_total'];
                $finalBalanceDue = formatNumber($finalBalanceDue, 'price');
                $intervalBalanceDueTotal += $finalBalanceDue;
                $sum_columns[] = [
                    'interval' => $intervalKey,
                    'interval_total' => ($showBy == 'amount') ? formatNumber($intervalTotal, 'price') : $intervalTotalCount,
                    'interval_balance_due_total' => ($showBy == 'amount') ? formatNumber($finalBalanceDue, 'price') : $intervalTotalCount,
                    'customer_id' => $customer->id,
                ];
            }
            $customerTransactions['customer_total'] = formatNumber($grandIntervalTotal, 'price');
            $grandTotal += formatNumber($customerTransactions['customer_total'], 'price');
            $customerTransactions['customer_invoices_count'] = $invoicesGrandTotal;
            $customerTransactions['customer_credit_notes_count'] = $creditNotesGrandTotal;
            $intervalTotalCount = $intervalTotalCount;
            $customerTransactions['customer_balance_due_total'] = $intervalBalanceDueTotal;
            $customerSummary = array_merge($customerSummary, $customerTransactions);
            $invoiceAgingSummary[] = $customerSummary;
        }
        $headersForTH['header_columns'] = [
            'Date', 
            'Transaction #', 
            'Type', 
            'Status', 
            'Customer Name', 
            // 'Age', 
            'Amount', 
            'Balance Due'
        ];
        $currency = $base_currency = Currency::getOrganizationBaseCurrency();
        $response = [
            'message' => 'success',
            'date_ranges_intervals' => $dateRangesForHeader,
            'headers' => $headersForTH,
            'agingsummarydetailscustomer' => $invoiceAgingSummary,
            'sum_columns' => $sum_columns,
            'total' => formatNumber($grandTotal, 'price'),
            'balance_due_total' => formatNumber($intervalBalanceDueTotal, 'price'),
            'invoices_count' => $invoicesGrandTotal,
            'credit_notes_count' => $creditNotesGrandTotal,
            'customer_id' => isset($customerId) ? $customerId : null,
            'customer_name' => isset($customerId) ? $customer['display_name'] : null,
            'date_range' => $dateRange,
            'aging_by' => $agingBy,
            'interval_type' => $intervalType,
            'number_of_columns' => $numberOfColumns,
            'interval_range' => $intervalRange,
            'show_by' => $showBy,
            'interval' => $interval,
            'as_of_date' => $asOfDate,
            'currency' => $currency,
        ];

        return $response;
    }

    /**
     * Returns the AR Aging Summary Report Details in pdf
     *
     * @return mixed
     */
    public function agingReportSummaryDetailsPdf($customerId, $page, $view, $sortBy, $orderBy, $dateRange, $start, $end, $agingBy, $intervalType, $numberOfColumns, $intervalRange, $includeCreditNotes, $showBy, $interval)
    {
        $organization = Organization::find(request()->get('_current_user')->current_organization_id);
        if (!$organization) {
            abort(404, 'Organization not found.');
        }
        $report = $this->agingReportSummaryDetails(
            $customerId, $page, $view, $sortBy, $orderBy, $dateRange, $start, $end,
            $agingBy, $intervalType, $numberOfColumns, $intervalRange,
            $includeCreditNotes, $showBy, $interval
        );
        $baseCurrency = Currency::getOrganizationBaseCurrency();
        if (!$baseCurrency || !isset($baseCurrency->symbol)) {
            abort(404, 'Base currency not found.');
        }
        return \PDF::loadView(
            'pdf.aging-summary-details-report-pdf',
            [
                'result' => [
                    $organization,
                    $report['agingsummarydetailscustomer'],
                    $report['total'],
                    $report['date_range'],
                    $report['aging_by'],
                    $report['interval_type'],
                    $report['number_of_columns'],
                    $report['interval_range'],
                    $report['show_by'],
                    $report['interval'],
                    $report['as_of_date'],
                    $report['date_ranges_intervals'],
                    $report['headers'],
                    $report['sum_columns'],
                    $report['customer_id'],
                    $report['customer_name'],
                    $report['total'],
                    $report['invoices_count'],
                    $report['credit_notes_count'],
                    $baseCurrency->symbol,
                ]
            ]
        )->stream();
    }



    public function findInvoicesCreditNotesDetails($interval, $customerId, $organizationId, $dateColumn, $customer, $includeCreditNotes, $dateRangesForHeader, $customersArray = false){
        $invoicesData = [];
        $creditNotesData = [];
        $intervalsArray = [];
        if($interval == 'total'){
            foreach ($dateRangesForHeader as $eachInterval) {
                $intervalsArray[] = $eachInterval['interval'];
            }
        }else{
            $intervalsArray[] = $interval;
        }
        // dd($interval, $customerId, $organizationId, $dateColumn, $customer, $includeCreditNotes);
        $totalInvoicesAmount = 0;
        $totalCreditNotesAmount = 0;
        $invoicesCreditNotes = [];

        foreach ($dateRangesForHeader as $index => $dateRangeForInterval) {
            if (in_array($dateRangeForInterval['interval'], $intervalsArray)) {
                $startDate = $dateRangeForInterval['start_date'];
                $endDate = $dateRangeForInterval['end_date'];
                if($customersArray == true){
                    $customerId = $customer['id'];
                    $customerName = $customer['display_name'];
                }else{
                    $customerId = $customerId;
                    $customerName = $customer->display_name;
                }
                $invoices = $this->getInvoices($customerId, $organizationId, $startDate, $endDate, $dateColumn);
                $creditNotes = $this->getCreditNotes($customerId, $organizationId, $startDate, $endDate);

                foreach($invoices as $invoice){
                    $transaction = [
                        'transaction_no' => isset($invoice['invoice_no']) ? $invoice['invoice_no'] : null,
                        'type' => 'invoice',
                        'status' => $invoice['status'],
                        'customer_name' => $customerName,
                        'amount' => formatNumber($invoice['total'], 'price'),
                        'balance_due' => formatNumber($invoice['payment_due'], 'price'),
                        'date' => $invoice['invoice_date'],
                        'interval' => $dateRangeForInterval['interval'],
                        'header' => $dateRangeForInterval['header'],
                    ];
                    $invoicesCreditNotes[$dateRangeForInterval['interval']]['invoices'][] = $transaction;
                    $totalInvoicesAmount += $invoice['total'];
                }
                if ($includeCreditNotes == true) {
                    foreach($creditNotes as $creditNote){
                        $balanceDue = $creditNote['issued_credits'] - $creditNote['deductions'];
                        $transaction = [
                            'transaction_no' => isset($creditNote['credit_note_no']) ? $creditNote['credit_note_no'] : null,
                            'type' => 'credit note',
                            'status' => $creditNote['status'],
                            'customer_name' => $customerName,
                            'amount' => formatNumber($creditNote['issued_credits'], 'price'),
                            'balance_due' => formatNumber($balanceDue, 'price'),
                            'date' => $creditNote['credit_note_date'],
                            'interval' => $dateRangeForInterval['interval'],
                            'header' => $dateRangeForInterval['header'],
                        ];
                        $invoicesCreditNotes[$dateRangeForInterval['interval']]['credit_notes'][] = $transaction;
                        $totalCreditNotesAmount += $creditNote['issued_credits'];
                    }
                }
            }
        }
        $total = $totalInvoicesAmount - $totalCreditNotesAmount;
        $total = formatNumber($total, 'price');
        return ['invoicesCreditNotes' => $invoicesCreditNotes, 'totalCreditNotesAmount' => $totalCreditNotesAmount, 'totalInvoicesAmount' => $totalInvoicesAmount, 'total' => $total];
    }
    /**
     * Returns the Tax details report in pdf
     *
     * @return mixed
     */
    public function agingReportSummaryPdf($page, $view, $sortBy, $orderBy, $dateRange, $start, $end, $agingBy, $intervalType, $numberOfColumns, $intervalRange, $includeCreditNotes, $showBy)
    {
        $organization = Organization::where('id', request()->get('_current_user')->current_organization_id)->first();
        $report = $this->agingReportSummary($page, null, $sortBy, $orderBy, $dateRange, $start, $end, $agingBy, $intervalType, $numberOfColumns, $intervalRange, $includeCreditNotes, $showBy,'pdf');
        $baseCurrency = Currency::getOrganizationBaseCurrency();

        $headers =  $report['headers'];
        $orientation = count($headers) > 10 ? 'landscape' : 'portrait';

//        $pdf = PDF::loadView('pdf.aging_summary', compact('result'))
//            ->setPaper('a4', $orientation);
        return \PDF::loadView(
            'pdf.aging-summary-report-pdf',
            [
                'result' => [
                    $organization,
                    $report['headers'],
                    $report['aging_summary_data'],
                    $report['sum_columns'],
                    $report['as_of_date'],
                    $baseCurrency->symbol,
                ]
            ]
        ) ->setPaper('a4', $orientation)->stream();
    }

    /**
     * Get contacts for drop-down
     *
     * @param string $module
     * @param integer $view
     * @param integer $page
     * @param integer $search
     * @param integer $contactId
     * @param integer $contactType
     * @return mixed
     */
    public function getDropDownContacts($module,$view,$page,$search,$contactId,$contactType){
        $orgId = request()->_current_user->current_organization_id;
        $contactType = ($contactType == 'customer') ? 2 : 1;
        return $this->getContacts($view,$search,$contactId,$contactType,$orgId,$module);
    }

    /**
     * Get items for drop-down
     *
     * @param integer $view
     * @param integer $page
     * @param integer $search
     * @param string $itemIds
     * @return mixed
     */
    public function getDropDownItems($view,$page,$search,$itemId){
        $orgId = request()->_current_user->current_organization_id;
        return $this->getItems($view,$page,$search,$itemId,$orgId, 'report');
    }

    private function getLedgerBalance($accountIds, $dateRange, $organizationId,$orderBy,$sortBy = 'title'){
        $trialBalance = [];
        $total = null;
        $totalDebit = $totalCredit = $total_records = 0;
        $base_currency = Currency::getOrganizationBaseCurrency();
        if(count($accountIds) > 0){
            $accounts = Account::with(['account_category', 'journal_entries' => function($query) use($dateRange, $organizationId){
                $query->with('journal')->whereBetween('transaction_date', [$dateRange['start'], $dateRange['end']])
                    ->where(['organization_id' => $organizationId]);
            }])->whereIn('id',$accountIds)->orderBy($sortBy, $orderBy)->get();
            foreach ($accounts as $i=>$account){
                $totalAccDebit = $totalAccCredit = $debit = $credit = 0;
                $accountType = ($account->account_category->debit) ? 'debit' : 'credit';
                $totalAccDebit = $account->journal_entries->where('type','=','debit')->sum('amount');
                $totalAccCredit = $account->journal_entries->where('type','=','credit')->sum('amount');
                if($accountType == 'debit'){
                    $total = $totalAccDebit - $totalAccCredit;
                }else{
                    $total = $totalAccCredit - $totalAccDebit;
                }
                if($accountType == 'debit' && $debit < 0){
                    $total = abs($debit);

                }elseif($accountType == 'credit' && $credit < 0){
                    $total = abs($credit);
                }
                $trialBalance[$i]['account_id'] = $account->id;
                $trialBalance[$i]['title'] = $account->title;
                $trialBalance[$i]['account_type'] = $accountType;
                $trialBalance[$i]['total_balance'] = ($total != null) ? formatNumber($total,'price') : null;
                $trialBalance[$i]['debit'] = $totalAccDebit;
                $trialBalance[$i]['credit'] = $totalAccCredit;
                $trialBalance[$i]['balance_type'] = ($total < 0 && $accountType == 'debit') ? 'credit': 'debit';
                $trialBalance[$i]['currency_symbol'] = $base_currency->symbol;
                $totalDebit += $debit;
                $totalCredit += $credit;
                $total_records++;
            }
        }
        return array_values($trialBalance);
    }

    public function showAccountHistory($accountId, $page, $view, $sortBy, $orderBy, $date_range, $start, $end){
        // dd($accountId);
        $organizationId = request()->_current_user->current_organization_id;
        $date = convertTimeToUserZone(date('Y-m-d'), request()->get('_current_organization')->time_zone, 'Y-m-d');
        $dateRange = DateRangeFilter($date_range, $date, $start, $end);
        // get all account ids which are used in that specific time
        $accountId = JournalEntries::whereBetween('transaction_date', [$dateRange['start'], $dateRange['end']])
            ->where('display_entry', true)->where('organization_id',$organizationId)->where('account_id',$accountId)
            ->has('journal')->groupBy('account_id')->first()->pluck('account_id');
        $ledger = $this->getAccountLedger($accountId, $dateRange, $organizationId);
        $message = ($ledger['total_records'] > 0) ? 'ledger records found' : 'No record found';
        return [
            'message' => $message,
            'data'  => $ledger
        ];
    }

    private function getAccountLedger($accountId, $dateRange, $organizationId){
        $ledger = [];
        $total_records = 0;
        $base_currency = Currency::getOrganizationBaseCurrency();
        if(count($accountId) > 0){
            $account = Account::with(['account_category', 'journal_entries' => function($query) use($dateRange, $organizationId){
                $query->with('journal')->whereBetween('transaction_date', [$dateRange['start'], $dateRange['end']])
                    ->where(['organization_id' => $organizationId]);
            }])->where('id',$accountId)->first();
            $totalDebit = $totalCredit = $runningBalance = 0;
            //DB::enableQueryLog();
            /*$journalEntries = JournalEntries::with(['journal'])->whereBetween('transaction_date', [$dateRange['start'], $dateRange['end']])
                ->where(['organization_id' => $organizationId,'account_id' => $account->id])->get();*/
            $accountType = ($account->account_category->debit) ? 'debit' : 'credit';
            //dd(DB::getQueryLog());
            $accountLedger = [];
            $initBalanceType = $accountType;
            $index = 0;
            // get initial balance from account_balances
            //DB::enableQueryLog();
            $initAccountBalance = AccountBalance::where(['account_id' => $account->id, 'organization_id' => $organizationId, 'duration' => 'daily'])
                ->where('balance_date', '<' , $dateRange['start'])->orderBy('id','desc')->first();
            //dd(DB::getQueryLog());
            $initBalance = 0;
            if($initAccountBalance){
                $initBalance = $initAccountBalance->balance;
                $initBalanceType = $initAccountBalance->type;
            }
            // first entry in account transaction
            $accountLedger[$index]['transaction'] = 'Balance b/f';
            $accountLedger[$index]['split'] = null;
            $accountLedger[$index]['date'] = $dateRange['start'];
            $accountLedger[$index]['debit'] = ($initBalanceType == 'debit') ? $initBalance : null;
            $accountLedger[$index]['credit'] = ($initBalanceType == 'credit') ? $initBalance : null;
            $accountLedger[$index]['balance'] = null;
            $accountLedger[$index]['balance_type'] = ($initBalance == 0) ? 'nill' : $initBalanceType;
            $accountLedger[$index]['narration'] = null;
            $accountLedger[$index]['symbol'] = $base_currency->symbol;
            if($initBalanceType == 'debit'){
                $totalDebit += $initBalance;
            }else{
                $totalCredit += $initBalance;
            }
            foreach ($account->journal_entries as $key => $entry){
                if($accountType == 'debit'){
                    $getDetails = $this->ledgerService->getDebitAccountRunningBalance($entry, $accountLedger, $index, $totalDebit, $totalCredit, $accountType);
                    $getDetails['balance'] = $getDetails['debit'] - $getDetails['credit'];
                }else{
                    $getDetails = $this->ledgerService->getCreditAccountRunningBalance($entry, $accountLedger, $index, $totalDebit, $totalCredit, $accountType);
                    $getDetails['balance'] = $getDetails['credit'] - $getDetails['debit'];
                }
                //echo $getDetails['balance']."\r\n";
                $balance_type = $accountType;
                if($getDetails['balance'] == 0){
                    $balance_type = 'nill';
                }elseif($getDetails['balance'] < 0){
                    if($accountType == 'debit'){
                        $balance_type = 'credit';
                    }else{
                        $balance_type = 'debit';
                    }
                }/*elseif($getDetails['balance'] > 0){
                        if($accountType == 'debit' &&  $accountLedger[$index]['balance_type'] == 'credit'){
                            $balance_type = 'credit';
                        }elseif($accountType == 'credit' &&  $accountLedger[$index]['balance_type'] == 'debit'){
                            $balance_type = 'debit';
                        }else{
                            $balance_type = $accountType;
                        }
                    }*/
//                    dd($entry->journal->subject);
                $accountLedger[$index+1]['transaction'] = isset($entry->journal) ? $entry->journal->transaction_type : '-';
                $accountLedger[$index+1]['transaction_no'] = isset($entry->journal) ? $entry->journal->subject : '-';
                $accountLedger[$index+1]['split'] = null;
                $accountLedger[$index+1]['date'] = $entry->transaction_date;
                $accountLedger[$index+1]['debit'] = ($entry->type == 'debit') ? $entry->amount : null;
                $accountLedger[$index+1]['credit'] = ($entry->type == 'credit') ? $entry->amount : null;
                $accountLedger[$index+1]['balance'] = abs(formatNumber($getDetails['balance'], 'price'));
                $accountLedger[$index+1]['balance_type'] = $balance_type;
                $accountLedger[$index+1]['narration'] = isset($entry->journal) ? $entry->journal->notes : "-";
                $accountLedger[$index+1]['symbol'] = $base_currency->symbol;
                $totalCredit = $getDetails['credit'];
                $totalDebit = $getDetails['debit'];
                $index++;
            }
            // last entry in account transaction
            $getDetails = $this->ledgerService->getAccountCDBalance($accountLedger, $index, $dateRange, $totalDebit, $totalCredit, $base_currency->symbol, $accountType);
            $accountLedger[$index+1] = $getDetails['transaction'];
            $totalCredit = abs(formatNumber($getDetails['credit'],'price'));
            $totalDebit = abs(formatNumber($getDetails['debit'],'price'));
            $ledger[] = [
                'id' => $account->id,
                'title' => $account->title,
                'account_type' => $accountType,
                'credit' => $totalCredit,
                'debit' => $totalDebit,
                'transactions' => $accountLedger,
            ];
            $total_records++;
        }
        return [
            'ledger' => $ledger,
            'currency_symbol' => $base_currency->symbol,
            'total_records' => $total_records
        ];
    }

}
