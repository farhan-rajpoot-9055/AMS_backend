<?php

namespace App\Queries;

use App\Models\AdvancePayment\AdvancePayment;
use App\Models\Bill\BillPaymentRecord;
use App\Models\Invoice\InvoicePaymentRecord;
use App\Models\Organization\Organization;
use App\Services\FilterPreferences\FilterPreferenceService;
use Illuminate\Support\Facades\DB;

class CustomerPaymentsDetailsBasedOnInvoicePayments
{

    /**
     * Returns the inventory bills and invoices details report
     *
     * @param $orgId
     * @param $status
     * @param $sortBy
     * @param $orderBy
     * @param $page
     * @param $view
     * @param $search
     * @param $contactId
     * @param $start
     * @param $end
     * @param $date_range
     * @param $filter
     * @param $isApplied
     * @return mixed
     */
    public static function get($orgId, $status, $sortBy, $orderBy, $page, $view, $search,
                               $contactId, $start, $end, $date_range, $filter, $isApplied,$checkModule=true)
    {
        $filterPreference = with(new FilterPreferenceService())->list('payment_reciepts');
        $userId = request()->get('_current_user')->id;
        $organization = Organization::where('id', $orgId)->first();
        $baseCurrency = $organization->baseCurrency;
        $today = convertTimeToUserZone(
            date('Y-m-d H:i:s'),
            request()->get('_current_organization')->time_zone,
            'Y-m-d 00:00:00'
        );
        $moduleName = 'payment-received';
        $subModuleName = 'payment_reciepts';
        if ($isApplied == null) {
            $userFilterPref = UserFilterPreference($subModuleName);
            $date_range = $userFilterPref['date_range'];
            $start = $userFilterPref['start'];
            $end = $userFilterPref['end'];
            $contactId = $userFilterPref['contact_id'];
            $status = $userFilterPref['status'];
        }
        // dd($date_range, $start, $end, $contactId, $status);

        //check Module Permission
        if($checkModule == true){
        $CheckModulesPermission = CheckModulesPermission($userId, $orgId, $moduleName);
        }

        $invoicePayment = InvoicePaymentRecord::select(
            'invoice_payment_records.invoice_id',
            'invoice_payment_records.payment_made as payment_made',
            'invoice_payment_records.payment_date',
            'invoice_payment_records.payment_mode',
            'invoice_payment_records.reference as reference',
            'invoice_payment_records.note',
            'invoice_payment_records.is_active as type',
            'invoice_payment_records.advance_payment_id',
            'invoice_payment_records.payment_no as payment_no',
            'invoice_payment_records.currency_id',
            'invoice_payment_records.created_by',
            'invoice_payment_records.organization_id',
            'invoice_payment_records.deleted_at',
            'invoice_payment_records.created_at',
            'invoice_payment_records.platform_type',
            'invoices.invoice_no as invoice_no',
            'contacts.display_name as display_name')
            ->leftJoin('invoices', function ($join) {
                $join->on('invoice_payment_records.invoice_id', '=', 'invoices.id')
                    ->whereNull("invoice_payment_records.advance_payment_id")
                    ->whereNotNull("invoice_payment_records.payment_no");
            })
            ->leftJoin('contacts', 'invoices.customer_id', '=', 'contacts.id')
            ->where('invoice_payment_records.deleted_at', null)
            ->where('invoices.deleted_at', null)
            ->where('contacts.deleted_at', null)
            ->whereNull("invoice_payment_records.advance_payment_id")
            ->whereNotNull("invoice_payment_records.payment_no")
            ->where('invoice_payment_records.organization_id', $orgId);
        if ($search) {
            $invoicePayment->where(function ($query) use ($search) {
                $query->where('invoice_payment_records.payment_no', 'like', '%' . $search . '%')
                    ->orwhere('contacts.display_name', 'like', '%' . $search . '%')
                    ->orwhere('invoices.invoice_no', 'like', '%' . $search . '%')
                    ->orwhere('invoice_payment_records.reference', 'like', '%' . $search . '%')
                    ->orwhere('invoice_payment_records.payment_made', '=', $search);
            });
        }
        if ($contactId) {
            $invoicePayment->where('invoices.customer_id', $contactId);
        }
        if ($date_range) {
            $dateRange = DateRangeFilter($date_range, $today, $start, $end);
            if ($dateRange['start'] === $dateRange['end']) {
                $invoicePayment->whereDate('invoice_payment_records.payment_date', $dateRange['start'])->get()->toArray();
            } else {
                $invoicePayment->whereBetween('invoice_payment_records.payment_date', [$dateRange['start'], $dateRange['end']])->get()->toArray();
            }
        }

        if($checkModule == true){
            if ($CheckModulesPermission['data']->platform_type == config('app.platformtype_name')) {
                $invoicePayment = $invoicePayment->WhereJsonContains('invoice_payment_records.platform_type', config('app.platformtype_name'));

            } elseif ($CheckModulesPermission['data']->platform_type == 'ims,books') {
                $invoicePayment = $invoicePayment->where(function ($query) {
                    $query->WhereJsonContains('invoice_payment_records.platform_type', config('app.ims'))
                        ->orWhereJsonContains('invoice_payment_records.platform_type', config('app.platformtype_name'));
                });

            }
        }

        //$invoicePayment->where('invoice_payment_records.advance_payment_id', null);
        //dd(count($invoicePayment->get()));
        $advancePayments = AdvancePayment::select(
            'advance_payments.is_active as invoice_id',
            'advance_payments.payment as payment_made',
            'advance_payments.payment_date',
            'advance_payments.payment_mode',
            'advance_payments.reference as reference',
            'advance_payments.note',
            'advance_payments.type',
            'advance_payments.id as advance_payment_id',
            'advance_payments.payment_no as payment_no',
            'advance_payments.currency_id',
            'advance_payments.created_by',
            'advance_payments.organization_id',
            'advance_payments.deleted_at',
            'advance_payments.created_at',
            'advance_payments.platform_type',
            'advance_payments.customer_id as invoice_no',
            'contacts.display_name as display_name')
            ->leftJoin('contacts', 'advance_payments.customer_id', '=', 'contacts.id')
            ->where('advance_payments.deleted_at', null)
            ->where('contacts.deleted_at', null)
            ->where('advance_payments.organization_id', $orgId);
        if ($search) {
            $advancePayments->where(function ($query) use ($search) {
                $query->where('advance_payments.payment_no', 'like', '%' . $search . '%')
                    ->orwhere('contacts.display_name', 'like', '%' . $search . '%')
                    ->orwhere('advance_payments.customer_id', 'like', '%' . $search . '%')
                    ->orwhere('advance_payments.reference', 'like', '%' . $search . '%')
                    ->orwhere('advance_payments.payment', '=', $search);
            });
        }
        if ($contactId) {
            $advancePayments->where('advance_payments.customer_id', $contactId);
        }

        if ($date_range) {
            $dateRange = DateRangeFilter($date_range, $today, $start, $end);
            if ($dateRange['start'] === $dateRange['end']) {
                $advancePayments->whereDate('advance_payments.payment_date', $dateRange['start'])->get()->toArray();
            } else {
                $advancePayments->whereBetween('advance_payments.payment_date', [$dateRange['start'], $dateRange['end']])->get()->toArray();
            }
        }
        if($checkModule == true){
            if ($CheckModulesPermission['data']->platform_type == config('app.platformtype_name')) {
                $advancePayments = $advancePayments->WhereJsonContains('advance_payments.platform_type', config('app.platformtype_name'));

            } elseif ($CheckModulesPermission['data']->platform_type == 'ims,books') {
                $advancePayments = $advancePayments->where(function ($query) {
                    $query->WhereJsonContains('advance_payments.platform_type', config('app.ims'))
                        ->orWhereJsonContains('advance_payments.platform_type', config('app.platformtype_name'));
                });

            }
        }

        switch ($filter) {
            case 'all':
                //$payments = $invoicePayment->union($advancePayments);
                $payments = $advancePayments->union($invoicePayment);
                break;
            case 'invoice':
                $payments = $invoicePayment;
                break;
            case 'advance':
                $payments = $advancePayments;
                break;
        }
        $paymentTotal = $payments;
        $getPaymmentReceiveTotalByTheirStatus = getTotalStatusCount($baseCurrency, $paymentTotal);
        $payments = $payments->with('currency');
        if (isset($status) && $status != null && $status != 'all' ) {
            $paymentRec = [];
            switch ($status) {
                case 'applied':
                    $paymentReceived = $paymentTotal->orderBy($sortBy, $orderBy)->get()->toArray();

                    foreach ($paymentReceived as $payment) {
                        $remainAmount = round($payment['unused_amount'],2);
                        if ($remainAmount == 0) {
                            $paymentRec[] = $payment;
                        }
                    }
                    break;
                case 'unapplied':
                    $paymentReceived = $paymentTotal->orderBy($sortBy, $orderBy)->get()->toArray();
                    foreach ($paymentReceived as $payment) {
                        $total = round($payment['payment_made'],2);
                        $remainAmount = round($payment['unused_amount'],2);
                        if ($remainAmount == $total  && $total != 0) {
                            $paymentRec[] = $payment;
                        }
                    }
                    break;
                case 'prtl-applied':
                    $paymentReceived = $paymentTotal->orderBy($sortBy, $orderBy)->get()->toArray();

                    foreach ($paymentReceived as $payment) {
                        $total = round($payment['payment_made'],2);
                        $remainAmount = round($payment['unused_amount'],2);
                        if ($remainAmount < $total  && $remainAmount > 0) {
                            $paymentRec[] = $payment;
                        }
                    }
                    break;
            }

            if($view) {
                $result = GetCustomPagination($paymentRec, $page, $view);
                return [
                    $result,
                    'total_applied' => $getPaymmentReceiveTotalByTheirStatus['total_applied'],
                    'total_applied_amount' => $getPaymmentReceiveTotalByTheirStatus['total_applied_amount'],
                    'total_un_applied' => $getPaymmentReceiveTotalByTheirStatus['total_un_applied'],
                    'total_un_applied_amount' => $getPaymmentReceiveTotalByTheirStatus['total_un_applied_amount'],
                    'total_partially_applied' => $getPaymmentReceiveTotalByTheirStatus['total_partially_applied'],
                    'total_partially_applied_amount' => $getPaymmentReceiveTotalByTheirStatus['total_partially_applied_amount'],
                    'filter_preference' => $filterPreference
                ];
            }else{
                return [
                    $paymentRec,
                    'total_applied' => $getPaymmentReceiveTotalByTheirStatus['total_applied'],
                    'total_applied_amount' => $getPaymmentReceiveTotalByTheirStatus['total_applied_amount'],
                    'total_un_applied' => $getPaymmentReceiveTotalByTheirStatus['total_un_applied'],
                    'total_un_applied_amount' => $getPaymmentReceiveTotalByTheirStatus['total_un_applied_amount'],
                    'total_partially_applied' => $getPaymmentReceiveTotalByTheirStatus['total_partially_applied'],
                    'total_partially_applied_amount' => $getPaymmentReceiveTotalByTheirStatus['total_partially_applied_amount'],
                    'filter_preference' => $filterPreference
                ];
            }
        }

       /* if ($search) {
            $payments->orderByRaw('CASE
                          WHEN payment_no LIKE "' . $search . '%" THEN 1 
                          WHEN payment_no LIKE "%' . $search . '%" THEN 2                     
                          WHEN display_name LIKE "' . $search . '%" THEN 3
                          WHEN display_name LIKE "%' . $search . '%" THEN 4
                          WHEN invoice_no LIKE "' . $search . '%" THEN 5 
                          WHEN invoice_no LIKE "%' . $search . '%" THEN 6
                          WHEN reference LIKE "' . $search . '%" THEN 7 
                          WHEN reference LIKE "%' . $search . '%" THEN 8
                          WHEN payment_made LIKE "' . $search . '%" THEN 9 
                          WHEN payment_made LIKE "%' . $search . '%" THEN 10
                          ELSE 11 
                          END');
        }*/
        if ($sortBy != 'unused_amount' && $sortBy != 'status') {
            if ($sortBy == 'payment_no') {
                $payments->orderBy(DB::raw('cast(payment_no as unsigned)'), $orderBy);
            } else {
                $payments = $payments->orderBy($sortBy, $orderBy);
            }
            if ($view) {
//                DB::enableQueryLog();
//                $payments->get();
//                dd(DB::getQueryLog());
                $payments = $payments->paginate($view);
            } else {
                $payments = $payments->get();
            }
        } else {
            $paymentData = $payments->get()->toArray();
            $keys = array_column($paymentData, $sortBy);
            ($orderBy == 'desc') ?
                array_multisort($keys, SORT_DESC, $paymentData) :
                array_multisort($keys, SORT_ASC, $paymentData);
            $payments = GetCustomPagination($paymentData, $page, $view);
        }


            if ($view) {
                return [
                    'current_page' => (int)$page,
                    'data' => $payments,
                    'total_applied' => $getPaymmentReceiveTotalByTheirStatus['total_applied'],
                    'total_applied_amount' => $getPaymmentReceiveTotalByTheirStatus['total_applied_amount'],
                    'total_un_applied' => $getPaymmentReceiveTotalByTheirStatus['total_un_applied'],
                    'total_un_applied_amount' => $getPaymmentReceiveTotalByTheirStatus['total_un_applied_amount'],
                    'total_partially_applied' => $getPaymmentReceiveTotalByTheirStatus['total_partially_applied'],
                    'total_partially_applied_amount' => $getPaymmentReceiveTotalByTheirStatus['total_partially_applied_amount'],
                    'filter_preference' => $filterPreference
                ];
            }

        return [
            $payments,
            'total_applied' => $getPaymmentReceiveTotalByTheirStatus['total_applied'],
            'total_applied_amount' => $getPaymmentReceiveTotalByTheirStatus['total_applied_amount'],
            'total_un_applied' => $getPaymmentReceiveTotalByTheirStatus['total_un_applied'],
            'total_un_applied_amount' => $getPaymmentReceiveTotalByTheirStatus['total_un_applied_amount'],
            'total_partially_applied' => $getPaymmentReceiveTotalByTheirStatus['total_partially_applied'],
            'total_partially_applied_amount' => $getPaymmentReceiveTotalByTheirStatus['total_partially_applied_amount'],
            'filter_preference' => $filterPreference
        ];
    }


    /**
     * Returns the inventory bills details report
     *
     * @param $orgId
     * @param $filter
     * @param $sortBy
     * @param $orderBy
     * @param $page
     * @param $view
     * @param $search
     * @param $start
     * @param $end
     * @param $date_range
     * @param $isApplied
     * @param $contactId
     * @return mixed
     */
    public static function getBill($orgId, $filter, $sortBy, $orderBy, $page, $view, $search,
                                $start, $end, $date_range, $isApplied, $contactId)
    {
        $userId = auth()->user()->id;
        $organization = Organization::where('id', $orgId)->first();
        $filterPreference = with(new FilterPreferenceService())->list('bill_payments');
        $baseCurrency = $organization->baseCurrency;
        $today = convertTimeToUserZone(
            date('Y-m-d H:i:s'),
            request()->get('_current_organization')->time_zone,
            'Y-m-d 00:00:00'
        );
        $moduleName = 'bill-payments';
        $subModuleName = 'bill_payments';
        if ($isApplied == null) {
            $userFilterPref = UserFilterPreference($subModuleName);
            $date_range = $userFilterPref['date_range'];
            $start = $userFilterPref['start'];
            $end = $userFilterPref['end'];
        }
        //check Module Permission
        $CheckModulesPermission = CheckModulesPermission($userId, $orgId, $moduleName);

        $billPayment = BillPaymentRecord::select(
            'bill_payment_records.id',
            'bill_payment_records.bill_id',
            'bill_payment_records.payment_made as payment_made',
            'bill_payment_records.payment_date',
            'bill_payment_records.payment_mode',
            'bill_payment_records.reference as reference',
            'bill_payment_records.note',
            'bill_payment_records.is_active as type',
            'bill_payment_records.advance_payment_id',
            'bill_payment_records.payment_no as payment_no',
            'bill_payment_records.currency_id',
            'bill_payment_records.created_by',
            'bill_payment_records.organization_id',
            'bill_payment_records.deleted_at',
            'bill_payment_records.created_at',
            'bill_payment_records.platform_type',
            'bills.bill_no as bill_no',
            'contacts.display_name as display_name')
            ->leftJoin('bills', function ($join) {
                $join->on('bill_payment_records.bill_id', '=', 'bills.id')
                    ->whereNull("bill_payment_records.advance_payment_id")
                    ->whereNotNull("bill_payment_records.payment_no");
            })
            ->leftJoin('contacts', 'bills.vendor_id', '=', 'contacts.id')
            ->where('bill_payment_records.deleted_at', null)
            ->where('bills.deleted_at', null)
            ->where('contacts.deleted_at', null)
            ->whereNull("bill_payment_records.advance_payment_id")
            ->whereNotNull("bill_payment_records.payment_no")
            ->where('bill_payment_records.organization_id', $orgId);
        if ($search) {
            $billPayment->where(function ($query) use ($search) {
                $query->where('bill_payment_records.payment_no', 'like', '%' . $search . '%')
                    ->orwhere('contacts.display_name', 'like', '%' . $search . '%')
                    ->orwhere('bills.bill_no', 'like', '%' . $search . '%')
                    ->orwhere('bill_payment_records.reference', 'like', '%' . $search . '%')
                    ->orwhere('bill_payment_records.payment_made', '=', $search);
            });
        }
        if ($contactId) {
            $billPayment->where('bills.vendor_id', $contactId);
        }
        if ($date_range) {
            $dateRange = DateRangeFilter($date_range, $today, $start, $end);
            if ($dateRange['start'] === $dateRange['end']) {
                $billPayment->whereDate('bill_payment_records.payment_date', $dateRange['start'])->get()->toArray();
            } else {
                $billPayment->whereBetween('bill_payment_records.payment_date', [$dateRange['start'], $dateRange['end']])->get()->toArray();
            }
        }

        if ($CheckModulesPermission['data']->platform_type == config('app.platformtype_name')) {
            $billPayment = $billPayment->WhereJsonContains('bill_payment_records.platform_type', config('app.platformtype_name'));

        } elseif ($CheckModulesPermission['data']->platform_type == 'ims,books') {
            $billPayment = $billPayment->where(function ($query) {
                $query->WhereJsonContains('bill_payment_records.platform_type', config('app.ims'))
                    ->orWhereJsonContains('bill_payment_records.platform_type', config('app.platformtype_name'));
            });

        }

        $paymentTotal = $billPayment;
//        $getPaymmentReceiveTotalByTheirStatus = getTotalStatusCount($baseCurrency, $paymentTotal);
        $payments = $billPayment->with('currency');
        if (isset($filter) && $filter != null && $filter != 'all' ) {
            $paymentRec = [];
            switch ($filter) {
                case 'applied':
                    $paymentReceived = $paymentTotal->orderBy($sortBy, $orderBy)->get()->toArray();

                    foreach ($paymentReceived as $payment) {
                        $remainAmount = round($payment['unused_amount'],2);
                        if ($remainAmount == 0) {
                            $paymentRec[] = $payment;
                        }
                    }
                    break;
                case 'unapplied':
                    $paymentReceived = $paymentTotal->orderBy($sortBy, $orderBy)->get()->toArray();
                    foreach ($paymentReceived as $payment) {
                        $total = round($payment['payment_made'],2);
                        $remainAmount = round($payment['unused_amount'],2);
                        if ($remainAmount == $total ) {
                            $paymentRec[] = $payment;
                        }
                    }
                    break;
                case 'prtl-applied':
                    $paymentReceived = $paymentTotal->orderBy($sortBy, $orderBy)->get()->toArray();

                    foreach ($paymentReceived as $payment) {
                        $total = round($payment['payment_made'],2);
                        $remainAmount = round($payment['unused_amount'],2);
                        if ($remainAmount < $total  && $remainAmount > 0) {
                            $paymentRec[] = $payment;
                        }
                    }
                    break;
            }
            if($view) {
                $result = GetCustomPagination($paymentRec, $page, $view);
                return [
                    $result,
                    'filter_preference' => $filterPreference
//                    'total_applied' => $getPaymmentReceiveTotalByTheirStatus['total_applied'],
//                    'total_applied_amount' => $getPaymmentReceiveTotalByTheirStatus['total_applied_amount'],
//                    'total_un_applied' => $getPaymmentReceiveTotalByTheirStatus['total_un_applied'],
//                    'total_un_applied_amount' => $getPaymmentReceiveTotalByTheirStatus['total_un_applied_amount'],
//                    'total_partially_applied' => $getPaymmentReceiveTotalByTheirStatus['total_partially_applied'],
//                    'total_partially_applied_amount' => $getPaymmentReceiveTotalByTheirStatus['total_partially_applied_amount'],
                ];
            }else{
                return [
                    $paymentRec,
                    'filter_preference' => $filterPreference
//                    'total_applied' => $getPaymmentReceiveTotalByTheirStatus['total_applied'],
//                    'total_applied_amount' => $getPaymmentReceiveTotalByTheirStatus['total_applied_amount'],
//                    'total_un_applied' => $getPaymmentReceiveTotalByTheirStatus['total_un_applied'],
//                    'total_un_applied_amount' => $getPaymmentReceiveTotalByTheirStatus['total_un_applied_amount'],
//                    'total_partially_applied' => $getPaymmentReceiveTotalByTheirStatus['total_partially_applied'],
//                    'total_partially_applied_amount' => $getPaymmentReceiveTotalByTheirStatus['total_partially_applied_amount'],
                ];
            }
        }

        /*if ($search) {
            $payments->orderByRaw('CASE
                          WHEN payment_no LIKE "' . $search . '%" THEN 1 
                          WHEN payment_no LIKE "%' . $search . '%" THEN 2                     
                          WHEN display_name LIKE "' . $search . '%" THEN 3
                          WHEN display_name LIKE "%' . $search . '%" THEN 4
                          WHEN invoice_no LIKE "' . $search . '%" THEN 5 
                          WHEN invoice_no LIKE "%' . $search . '%" THEN 6
                          WHEN reference LIKE "' . $search . '%" THEN 7 
                          WHEN reference LIKE "%' . $search . '%" THEN 8
                          WHEN payment_made LIKE "' . $search . '%" THEN 9 
                          WHEN payment_made LIKE "%' . $search . '%" THEN 10
                          ELSE 11 
                          END');
        }*/
        if ($sortBy != 'unused_amount' && $sortBy != 'status') {
            if ($sortBy == 'payment_no') {
                $payments->orderBy(DB::raw('cast(payment_no as unsigned)'), $orderBy);
            } else {
                $payments = $payments->orderBy($sortBy, $orderBy);
            }
            if ($view) {
                $payments = $payments->paginate($view);
            } else {
                $payments = $payments->get();
            }
        } else {
            $paymentData = $payments->get()->toArray();
            $keys = array_column($paymentData, $sortBy);
            ($orderBy == 'desc') ?
                array_multisort($keys, SORT_DESC, $paymentData) :
                array_multisort($keys, SORT_ASC, $paymentData);
            $payments = GetCustomPagination($paymentData, $page, $view);
        }


            if ($view) {
                return [
                    'current_page' => (int)$page,
                    'data' => $payments,
                    'filter_preference' => $filterPreference
//                    'total_applied' => $getPaymmentReceiveTotalByTheirStatus['total_applied'],
//                    'total_applied_amount' => $getPaymmentReceiveTotalByTheirStatus['total_applied_amount'],
//                    'total_un_applied' => $getPaymmentReceiveTotalByTheirStatus['total_un_applied'],
//                    'total_un_applied_amount' => $getPaymmentReceiveTotalByTheirStatus['total_un_applied_amount'],
//                    'total_partially_applied' => $getPaymmentReceiveTotalByTheirStatus['total_partially_applied'],
//                    'total_partially_applied_amount' => $getPaymmentReceiveTotalByTheirStatus['total_partially_applied_amount'],
                ];
            }

        return [
            $payments,
            'filter_preference' => $filterPreference
//            'total_applied' => $getPaymmentReceiveTotalByTheirStatus['total_applied'],
//            'total_applied_amount' => $getPaymmentReceiveTotalByTheirStatus['total_applied_amount'],
//            'total_un_applied' => $getPaymmentReceiveTotalByTheirStatus['total_un_applied'],
//            'total_un_applied_amount' => $getPaymmentReceiveTotalByTheirStatus['total_un_applied_amount'],
//            'total_partially_applied' => $getPaymmentReceiveTotalByTheirStatus['total_partially_applied'],
//            'total_partially_applied_amount' => $getPaymmentReceiveTotalByTheirStatus['total_partially_applied_amount'],
        ];
    }
}