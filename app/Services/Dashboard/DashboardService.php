<?php

namespace App\Services\Dashboard;

use App\Models\Bill\Bill;
use App\Models\Bill\BillItemDetail;
use App\Models\Currency\Currency;
use App\Models\Invoice\Invoice;
use App\Models\Estimates\Estimates;
use App\Models\Item\Item;
use App\Models\Package\Package;
use App\Models\Preference;
use App\Models\PurchaseOrder\PurchaseOrder;
use App\Models\PurchaseOrder\PurchaseOrderItemDetail;
use App\Models\Receive\ReceiveItemDetail;
use App\Models\SalesOrder\SalesOrder;
use App\Models\SalesOrder\SalesOrderItemDetail;
use App\Models\SalesReturn\CreditNotes;
use App\Models\SalesReturn\SaleReturn;
use App\Models\SalesReturn\SalesReturnDetails;
use App\Models\Stock;
use App\Services\PreferenceService;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    /**
     * Dashboard overview
     *
     * @return array
     */
    public function overview()
    {
        return [
            //'to_be_invoiced_quantity' => SalesOrder::toBeInvoicedQuantity(),
            'to_be_invoiced_quantity' => SalesOrder::toBeInvoicedOrdersQuantity(),
            //'to_be_packaged_quantity' => SalesOrder::toBePackagedQuantity(),
            'to_be_packaged_quantity' => SalesOrder::toBePackagedOrdersQuantity(),
            //'to_be_shipped_quantity' => SalesOrderItemDetail::toBeShippedQuantity(),
            'to_be_shipped_quantity' => SalesOrderItemDetail::toBeShippedOrdersQuantity(),
            //'to_be_delivered_quantity' => SalesOrderItemDetail::toBeDeliveredQuantity(),
            'to_be_delivered_quantity' => SalesOrderItemDetail::toBeDeliveredOrdersQuantity()
        ];
    }

    /**
     * Dashboard invoice
     *
     * @return array
     */
    public function invoice()
    {
        return [
            'overdue_invoice_quantity' => Invoice::overdueInvoiceQuantity(),
            'overdue_invoice_amount' => Invoice::overdueInvoiceAmount(),
            'overdue_invoice_percentage' => Invoice::overdueInvoicePercentage()
        ];
    }

    /**
     * Dashboard bill
     *
     * @return array
     */
    public function bill()
    {
        return [
            'overdue_bill_quantity' => Bill::overdueBillQuantity(),
            'overdue_bill_amount' => Bill::overdueBillAmount(),
            'overdue_bill_percentage' => Bill::overdueBillPercentage(),
        ];
    }

    /**
     * Dashboard inventory
     *
     * @return array
     */
    public function inventory()
    {
        return [
            'total_items' => Item::totalItems(),
            'total_active_items' => Item::totalActiveItems(),
            'total_low_stock_items' => Item::totalLowStockItems((new PreferenceService)->getStockPreference()->preferences),
            'total_quantity_in_hand' => Item::totalQuantityInHand(),
            'total_quantity_to_be_received' => PurchaseOrder::totalQuantityToBeReceived(),
        ];
    }

    /**
     * Dashboard top selling items
     *
     * @param string $dateRange
     * @param string $filter
     * @param string $data
     * @return mixed
     */
    public function topSellingItems($dateRange, $filter='quantity', $data)
    {
        $currency_symbol = Currency::where('id', request()->get('_current_organization')->base_currency_id)->first()['symbol'];
        $items = Invoice::select(
            'invoice_item_details.item_id',
            'items.name',
            'items.images',
            'items.sku',
            'items.sales_unit_price as price',
            DB::raw('item_id, SUM(quantity) as quantity_sold'),
            DB::raw('item_id, SUM(amount) as total_sale'),
            'items.unit',
            'items.reorder_level',
            'items.is_active'
        )
            ->whereNotIn('invoices.status',['draft','void'])
            ->leftJoin('invoice_item_details', 'invoices.id', '=', 'invoice_item_details.invoice_id')
            ->leftJoin('items', 'items.id', '=', 'invoice_item_details.item_id');

        $orgTimeZoneDate = convertTimeToUserZone(
            date('Y-m-d H:i:s'),
            request()->get('_current_organization')->time_zone,
            'Y-m-d 00:00:00'
        );
        //$timeZoneOffset = request()->get('_current_organization')->time_zone_offset;
        $timeZoneOffset = "+00:01";

        switch ($dateRange) {
            case 'today':
                $items->where(DB::raw("DATE(CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset'))"), '=',
                    date('Y-m-d', strtotime($orgTimeZoneDate)));
                break;
            case 'week':
                $items->where(DB::raw("CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'Monday this week')))
                    ->where(DB::raw("CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'Sunday this week')));
                break;
            case 'month':
                $items->where(DB::raw("CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'first day of this month')))
                    ->where(DB::raw("CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'last day of this month')));
                break;
            case 'six_months':
                $items->where(DB::raw("CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'first day of -6 month')))
                    ->where(DB::raw("CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'last day of -1 month')));
                break;
            case 'year':
                $items->where(DB::raw("YEAR(CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset'))"), '=',
                    date('Y', strtotime($orgTimeZoneDate)));
                break;
            case 'last_year':
                $items->where(DB::raw("YEAR(CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset'))"), '=',
                    date('Y',  strtotime($orgTimeZoneDate.'last year')));
                break;
            case 'thirty_days':
                $last_thirty_days = $this->getLastThirtyDaysDate($orgTimeZoneDate);
                $items->where(DB::raw("CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($last_thirty_days['starting_date'])))
                    ->where(DB::raw("CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($last_thirty_days['ending_date'])));
                break;
            case 'total':
                $starting_date = request()->_current_organization->created_at;
                $ending_date = date('Y-m-d 23:59:59');
                $items->where(DB::raw("CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($starting_date)))
                    ->where(DB::raw("CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($ending_date)));
                break;
            case 'custom':
                if(empty($data['starting_date']) && empty($data['ending_date'])){
                    abort(422, 'Date range for parameter custom is not valid');
                }
                $items->where(DB::raw("CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($data['starting_date'])))
                    ->where(DB::raw("CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($data['ending_date'])));
                break;
            default:
                abort(422, 'Date range parameter not valid');
        }


        $items = $items->where('invoices.organization_id', request()->_current_user->current_organization_id)
            ->where('invoice_item_details.organization_id', request()->_current_user->current_organization_id)
            ->where('invoice_item_details.deleted_at', null)
            ->groupBy('item_id')
            ->limit(10);
        if($filter == 'quantity') {
            $items = $items->orderBy('quantity_sold','desc');
        }else{
            $items = $items->orderBy('total_sale','desc');
        }
        $items = $items->get()
            ->each(function ($item) {
                $item['images'] = $item['images'] == null ? [] : json_decode($item['images']);
            });
        //$preference = Preference::where('type', 'stocktracking')->where('organization_id',request()->_current_user->current_organization_id)->first();
        /*if($preference) {
            $preference->preferences = json_decode($preference->preferences);
        }*/
        $preference = (new PreferenceService)->getStockPreference()->preferences;
        if(count($items) > 0){
            foreach ($items as $item){
                $item->price = formatNumber($item->price,'price');
                $item->total_sale = formatNumber($item->total_sale,'price');
                $item->quantity_sold = formatNumber($item->quantity_sold,'quantity');
                $activeItems = ($item->is_active == 1) ? '(Active)' : '(In-Active)';
                $item_stock = Stock::where(['item_id'=>$item->item_id,'organization_id'=>request()->_current_user->current_organization_id]);
                if(isset($preference) && $preference->physical == true){
                    $item_stock = $item_stock->sum('physical_quantity');
                }else{
                    $item_stock = $item_stock->sum('accounting_quantity');
                }
                if(isset($item) && $item_stock > 0 && $item_stock > $item->reorder_level){
                    $item->in_stock = 'Yes ' .$activeItems;
                }
                else if(isset($item) && $item_stock > 0 && $item_stock <= $item->reorder_level){
                    $item->in_stock = 'Low Stock ' .$activeItems;
                }else{
                    $item->in_stock = 'No ' .$activeItems;
                }
                if($item->images){
                    $item->images = ItemImages($item->images,$item->item_id,request()->_current_user->current_organization_id);
                }
                unset($item->reorder_level);
                unset($item->is_active);
            }
        }
        return ['currency' => $currency_symbol, 'items' => $items];
    }

    /**
     * Dashboard purchase order
     *
     * @param string $dateRange
     * @return array
     */
    public function purchaseOrder($dateRange)
    {
        $purchaseOrders = PurchaseOrder::where('purchase_orders.organization_id', request()->_current_user->current_organization_id);
        $purchaseOrdersDetails = PurchaseOrder::leftJoin('purchase_order_item_details', 'purchase_orders.id', '=', 'purchase_order_item_details.purchase_order_id')
            ->where('purchase_order_item_details.deleted_at', null)
            ->where('purchase_orders.organization_id', request()->_current_user->current_organization_id)
            ->where('purchase_order_item_details.organization_id', request()->_current_user->current_organization_id);

        $orgTimeZoneDate = convertTimeToUserZone(
            date('Y-m-d H:i:s'),
            request()->get('_current_organization')->time_zone,
            'Y-m-d 00:00:00'
        );
        //$timeZoneOffset = request()->get('_current_organization')->time_zone_offset;
        $timeZoneOffset = "+00:01";

        switch ($dateRange) {
            case 'today':
                $purchaseOrders->where(DB::raw("DATE(CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset'))"), '=',
                    date('Y-m-d', strtotime($orgTimeZoneDate)));

                $purchaseOrdersDetails->where(DB::raw("DATE(CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset'))"), '=',
                    date('Y-m-d', strtotime($orgTimeZoneDate)));
                break;
            case 'week':
                $purchaseOrders->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'last sunday')))
                    ->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'next saturday')));

                $purchaseOrdersDetails->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'last sunday')))
                    ->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'next saturday')));
                break;
            case 'month':
                $purchaseOrders->where(DB::raw("MONTH(CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset'))"), '=',
                    date('m', strtotime($orgTimeZoneDate)));

                $purchaseOrdersDetails->where(DB::raw("MONTH(CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset'))"), '=',
                    date('m', strtotime($orgTimeZoneDate)));
                break;
            case 'six_months':
                $purchaseOrders->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'first day of -6 month')))
                    ->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'last day of -1 month')));

                $purchaseOrdersDetails->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'first day of -6 month')))
                    ->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'last day of -1 month')));
                break;
            case 'thirty_days':
                $last_thirty_days = $this->getLastThirtyDaysDate($orgTimeZoneDate);
                $purchaseOrders->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($last_thirty_days['starting_date'])))
                    ->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($last_thirty_days['ending_date'])));

                $purchaseOrdersDetails->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($last_thirty_days['starting_date'])))
                    ->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($last_thirty_days['ending_date'])));
                break;
            case 'year':
                $purchaseOrders->where(DB::raw("YEAR(CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset'))"), '=',
                    date('Y', strtotime($orgTimeZoneDate)));

                $purchaseOrdersDetails->where(DB::raw("YEAR(CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset'))"), '=',
                    date('Y', strtotime($orgTimeZoneDate)));
                break;
            default:
                abort(422, 'Date range parameter not valid');
        }

        return [
            'currency_symbol' => Currency::where('id', request()->get('_current_organization')->base_currency_id)
                ->first()['symbol'],
            'items_ordered' => formatNumber((clone $purchaseOrdersDetails)->whereNotIn('status', ['draft', 'cancelled'])
                ->sum('purchase_order_item_details.quantity'), 'quantity'),
            'total_cost' => formatNumber((clone $purchaseOrders)->whereNotIn('status', ['draft', 'cancelled'])
                ->sum('purchase_orders.total'), 'price'),
            'recent_purchase_orders' => (clone $purchaseOrders)
                ->with([
                    'vendor' => function ($query) {
                        $query->select('id', 'display_name')->setEagerLoads([]);
                    }
                ])
                ->latest()
                ->limit(3)
                ->get([
                    'id', 'order_date', 'purchase_order_no', 'vendor_id', 'status'
                ])
        ];
    }

    /**
     * Dashboard sales order
     *
     * @param string $dateRange
     * @return array
     */
    public function salesOrder($dateRange)
    {
        $salesOrders = SalesOrder::where('organization_id', request()->_current_user->current_organization_id);
        $salesOrdersDetails = SalesOrder::select(DB::raw(
            'SUM(invoiced) as invoiced, SUM(packed) as packed, SUM(shipped) as shipped'
        ))
            ->leftJoin('sales_order_item_details', 'sales_orders.id', '=', 'sales_order_item_details.sales_order_id')
            ->where('sales_orders.organization_id', request()->_current_user->current_organization_id)
            ->where('sales_order_item_details.organization_id', request()->_current_user->current_organization_id)
            ->where('sales_order_item_details.deleted_at', null);

        $orgTimeZoneDate = convertTimeToUserZone(
            date('Y-m-d H:i:s'),
            request()->get('_current_organization')->time_zone,
            'Y-m-d 00:00:00'
        );
        //$timeZoneOffset = request()->get('_current_organization')->time_zone_offset;
        $timeZoneOffset = "+00:01";

        switch ($dateRange) {
            case 'today':
                $salesOrders->where(DB::raw("DATE(CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset'))"), '=',
                    date('Y-m-d', strtotime($orgTimeZoneDate)));

                $salesOrdersDetails->where(DB::raw("DATE(CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset'))"), '=',
                    date('Y-m-d', strtotime($orgTimeZoneDate)));
                break;
            case 'week':
                $salesOrders->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'last sunday')))
                    ->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'next saturday')));

                $salesOrdersDetails->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'last sunday')))
                    ->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'next saturday')));
                break;
            case 'month':
                $salesOrders->where(DB::raw("MONTH(CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset'))"), '=',
                    date('m', strtotime($orgTimeZoneDate)));

                $salesOrdersDetails->where(DB::raw("MONTH(CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset'))"), '=',
                    date('m', strtotime($orgTimeZoneDate)));
                break;
            case 'six_months':
                $salesOrders->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'first day of -6 month')))
                    ->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'last day of -1 month')));

                $salesOrdersDetails->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'first day of -6 month')))
                    ->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'last day of -1 month')));
                break;
            case 'thirty_days':
                $last_thirty_days = $this->getLastThirtyDaysDate($orgTimeZoneDate);
                $salesOrders->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($last_thirty_days['starting_date'])))
                    ->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($last_thirty_days['ending_date'])));

                $salesOrdersDetails->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($last_thirty_days['starting_date'])))
                    ->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($last_thirty_days['ending_date'])));
                break;
            case 'year':
                $salesOrders->where(DB::raw("YEAR(CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset'))"), '=',
                    date('Y', strtotime($orgTimeZoneDate)));

                $salesOrdersDetails->where(DB::raw("YEAR(CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset'))"), '=',
                    date('Y', strtotime($orgTimeZoneDate)));
                break;
            default:
                abort(422, 'Date range parameter not valid');
        }

        $salesOrdersDetails = $salesOrdersDetails->first();

        return [
            'draft' => (clone $salesOrders)->where('status', 'draft')->count(),
            'confirmed' => (clone $salesOrders)->where('status', 'confirmed')->count(),
            'packed' => formatNumber($salesOrdersDetails->packed, 'quantity'),
            'shipped' => formatNumber($salesOrdersDetails->shipped, 'quantity'),
            'invoiced' => formatNumber($salesOrdersDetails->invoiced, 'quantity'),
            'recent_sales_orders' => (clone $salesOrders)->with([
                'contact' => function ($query) {
                    $query->select('id', 'display_name')->setEagerLoads([]);
                }
            ])
                ->latest()
                ->limit(3)
                ->get([
                    'id', 'order_date', 'sales_order_no', 'customer_id', 'status'
                ])
        ];
    }

    /**
     * Sales order summary
     *
     * @param string $dateRange
     * @param string $data
     * @return array
     */
    public function estimatesSummary($dateRange,$data)
    {
        $currency = Currency::where('id', request()->get('_current_organization')->base_currency_id)->first()['symbol'];
        $orgTimeZoneDate = convertTimeToUserZone(
            date('Y-m-d H:i:s'),
            request()->get('_current_organization')->time_zone,
            'Y-m-d 00:00:00'
        );
        //$timeZoneOffset = request()->get('_current_organization')->time_zone_offset;
        $timeZoneOffset = "+00:01";
        $monthDays = $creditNotesDetails = [];
        $totalEstimate = 0;
        $dateStart = $dateEnd = null;
        switch ($dateRange) {
            case 'today':
                $date = date('Y-m-d', strtotime($orgTimeZoneDate));
                $monthDays = [];
                $days = date('d M', strtotime($date));
                // chart data for sales order
                $monthDays['estimate'][$days] = formatNumber(Estimates::where('organization_id', request()->_current_user->current_organization_id)
                    ->whereNotIn('status',['draft','void'])
                    ->where(DB::raw("DATE(CONVERT_TZ(estimate_date, '+00:00', '$timeZoneOffset'))"), '=',
                        date('Y-m-d', strtotime($date)))
                    ->sum('total'), 'price');
                $totalEstimate += $monthDays['estimate'][$days];
                // credit notes chart data
                $creditNotes = CreditNotes::where('organization_id', request()->_current_user->current_organization_id)
                    ->whereNotIn('status',['draft','void'])
                    ->where(DB::raw("DATE(CONVERT_TZ(credit_note_date, '+00:00', '$timeZoneOffset'))"), '=',
                        date('Y-m-d', strtotime($date)))->get();
                $monthDays['credit_notes'][$days] = $this->countCreditNotesSum($creditNotes,$currency);
                $dateStart = $date.' 00:00:00';
                $dateEnd = $date.' 23:59:59';
                break;
            case 'week':
                $monthDays = [];
                $dateStart = date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'Monday this week'));
                //$totalDays = (int)date('d', strtotime($orgTimeZoneDate . 'Sunday this week'));
                $dateEnd = date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'Sunday this week'));
                //dd($dateStart,$dateEnd);
                for ($i = 0; $i < 7; $i++) {
                    $days = date('d M', strtotime('+' . $i . ' day', strtotime($dateStart)));
                    // chart data for sales order
                    $monthDays['estimate'][$days] = formatNumber(Estimates::where('organization_id', request()->_current_user->current_organization_id)
                        ->whereNotIn('status',['draft','void'])
                        ->where(DB::raw("DATE(CONVERT_TZ(estimate_date, '+00:00', '$timeZoneOffset'))"), '=',
                            date('Y-m-d', strtotime('+' . $i . ' day', strtotime($dateStart))))
                        ->sum('total'), 'price');
                    $totalEstimate += $monthDays['estimate'][$days];
                    // credit notes chart data
                    $creditNotes = CreditNotes::where('organization_id', request()->_current_user->current_organization_id)
                        ->whereNotIn('status',['draft','void'])
                        ->where(DB::raw("DATE(CONVERT_TZ(credit_note_date, '+00:00', '$timeZoneOffset'))"), '=',
                            date('Y-m-d', strtotime('+' . $i . ' day', strtotime($dateStart))))->get();
                    $monthDays['credit_notes'][$days] = $this->countCreditNotesSum($creditNotes,$currency);
                }
                break;
            case 'month':
                $monthDays = [];
                $dateStart = date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'first day of this month'));
                $totalDays = (int)date('d', strtotime($orgTimeZoneDate . 'last day of this month'));
                $dateEnd = date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'last day of this month'));
                for ($i = 0; $i < $totalDays; $i++) {
                    $days = date('d M', strtotime('+' . $i . ' day', strtotime($dateStart)));
                    // chart data for sales order
                    $monthDays['estimate'][$days] = formatNumber(Estimates::where('organization_id', request()->_current_user->current_organization_id)
                        ->whereNotIn('status',['draft','void'])
                        ->where(DB::raw("DATE(CONVERT_TZ(estimate_date, '+00:00', '$timeZoneOffset'))"), '=',
                            date('Y-m-d', strtotime('+' . $i . ' day', strtotime($dateStart))))
                        ->sum('total'), 'price');
                    $totalEstimate += $monthDays['estimate'][$days];
                    // credit notes chart data
                    $creditNotes = CreditNotes::where('organization_id', request()->_current_user->current_organization_id)
                        ->whereNotIn('status',['draft','void'])
                        ->where(DB::raw("DATE(CONVERT_TZ(credit_note_date, '+00:00', '$timeZoneOffset'))"), '=',
                            date('Y-m-d', strtotime('+' . $i . ' day', strtotime($dateStart))))->get();
                    $monthDays['credit_notes'][$days] = $this->countCreditNotesSum($creditNotes,$currency);
                }
                break;
            case 'six_months':
                $monthDays = [];
                $dateStart = date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'first day of -6 month'));
                $dateEnd = date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'last day of -1 month'));
                // this method not include ending date, we need to include ending date, we will add +1 in the result
                //$totalDays = (new \DateTime($dateStart))->diff(new \DateTime($dateEnd))->days+1;
                for ($i = 0; $i < 6; $i++) {
                    //$days = date('d M', strtotime('+' . $i . ' day', strtotime($dateStart)));
                    $days = date('M y', strtotime('+' . $i . ' month', strtotime($dateStart)));
                    // chart data for sales order
                    $monthDays['estimate'][$days] = formatNumber(Estimates::where('organization_id', request()->_current_user->current_organization_id)
                        ->whereNotIn('status',['draft','void'])
                        ->where(DB::raw("MONTH(CONVERT_TZ(estimate_date, '+00:00', '$timeZoneOffset'))"), '=',
                            date('m', strtotime('+' . $i . ' month', strtotime($dateStart))))
                        ->where(DB::raw("YEAR(CONVERT_TZ(estimate_date, '+00:00', '$timeZoneOffset'))"), '=',
                            date('Y', strtotime('+' . $i . ' month', strtotime($dateStart))))
                        ->sum('total'), 'price');
                    $totalEstimate += $monthDays['estimate'][$days];
                    // credit notes chart data
                    $creditNotes = CreditNotes::where('organization_id', request()->_current_user->current_organization_id)
                        ->whereNotIn('status',['draft','void'])
                        ->where(DB::raw("MONTH(CONVERT_TZ(credit_note_date, '+00:00', '$timeZoneOffset'))"), '=',
                            date('m', strtotime('+' . $i . ' month', strtotime($dateStart))))
                        ->where(DB::raw("YEAR(CONVERT_TZ(credit_note_date, '+00:00', '$timeZoneOffset'))"), '=',
                            date('Y', strtotime('+' . $i . ' month', strtotime($dateStart))))->get();
                    $monthDays['credit_notes'][$days] = $this->countCreditNotesSum($creditNotes,$currency);
                }
                break;
            case 'year':
                $monthDays = [];
                $dateStart = date('Y-01-01 00:00:00');
                $dateEnd = date('Y-12-31 23:59:59');
                // this method not include ending date, we need to include ending date, we will add +1 in the result
                //$totalDays = (new \DateTime($dateStart))->diff(new \DateTime($dateEnd))->days+1;
                //dd($dateStart,$dateEnd,$totalDays);
                for ($i = 0; $i <= 11; $i++) {
                    //$days = date('d M', strtotime('+' . $i . ' day', strtotime($dateStart)));
                    $days = date('M y', strtotime('+' . $i . ' month', strtotime($dateStart)));
                    // chart data for sales order
                    $monthDays['estimate'][$days] = formatNumber(Estimates::where('organization_id', request()->_current_user->current_organization_id)
                        ->whereNotIn('status',['draft','void'])
                        ->where(DB::raw("MONTH(CONVERT_TZ(estimate_date, '+00:00', '$timeZoneOffset'))"), '=',
                            date('m', strtotime('+' . $i . ' month', strtotime($dateStart))))
                        ->where(DB::raw("YEAR(CONVERT_TZ(estimate_date, '+00:00', '$timeZoneOffset'))"), '=',
                            date('Y', strtotime('+' . $i . ' month', strtotime($dateStart))))
                        ->sum('total'), 'price');
                    $totalEstimate += $monthDays['estimate'][$days];
                    // credit notes chart data
                    $creditNotes = CreditNotes::where('organization_id', request()->_current_user->current_organization_id)
                        ->whereNotIn('status',['draft','void'])
                    ->where(DB::raw("MONTH(CONVERT_TZ(credit_note_date, '+00:00', '$timeZoneOffset'))"), '=',
                        date('m', strtotime('+' . $i . ' month', strtotime($dateStart))))
                        ->where(DB::raw("YEAR(CONVERT_TZ(credit_note_date, '+00:00', '$timeZoneOffset'))"), '=',
                            date('Y', strtotime('+' . $i . ' month', strtotime($dateStart))))->get();
                    $monthDays['credit_notes'][$days] = $this->countCreditNotesSum($creditNotes,$currency);
                }
                break;
            case 'last_year':
                $monthDays = [];
                $dateStart = date('Y-m-d 00:00:00', strtotime(date('Y-01-01').'last year'));
                $dateEnd = date('Y-m-d 23:59:59', strtotime(date('Y-12-31').'last year'));
                // this method not include ending date, we need to include ending date, we will add +1 in the result
                //$totalDays = (new \DateTime($dateStart))->diff(new \DateTime($dateEnd))->days+1;
                //dd($dateStart,$dateEnd,$totalDays);
                for ($i = 0; $i <= 11; $i++) {
                    //$days = date('d M', strtotime('+' . $i . ' day', strtotime($dateStart)));
                    $days = date('M y', strtotime('+' . $i . ' month', strtotime($dateStart)));
                    // chart data for sales order
                    $monthDays['estimate'][$days] = formatNumber(Estimates::where('organization_id', request()->_current_user->current_organization_id)
                        ->whereNotIn('status',['draft','void'])
                        ->where(DB::raw("MONTH(CONVERT_TZ(estimate_date, '+00:00', '$timeZoneOffset'))"), '=',
                            date('m', strtotime('+' . $i . ' month', strtotime($dateStart))))
                        ->where(DB::raw("YEAR(CONVERT_TZ(estimate_date, '+00:00', '$timeZoneOffset'))"), '=',
                            date('Y', strtotime('+' . $i . ' month', strtotime($dateStart))))
                        ->sum('total'), 'price');
                    $totalEstimate += $monthDays['estimate'][$days];
                    // credit notes chart data
                    $creditNotes = CreditNotes::where('organization_id', request()->_current_user->current_organization_id)
                        ->whereNotIn('status',['draft','void'])
                        ->where(DB::raw("MONTH(CONVERT_TZ(credit_note_date, '+00:00', '$timeZoneOffset'))"), '=',
                            date('m', strtotime('+' . $i . ' month', strtotime($dateStart))))
                        ->where(DB::raw("YEAR(CONVERT_TZ(credit_note_date, '+00:00', '$timeZoneOffset'))"), '=',
                            date('Y', strtotime('+' . $i . ' month', strtotime($dateStart))))->get();
                    $monthDays['credit_notes'][$days] = $this->countCreditNotesSum($creditNotes,$currency);
                }
                break;
            case 'thirty_days':
                $last_thirty_days = $this->getLastThirtyDaysDate($orgTimeZoneDate);
                $start_date = \Carbon\Carbon::parse($last_thirty_days['starting_date']);
                $end_date = \Carbon\Carbon::parse($last_thirty_days['ending_date']);
                $period = \Carbon\CarbonPeriod::create($start_date, $end_date);
                $allDates = [];
                foreach ($period as $date) {
                    $allDates[] = $date->format('Y-m-d');
                }
                $monthDays = [];
                foreach ($allDates as $key => $date) {
                    $days = date('d M', strtotime($date));
                    // chart data for sales order
                    $monthDays['estimate'][$days] = formatNumber(Estimates::where('organization_id', request()->_current_user->current_organization_id)
                        ->whereNotIn('status',['draft','void'])
                        ->where(DB::raw("DATE(CONVERT_TZ(estimate_date, '+00:00', '$timeZoneOffset'))"), '=',
                            date('Y-m-d', strtotime($date)))
                        ->sum('total'), 'price');
                    $totalEstimate += $monthDays['estimate'][$days];
                    // credit notes chart data
                    $creditNotes = CreditNotes::where('organization_id', request()->_current_user->current_organization_id)
                        ->whereNotIn('status',['draft','void'])
                        ->where(DB::raw("DATE(CONVERT_TZ(credit_note_date, '+00:00', '$timeZoneOffset'))"), '=',
                            date('Y-m-d', strtotime($date)))->get();
                    $monthDays['credit_notes'][$days] = $this->countCreditNotesSum($creditNotes,$currency);
                }
                $dateStart = $last_thirty_days['starting_date'];
                $dateEnd = $last_thirty_days['ending_date'];
                break;
            case 'total':
                $starting_date = request()->_current_organization->created_at;
                $ending_date = date('Y-m-d 23:59:59');
                $start_date = \Carbon\Carbon::parse($starting_date);
                $end_date = \Carbon\Carbon::parse($ending_date);
                $period = \Carbon\CarbonPeriod::create($start_date, $end_date);
                $allDates = [];
                foreach ($period as $date) {
                    $allDates[] = $date->format('Y-m-d');
                }
                $monthDays = [];
                foreach ($allDates as $key => $date) {
                    $days = date('d M y', strtotime($date));
                    // chart data for sales order
                    $monthDays['estimate'][$days] = formatNumber(Estimates::where('organization_id', request()->_current_user->current_organization_id)
                        ->whereNotIn('status',['draft','void'])
                        ->where(DB::raw("DATE(CONVERT_TZ(estimate_date, '+00:00', '$timeZoneOffset'))"), '=',
                            date('Y-m-d', strtotime($date)))
                        ->sum('total'), 'price');
                    $totalEstimate += $monthDays['estimate'][$days];
                    // credit notes chart data
                    $creditNotes = CreditNotes::where('organization_id', request()->_current_user->current_organization_id)
                        ->whereNotIn('status',['draft','void'])
                        ->where(DB::raw("DATE(CONVERT_TZ(credit_note_date, '+00:00', '$timeZoneOffset'))"), '=',
                            date('Y-m-d', strtotime($date)))->get();
                    $monthDays['credit_notes'][$days] = $this->countCreditNotesSum($creditNotes,$currency);
                }
                $dateStart = $starting_date;
                $dateEnd = $ending_date;
                break;
            case 'custom':
                if(empty($data['starting_date']) && empty($data['ending_date'])){
                    abort(422, 'Date range for parameter custom is not valid');
                }
                $start_date = \Carbon\Carbon::parse($data['starting_date']);
                $end_date = \Carbon\Carbon::parse($data['ending_date']);
                $period = \Carbon\CarbonPeriod::create($start_date, $end_date);
                $allDates = [];
                foreach ($period as $date) {
                    $allDates[] = $date->format('Y-m-d');
                }
                $monthDays = [];
                foreach ($allDates as $key => $date) {
                    $days = date('d M', strtotime($date));
                    // chart data for sales order
                    $monthDays['estimate'][$days] = formatNumber(Estimates::where('organization_id', request()->_current_user->current_organization_id)
                        ->whereNotIn('status',['draft','void'])
                        ->where(DB::raw("DATE(CONVERT_TZ(estimate_date, '+00:00', '$timeZoneOffset'))"), '=',
                            date('Y-m-d', strtotime($date)))
                        ->sum('total'), 'price');
                    $totalEstimate += $monthDays['estimate'][$days];
                    // credit notes chart data
                    $creditNotes = CreditNotes::where('organization_id', request()->_current_user->current_organization_id)
                        ->whereNotIn('status',['draft','void'])
                        ->where(DB::raw("DATE(CONVERT_TZ(credit_note_date, '+00:00', '$timeZoneOffset'))"), '=',
                            date('Y-m-d', strtotime($date)))->get();
                    $monthDays['credit_notes'][$days] = $this->countCreditNotesSum($creditNotes,$currency);
                }
                $dateStart = $data['starting_date'];
                $dateEnd = $data['ending_date'];
                break;
        }
        // $sales_return_details = $this->salesReturnDetails($dateStart,$dateEnd,$timeZoneOffset,$currency);
        $creditNotesDetails = $this->creditNotesDetails($dateStart,$dateEnd,$timeZoneOffset,$currency);
        return [
            'currency' => $currency,
            'total_estimates' => formatNumber($totalEstimate,'price'),
            // 'no_of_order_returned' => formatNumber($totalSalesReturnOrders,'quantity'),
            // 'total_sales_amount' => formatNumber(($totalEstimate - $sales_return_details['sales_return_total']),'price'),
            'credit_notes' => $creditNotesDetails,
            // 'sales_return_details' => $sales_return_details,
            'chart_data' => $monthDays,
            'start_date'=> $dateStart,
            'end_date'=> $dateEnd,
        ];
    }

    public function salesReturnDetails($start_date,$end_date,$timeZoneOffset,$symbol){
        $salesReturn = SaleReturn::where('organization_id', request()->_current_user->current_organization_id)
            ->with(['salesReturnDetails','salesOrder'])
            ->whereNotIn('sales_return_status',['draft','void'])
            ->where("sales_return_date", '>=', date('Y-m-d 00:00:00', strtotime($start_date)))
            ->where("sales_return_date", '<=', date('Y-m-d 23:59:59', strtotime($end_date )))->get();
        return [
            'sales_return_orders' => formatNumber(count($salesReturn),'quantity'),
            'sales_return_total' => $this->getTotalSalesReturn($salesReturn),
        ];
    }

    public function getTotalSalesReturn($salesReturn){
        $totalDayReturn = 0;
        if(count($salesReturn) > 0){
            foreach($salesReturn as $return){
                foreach($return->salesReturnDetails as $returnDetails){
                    //echo $returnDetails->item_id ."\r\n";
                    foreach ($return->salesOrder->salesOrderDetails as $orderDetails){
                        //echo $returnDetails->item_id .' ------------ '.$orderDetails->item_id."\r\n";
                        if($orderDetails->item_id == $returnDetails->item_id){
                            //echo 'here '. $orderDetails->id . ' --------- '. $returnDetails->id."\r\n";
                            //echo 'rate ' . $orderDetails->rate . ' --- quantity '. $returnDetails->quantity . ' --- '.
                                //$orderDetails->rate * $returnDetails->quantity."\r\n";
                            $totalDayReturn += $orderDetails->rate * $returnDetails->quantity;
                        }
                        else{
                            continue;
                        }
                    }
                }
            }
        }
        return formatNumber($totalDayReturn,'price');
    }

    public function creditNotesDetails($start_date,$end_date,$timeZoneOffset,$symbol){
        //$totalCredits = 0;
        $creditNotes = CreditNotes::where('organization_id', request()->_current_user->current_organization_id)
            ->whereNotIn('status',['draft','void'])
            //->where(DB::raw("CONVERT_TZ(credit_note_date, '+00:00', '$timeZoneOffset')"), '>=',
            ->where("credit_note_date", '>=', date('Y-m-d 00:00:00', strtotime($start_date)))
           // ->where(DB::raw("CONVERT_TZ(credit_note_date, '+00:00', '$timeZoneOffset')"), '<=',
            ->where("credit_note_date", '<=', date('Y-m-d 23:59:59', strtotime($end_date )))->get();
        /*foreach ($creditNotes as $creditNote){
          echo $creditNote->id;
          echo "<br>";
        }
        dd("exit");*/
        $totalCredits = $this->countCreditNotesSum($creditNotes,$symbol);
        return ['credit_notes_issued' => formatNumber(count($creditNotes),'quantity'), 'total_amount' => formatNumber($totalCredits, 'price')];
    }

    public function countCreditNotesSum($creditNotes,$symbol){
        $totalCredits = 0;
        if(count($creditNotes) > 0){
            foreach ($creditNotes as $cr){
                //$data = explode($symbol, $cr->total_credit);
                //$totalCredits+= (double)$data[1];
                $data = $cr->issued_credits;
                $totalCredits+= (double)$data;
            }
        }
        return $totalCredits;
    }

    /**
     * Dashboard sales order information
     *
     * @param string $dateRange
     * @param string $data
     * @return array
     */
    public function salesOrderInformation($dateRange,$data)
    {
        $salesOrders = SalesOrder::where('organization_id', request()->_current_user->current_organization_id)->with(['saleReturn']);
        $orgTimeZoneDate = convertTimeToUserZone(
            date('Y-m-d H:i:s'),
            request()->get('_current_organization')->time_zone,
            'Y-m-d 00:00:00'
        );
        //$timeZoneOffset = request()->get('_current_organization')->time_zone_offset;
        $timeZoneOffset = "+00:01";
        $filterStartDate = $filterEndDate = null;
        switch ($dateRange) {
            case 'today':
                $salesOrders->where(DB::raw("DATE(CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset'))"), '=',
                    date('Y-m-d', strtotime($orgTimeZoneDate)));
                $filterStartDate = date('Y-m-d', strtotime($orgTimeZoneDate)) . ' 00:00:00';
                $filterEndDate = date('Y-m-d', strtotime($orgTimeZoneDate)) . ' 23:59:59';
                break;
            case 'week':
                $salesOrders->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'Monday this week')))
                    ->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'Sunday this week')));
                $filterStartDate = date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'Monday this week'));
                $filterEndDate = date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'Sunday this week'));
                break;
            case 'month':
                $salesOrders->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'first day of this month')))
                    ->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'last day of this month')));
                $filterStartDate = date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'first day of this month'));
                $filterEndDate = date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'last day of this month'));
                break;
            case 'six_months':
                $salesOrders->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'first day of -6 month')))
                    ->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'last day of -1 month')));
                $filterStartDate = date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'first day of -6 month'));
                $filterEndDate = date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'last day of -1 month'));
                break;
            case 'year':
                $salesOrders->where(DB::raw("YEAR(CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset'))"), '=',
                    date('Y', strtotime($orgTimeZoneDate)));
                $filterStartDate = date('Y-m-d 00:00:00', strtotime(date('Y-01-01')));
                $filterEndDate = date('Y-m-d 23:59:59', strtotime(date('Y-12-31')));
                break;
            case 'last_year':
                $salesOrders->where(DB::raw("YEAR(CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset'))"), '=',
                    date('Y', strtotime($orgTimeZoneDate.'last year')));
                $filterStartDate = date('Y-m-d 00:00:00', strtotime(date('Y-01-01').'last year'));
                $filterEndDate = date('Y-m-d 23:59:59', strtotime(date('Y-12-31').'last year'));
                break;
            case 'thirty_days':
                $last_thirty_days = $this->getLastThirtyDaysDate($orgTimeZoneDate);
                $salesOrders->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '>=',
                        date('Y-m-d 00:00:00', strtotime($last_thirty_days['starting_date'])))
                    ->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($last_thirty_days['ending_date'])));
                $filterStartDate = date('Y-m-d 00:00:00', strtotime($last_thirty_days['starting_date']));
                $filterEndDate = date('Y-m-d 23:59:59', strtotime($last_thirty_days['ending_date']));
                break;
            case 'total':
                $starting_date = request()->_current_organization->created_at;
                $ending_date = date('Y-m-d 23:59:59');
                $salesOrders->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($starting_date)))
                    ->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($ending_date)));
                $filterStartDate = date('Y-m-d 00:00:00', strtotime($starting_date));
                $filterEndDate = date('Y-m-d 23:59:59', strtotime($ending_date));
                break;
            case 'custom':
                if(empty($data['starting_date']) && empty($data['ending_date'])){
                    abort(422, 'Date range for parameter custom is not valid');
                }
                $salesOrders->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($data['starting_date'])))
                    ->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($data['ending_date'])));
                $filterStartDate = date('Y-m-d 00:00:00', strtotime($data['starting_date']));
                $filterEndDate = date('Y-m-d 23:59:59', strtotime($data['ending_date']));
                break;
            default:
                abort(422, 'Date range parameter not valid');
        }
        $salesOrders = $salesOrders->get();
        $closed = $void = $draft = $confirmed = $required_invoices = $total_invoices = 0;
        foreach($salesOrders as $salesOrder){
            //echo $salesOrder->status. ' ------------- '. $salesOrder->order_date . "\r\n";
            switch ($salesOrder->status) {
                case 'closed':
                    $closed++;
                    break;
                /*case 'void':
                    $void++;
                    break;*/
                case 'confirmed':
                    $confirmed++;
                    break;
                case 'draft':
                    $draft++;
                    break;
                default:
                    //$draft++;
                    break;
            }
            if(($salesOrder->status == 'confirmed' || $salesOrder->status == 'closed' || $salesOrder->status == 'onhold') &&
                ($salesOrder->invoice_status == 'partially invoiced' || $salesOrder->invoice_status == null)){
                $required_invoices++;
            }
            if(($salesOrder->status == 'confirmed' || $salesOrder->status == 'closed' || $salesOrder->status == 'onhold') &&
                $salesOrder->invoice_status == 'invoiced'){
                $total_invoices++;
            }
        }
        $sales_order_found = ($draft == 0 && $confirmed == 0 && $closed == 0) ? false : true;
        $chart_data = [
            'draft' => $draft,
            'confirmed' => $confirmed,
            'closed' => $closed,
            //'void' => $void,
        ];
        return [
            'chart_data' => $chart_data,
            'required' => $required_invoices,
            'invoiced' => $total_invoices,
            'found_data' => $sales_order_found,
            'start_date'=> $filterStartDate,
            'end_date'=> $filterEndDate,
        ];
    }

    /**
     * Dashboard sales order information
     *
     * @param string $dateRange
     * @param string $data
     * @return array
     */
    public function estimatesOrderInformation($dateRange,$data)
    {
        $estimatesOrders = Estimates::where('organization_id', request()->_current_user->current_organization_id)->with(['contact']);
        $orgTimeZoneDate = convertTimeToUserZone(
            date('Y-m-d H:i:s'),
            request()->get('_current_organization')->time_zone,
            'Y-m-d 00:00:00'
        );
        //$timeZoneOffset = request()->get('_current_organization')->time_zone_offset;
        $timeZoneOffset = "+00:01";
        $filterStartDate = $filterEndDate = null;
        switch ($dateRange) {
            case 'today':
                $estimatesOrders->where(DB::raw("DATE(CONVERT_TZ(estimate_date, '+00:00', '$timeZoneOffset'))"), '=',
                    date('Y-m-d', strtotime($orgTimeZoneDate)));
                $filterStartDate = date('Y-m-d', strtotime($orgTimeZoneDate)) . ' 00:00:00';
                $filterEndDate = date('Y-m-d', strtotime($orgTimeZoneDate)) . ' 23:59:59';
                break;
            case 'week':
                $estimatesOrders->where(DB::raw("CONVERT_TZ(estimate_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'Monday this week')))
                    ->where(DB::raw("CONVERT_TZ(estimate_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'Sunday this week')));
                $filterStartDate = date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'Monday this week'));
                $filterEndDate = date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'Sunday this week'));
                break;
            case 'month':
                $estimatesOrders->where(DB::raw("CONVERT_TZ(estimate_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'first day of this month')))
                    ->where(DB::raw("CONVERT_TZ(estimate_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'last day of this month')));
                $filterStartDate = date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'first day of this month'));
                $filterEndDate = date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'last day of this month'));
                break;
            case 'six_months':
                $estimatesOrders->where(DB::raw("CONVERT_TZ(estimate_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'first day of -6 month')))
                    ->where(DB::raw("CONVERT_TZ(estimate_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'last day of -1 month')));
                $filterStartDate = date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'first day of -6 month'));
                $filterEndDate = date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'last day of -1 month'));
                break;
            case 'year':
                $estimatesOrders->where(DB::raw("YEAR(CONVERT_TZ(estimate_date, '+00:00', '$timeZoneOffset'))"), '=',
                    date('Y', strtotime($orgTimeZoneDate)));
                $filterStartDate = date('Y-m-d 00:00:00', strtotime(date('Y-01-01')));
                $filterEndDate = date('Y-m-d 23:59:59', strtotime(date('Y-12-31')));
                break;
            case 'last_year':
                $estimatesOrders->where(DB::raw("YEAR(CONVERT_TZ(estimate_date, '+00:00', '$timeZoneOffset'))"), '=',
                    date('Y', strtotime($orgTimeZoneDate.'last year')));
                $filterStartDate = date('Y-m-d 00:00:00', strtotime(date('Y-01-01').'last year'));
                $filterEndDate = date('Y-m-d 23:59:59', strtotime(date('Y-12-31').'last year'));
                break;
            case 'thirty_days':
                $last_thirty_days = $this->getLastThirtyDaysDate($orgTimeZoneDate);
                $estimatesOrders->where(DB::raw("CONVERT_TZ(estimate_date, '+00:00', '$timeZoneOffset')"), '>=',
                        date('Y-m-d 00:00:00', strtotime($last_thirty_days['starting_date'])))
                    ->where(DB::raw("CONVERT_TZ(estimate_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($last_thirty_days['ending_date'])));
                $filterStartDate = date('Y-m-d 00:00:00', strtotime($last_thirty_days['starting_date']));
                $filterEndDate = date('Y-m-d 23:59:59', strtotime($last_thirty_days['ending_date']));
                break;
            case 'total':
                $starting_date = request()->_current_organization->created_at;
                $ending_date = date('Y-m-d 23:59:59');
                $estimatesOrders->where(DB::raw("CONVERT_TZ(estimate_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($starting_date)))
                    ->where(DB::raw("CONVERT_TZ(estimate_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($ending_date)));
                $filterStartDate = date('Y-m-d 00:00:00', strtotime($starting_date));
                $filterEndDate = date('Y-m-d 23:59:59', strtotime($ending_date));
                break;
            case 'custom':
                if(empty($data['starting_date']) && empty($data['ending_date'])){
                    abort(422, 'Date range for parameter custom is not valid');
                }
                $estimatesOrders->where(DB::raw("CONVERT_TZ(estimate_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($data['starting_date'])))
                    ->where(DB::raw("CONVERT_TZ(estimate_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($data['ending_date'])));
                $filterStartDate = date('Y-m-d 00:00:00', strtotime($data['starting_date']));
                $filterEndDate = date('Y-m-d 23:59:59', strtotime($data['ending_date']));
                break;
            default:
                abort(422, 'Date range parameter not valid');
        }
        $estimatesOrders = $estimatesOrders->get();
        $draft = $closed = $accepted = $rejected = $sent = $expired = $pending = $re_sent = $required_invoices = $total_invoices = 0;
        foreach($estimatesOrders as $estimatesOrder){
            //echo $estimatesOrder->status. ' ------------- '. $estimatesOrder->estimate_date . "\r\n";
            switch ($estimatesOrder->status) {
                case 'draft':
                    $draft++;
                    break;
                case 'closed':
                    $closed++;
                    break;
                case 'accepted':
                    $accepted++;
                    break;
                case 'rejected':
                    $rejected++;
                    break;
                case 'sent':
                    $sent++;
                    break;
                case 'expired':
                    $expired++;
                    break;
                case 'pending':
                    $pending++;
                    break;
                case 're_sent':
                    $re_sent++;
                    break;
                case 'required_invoices':
                    $required_invoices++;
                    break;
                case 'total_invoices':
                    $total_invoices++;
                    break;
                default:
                    //$draft++;
                    break;
            }
            if($estimatesOrder->status == 'accepted' && $estimatesOrder->status != null){
                $required_invoices++;
            }
            if($estimatesOrder->status == 'closed' && $estimatesOrder->status != null){
                $total_invoices++;
            }
        }
        $sales_order_found = ($draft == 0 && $pending == 0 && $closed == 0 && $accepted == 0 && $sent == 0) ? false : true;
        $chart_data = [
            ['name' => 'draft', 'value' => $draft],
            ['name' => 'accepted', 'value' => $accepted],
            ['name' => 'pending', 'value' => $pending],
            ['name' => 'closed', 'value' => $closed],
            ['name' => 'sent', 'value' => $sent]
            //'void' => $void,
        ];
        return [
            'chart_data' => $chart_data,
            'required' => $required_invoices,
            'invoiced' => $total_invoices,
            'found_data' => $sales_order_found,
            'start_date'=> $filterStartDate,
            'end_date'=> $filterEndDate,
        ];
    }

    /**
     * Dashboard package information
     *
     * @param string $dateRange
     * @param string $data
     * @return array
     */
    public function packageInformation($dateRange, $data)
    {
        $orgId = request()->_current_user->current_organization_id;
        $salesOrders = SalesOrder::where('organization_id', request()->_current_user->current_organization_id)
        ->whereHas('salesOrderDetails', function ($query) use($orgId) {
            return $query->where('dropshipped', 0)->whereRaw('quantity > packed');
        });
        $packages = Package::where('organization_id', request()->_current_user->current_organization_id);
        $orgTimeZoneDate = convertTimeToUserZone(
            date('Y-m-d H:i:s'),
            request()->get('_current_organization')->time_zone,
            'Y-m-d 00:00:00'
        );
        //$timeZoneOffset = request()->get('_current_organization')->time_zone_offset;
        $timeZoneOffset = "+00:01";
        $filterStartDate = $filterEndDate = null;
        switch ($dateRange) {
            case 'today':
                $salesOrders->where(DB::raw("DATE(CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset'))"), '=',
                    date('Y-m-d', strtotime($orgTimeZoneDate)));
                $packages->where(DB::raw("DATE(CONVERT_TZ(package_date, '+00:00', '$timeZoneOffset'))"), '=',
                    date('Y-m-d', strtotime($orgTimeZoneDate)));
                $filterStartDate = date('Y-m-d', strtotime($orgTimeZoneDate)) . ' 00:00:00';
                $filterEndDate = date('Y-m-d', strtotime($orgTimeZoneDate)) . ' 23:59:59';
                break;
            case 'week':
                $salesOrders->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'Monday this week')))
                    ->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'Sunday this week')));
                $packages->where(DB::raw("CONVERT_TZ(package_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'Monday this week')))
                    ->where(DB::raw("CONVERT_TZ(package_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'Sunday this week')));
                $filterStartDate = date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'Monday this week'));
                $filterEndDate = date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'Sunday this week'));
                break;
            case 'month':
                $salesOrders->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'first day of this month')))
                    ->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'last day of this month')));
                $packages->where(DB::raw("CONVERT_TZ(package_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'first day of this month')))
                    ->where(DB::raw("CONVERT_TZ(package_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'last day of this month')));
                $filterStartDate = date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'first day of this month'));
                $filterEndDate = date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'last day of this month'));
                break;
            case 'six_months':
                $salesOrders->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'first day of -6 month')))
                    ->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'last day of -1 month')));
                $packages->where(DB::raw("CONVERT_TZ(package_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'first day of -6 month')))
                    ->where(DB::raw("CONVERT_TZ(package_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'last day of -1 month')));
                $filterStartDate = date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'first day of -6 month'));
                $filterEndDate = date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'last day of -1 month'));
                break;
            case 'year':
                $salesOrders->where(DB::raw("YEAR(CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset'))"), '=',
                    date('Y', strtotime($orgTimeZoneDate)));
                $packages->where(DB::raw("YEAR(CONVERT_TZ(package_date, '+00:00', '$timeZoneOffset'))"), '=',
                    date('Y', strtotime($orgTimeZoneDate)));
                $filterStartDate = date('Y-m-d 00:00:00', strtotime(date('Y-01-01')));
                $filterEndDate = date('Y-m-d 23:59:59', strtotime(date('Y-12-31')));
                break;
            case 'last_year':
                $salesOrders->where(DB::raw("YEAR(CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset'))"), '=',
                    date('Y', strtotime($orgTimeZoneDate.'last year')));
                $packages->where(DB::raw("YEAR(CONVERT_TZ(package_date, '+00:00', '$timeZoneOffset'))"), '=',
                    date('Y', strtotime($orgTimeZoneDate.'last year')));
                $filterStartDate = date('Y-m-d 00:00:00', strtotime(date('Y-01-01').'last year'));
                $filterEndDate = date('Y-m-d 23:59:59', strtotime(date('Y-12-31').'last year'));
                break;
            case 'thirty_days':
                $last_thirty_days = $this->getLastThirtyDaysDate($orgTimeZoneDate);
                $salesOrders->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($last_thirty_days['starting_date'])))
                    ->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($last_thirty_days['ending_date'])));
                $packages->where(DB::raw("CONVERT_TZ(package_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($last_thirty_days['starting_date'])))
                    ->where(DB::raw("CONVERT_TZ(package_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($last_thirty_days['ending_date'])));
                $filterStartDate = date('Y-m-d 00:00:00', strtotime($last_thirty_days['starting_date']));
                $filterEndDate = date('Y-m-d 23:59:59', strtotime($last_thirty_days['ending_date']));
                break;
            case 'total':
                $starting_date = request()->_current_organization->created_at;
                $ending_date = date('Y-m-d 23:59:59');
                $salesOrders->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($starting_date)))
                    ->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($ending_date)));
                $packages->where(DB::raw("CONVERT_TZ(package_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($starting_date)))
                    ->where(DB::raw("CONVERT_TZ(package_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($ending_date)));
                $filterStartDate = date('Y-m-d 00:00:00', strtotime($starting_date));
                $filterEndDate = date('Y-m-d 23:59:59', strtotime($ending_date));
                break;
            case 'custom':
                if(empty($data['starting_date']) && empty($data['ending_date'])){
                    abort(422, 'Date range for parameter custom is not valid');
                }
                $salesOrders->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($data['starting_date'])))
                    ->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($data['ending_date'])));
                $packages->where(DB::raw("CONVERT_TZ(package_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($data['starting_date'])))
                    ->where(DB::raw("CONVERT_TZ(package_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($data['ending_date'])));
                $filterStartDate = date('Y-m-d 00:00:00', strtotime($data['starting_date']));
                $filterEndDate = date('Y-m-d 23:59:59', strtotime($data['ending_date']));
                break;
            default:
                abort(422, 'Date range parameter not valid');
        }
        $salesOrders = $salesOrders->whereIn('status',['confirmed', 'closed', 'onhold']);
        $salesOrders = $salesOrders->get();
        $packages = $packages->get();
        $required_packages = $confirmed_packages = $required_shipment = $total_shipped = $delivered = 0;

        if(count($salesOrders) > 0){
            foreach($salesOrders as $key=>$salesOrder){
                if($salesOrder->package_status != 'packed'){
                    $required_packages++;
                }
            }
        }

        if(count($packages) > 0){
            foreach($packages as $pkg){
                switch ($pkg->status) {
                    case 'not shipped':
                        $required_shipment++;
                        break;
                    case 'shipped':
                        $total_shipped++;
                        break;
                    case 'delivered':
                        $delivered++;
                        break;
                    default:
                        break;
                }
            }
        }
        $confirmed_packages = count($packages);
        $package = [ 'required' => $required_packages, 'packages' => $confirmed_packages ];
        $shipment = [ 'required' => $required_shipment, 'shipped' => $total_shipped + $delivered ];
        $delivery = [ 'required' => $total_shipped, 'delivered' => $delivered ];
        $package_found = ($required_packages <= 0 && $confirmed_packages <= 0 && $required_shipment <= 0
            && $total_shipped <= 0 && $delivered <= 0) ? false : true;
        return [
            'packages' => $package,
            'shipment' => $shipment,
            'delivery' => $delivery,
            'found_data' => $package_found,
            'start_date'=> $filterStartDate,
            'end_date'=> $filterEndDate,
        ];
    }

    /**
     * Dashboard purchase information
     *
     * @param string $dateRange
     * @param string $data
     * @return array
     */
    public function purchaseInformation($dateRange, $data)
    {
        $currency_symbol = Currency::where('id', request()->get('_current_organization')->base_currency_id)->first()['symbol'];
        $purchaseOrders = PurchaseOrder::where('organization_id', request()->_current_user->current_organization_id)
            ->whereNotIn('status',['cancelled', 'draft']);
        $bills = Bill::where('organization_id', request()->_current_user->current_organization_id);
        $directBillDetails = BillItemDetail::where('organization_id', request()->_current_user->current_organization_id)
            ->whereNull('purchase_order_id')->whereNull('purchase_order_item_detail_id')->with('bill')
            ->whereHas('bill', function ($query) {
                $query->whereNull('deleted_at');
            });

        $orgTimeZoneDate = convertTimeToUserZone(
            date('Y-m-d H:i:s'),
            request()->get('_current_organization')->time_zone,
            'Y-m-d 00:00:00'
        );
        //$timeZoneOffset = request()->get('_current_organization')->time_zone_offset;
        $timeZoneOffset = "+00:01";
        $filterStartDate = $filterEndDate = null;
        switch ($dateRange) {
            case 'today':
                $purchaseOrders->where(DB::raw("DATE(CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset'))"), '=',
                    date('Y-m-d', strtotime($orgTimeZoneDate)));
                $bills->where(DB::raw("DATE(CONVERT_TZ(bill_date, '+00:00', '$timeZoneOffset'))"), '=',
                    date('Y-m-d', strtotime($orgTimeZoneDate)));
                $directBillDetails->where(DB::raw("DATE(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'))"), '=',
                    date('Y-m-d', strtotime($orgTimeZoneDate)));
                $filterStartDate = date('Y-m-d', strtotime($orgTimeZoneDate)) . ' 00:00:00';
                $filterEndDate = date('Y-m-d', strtotime($orgTimeZoneDate)) . ' 23:59:59';
                break;
            case 'week':
                $purchaseOrders->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'Monday this week')))
                    ->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'Sunday this week')));
                $bills->where(DB::raw("CONVERT_TZ(bill_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'Monday this week')))
                    ->where(DB::raw("CONVERT_TZ(bill_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'Sunday this week')));
                $directBillDetails->where(DB::raw("CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'Monday this week')))
                    ->where(DB::raw("CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'Sunday this week')));
                $filterStartDate = date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'Monday this week'));
                $filterEndDate = date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'Sunday this week'));
                break;
            case 'month':
                $purchaseOrders->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'first day of this month')))
                    ->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'last day of this month')));
                $bills->where(DB::raw("CONVERT_TZ(bill_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'first day of this month')))
                    ->where(DB::raw("CONVERT_TZ(bill_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'last day of this month')));
                $directBillDetails->where(DB::raw("CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'first day of this month')))
                    ->where(DB::raw("CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'last day of this month')));
                $filterStartDate = date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'first day of this month'));
                $filterEndDate = date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'last day of this month'));
                break;
            case 'six_months':
                $purchaseOrders->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'first day of -6 month')))
                    ->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'last day of -1 month')));
                $bills->where(DB::raw("CONVERT_TZ(bill_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'first day of -6 month')))
                    ->where(DB::raw("CONVERT_TZ(bill_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'last day of -1 month')));
                $directBillDetails->where(DB::raw("CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'first day of -6 month')))
                    ->where(DB::raw("CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'last day of -1 month')));
                $filterStartDate = date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'first day of -6 month'));
                $filterEndDate = date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'last day of -1 month'));
                break;
            case 'year':
                $purchaseOrders->where(DB::raw("YEAR(CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset'))"), '=',
                    date('Y', strtotime($orgTimeZoneDate)));
                $bills->where(DB::raw("YEAR(CONVERT_TZ(bill_date, '+00:00', '$timeZoneOffset'))"), '=',
                    date('Y', strtotime($orgTimeZoneDate)));
                $directBillDetails->where(DB::raw("YEAR(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'))"), '=',
                    date('Y', strtotime($orgTimeZoneDate)));
                $filterStartDate = date('Y-m-d 00:00:00', strtotime(date('Y-01-01')));
                $filterEndDate = date('Y-m-d 23:59:59', strtotime(date('Y-12-31')));
                break;
            case 'last_year':
                $purchaseOrders->where(DB::raw("YEAR(CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset'))"), '=',
                    date('Y', strtotime($orgTimeZoneDate.'last year')));
                $bills->where(DB::raw("YEAR(CONVERT_TZ(bill_date, '+00:00', '$timeZoneOffset'))"), '=',
                    date('Y', strtotime($orgTimeZoneDate.'last year')));
                $directBillDetails->where(DB::raw("YEAR(CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset'))"), '=',
                    date('Y', strtotime($orgTimeZoneDate.'last year')));
                $filterStartDate = date('Y-m-d 00:00:00', strtotime(date('Y-01-01').'last year'));
                $filterEndDate = date('Y-m-d 23:59:59', strtotime(date('Y-12-31').'last year'));
                break;
            case 'thirty_days':
                $last_thirty_days = $this->getLastThirtyDaysDate($orgTimeZoneDate);
                $purchaseOrders->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($last_thirty_days['starting_date'])))
                    ->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($last_thirty_days['ending_date'])));
                $bills->where(DB::raw("CONVERT_TZ(bill_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($last_thirty_days['starting_date'])))
                    ->where(DB::raw("CONVERT_TZ(bill_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($last_thirty_days['ending_date'])));
                $directBillDetails->where(DB::raw("CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($last_thirty_days['starting_date'])))
                    ->where(DB::raw("CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($last_thirty_days['ending_date'])));
                $filterStartDate = date('Y-m-d 00:00:00', strtotime($last_thirty_days['starting_date']));
                $filterEndDate = date('Y-m-d 23:59:59', strtotime($last_thirty_days['ending_date']));
                break;
            case 'total':
                $starting_date = request()->_current_organization->created_at;
                $ending_date = date('Y-m-d 23:59:59');
                $purchaseOrders->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($starting_date)))
                    ->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($ending_date)));
                $bills->where(DB::raw("CONVERT_TZ(bill_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($starting_date)))
                    ->where(DB::raw("CONVERT_TZ(bill_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($ending_date)));
                $directBillDetails->where(DB::raw("CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($starting_date)))
                    ->where(DB::raw("CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($ending_date)));
                $filterStartDate = date('Y-m-d 00:00:00', strtotime($starting_date));
                $filterEndDate = date('Y-m-d 23:59:59', strtotime($ending_date));
                break;
            case 'custom':
                if(empty($data['starting_date']) && empty($data['ending_date'])){
                    abort(422, 'Date range for parameter custom is not valid');
                }
                $purchaseOrders->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($data['starting_date'])))
                    ->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($data['ending_date'])));
                $bills->where(DB::raw("CONVERT_TZ(bill_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($data['starting_date'])))
                    ->where(DB::raw("CONVERT_TZ(bill_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($data['ending_date'])));
                $directBillDetails->where(DB::raw("CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($data['starting_date'])))
                    ->where(DB::raw("CONVERT_TZ(created_at, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($data['ending_date'])));
                $filterStartDate = date('Y-m-d 00:00:00', strtotime($data['starting_date']));
                $filterEndDate = date('Y-m-d 23:59:59', strtotime($data['ending_date']));
                break;
            default:
                abort(422, 'Date range parameter not valid');
        }
        //$total_cost = $purchaseOrders->sum('total');
        $quantity_ordered = $received_quantity = 0;
        $totalPurchaseOrders = (clone $purchaseOrders)->get();
        if(count($totalPurchaseOrders) > 0){
            $poIds = [];
            foreach ($totalPurchaseOrders as $po){
                if($po->type !== 'dropship'){
                    $poIds[] = $po->id;
                }
            }
            //dd($poIds);
            $quantity_ordered = PurchaseOrderItemDetail::whereIn('purchase_order_id',$poIds)->
            where('organization_id', request()->_current_user->current_organization_id)->sum('quantity');
            $received_quantity = ReceiveItemDetail::whereIn('purchase_order_id',$poIds)->
            where('organization_id', request()->_current_user->current_organization_id)->sum('quantity');
            //dd($quantity_ordered,$received_quantity);
        }
        $toBePaidBills = $bills->whereNotIn('status',['void', 'draft'])->sum('balance_due');
        $total_cost = $bills->whereNotIn('status',['void', 'draft'])->sum('total');
        /*$allBills = $bills->whereNotIn('status',['void', 'draft', 'paid'])->get();
        foreach ($allBills as $b){
            echo $b->id . ' -- ' .$b->bill_no .' -- ' .$b->status . ' -- '. $b->balance_due . "\r\n\r\n";
        }*/
        $directBills = $directBillDetails->get();
        $directBillsQuantity = 0;
        if(count($directBills) > 0){
            foreach($directBills as $item){
                if($item->bill->status != 'void' && $item->bill->status != 'draft'){
                    $directBillsQuantity += $item->quantity;
                }
            }
        }
        $receivedQuantity = $quantity_ordered - $received_quantity;
        $total_items = Item::totalItems();
        $total_active_items = Item::totalActiveItems();
        $itemsPercentage = 0;
        if($total_active_items > 0 && $total_items > 0){
            $itemsPercentage = ($total_active_items / $total_items) *100;
        }

        return [
            'currency' => $currency_symbol,
            'ordered' => formatNumber(($quantity_ordered+$directBillsQuantity), 'price'),
            'total_cost' => formatNumber($total_cost, 'price'),
            'quantity_to_be_received' => formatNumber($receivedQuantity, 'quantity'),
            'bills_to_be_paid' => formatNumber($toBePaidBills, 'price'),
            'low_stock_items' => formatNumber(Item::totalLowStockItems((new PreferenceService)->getStockPreference()->preferences), 'quantity'),
            'active_items' => formatNumber($total_active_items, 'quantity'),
            'total_items' => formatNumber($total_items, 'quantity'),
            'items_percentage' => formatNumber($itemsPercentage,'percent'),
            'start_date'=> $filterStartDate,
            'end_date'=> $filterEndDate,
        ];
    }

    /**
     * Dashboard receive able invoices information
     *
     * @param string $dateRange
     * @param string $data
     * @return array
     */
    public function receiveAbleInvoices($dateRange, $data)
    {
        $currency_symbol = Currency::where('id', request()->get('_current_organization')->base_currency_id)->first()['symbol'];
        $invoices = Invoice::where('organization_id', request()->_current_user->current_organization_id);

        $orgTimeZoneDate = convertTimeToUserZone(
            date('Y-m-d H:i:s'),
            request()->get('_current_organization')->time_zone,
            'Y-m-d 00:00:00'
        );
        //$timeZoneOffset = request()->get('_current_organization')->time_zone_offset;
        $timeZoneOffset = "+00:00";
        $filterStartDate = $filterEndDate = null;
        switch ($dateRange) {
            case 'today':
                $invoices->where(DB::raw("DATE(CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset'))"), '=',
                    date('Y-m-d', strtotime($orgTimeZoneDate)));
                $filterStartDate = date('Y-m-d', strtotime($orgTimeZoneDate)) . ' 00:00:00';
                $filterEndDate = date('Y-m-d', strtotime($orgTimeZoneDate)) . ' 23:59:59';
                break;
            case 'week':
                $invoices->where(DB::raw("CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'Monday this week')))
                    ->where(DB::raw("CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'Sunday this week')));
                $filterStartDate = date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'Monday this week'));
                $filterEndDate = date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'Sunday this week'));
                break;
            case 'month':
                $invoices->where(DB::raw("CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'first day of this month')))
                    ->where(DB::raw("CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'last day of this month')));
                $filterStartDate = date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'first day of this month'));
                $filterEndDate = date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'last day of this month'));
                break;
            case 'six_months':
                $invoices->where(DB::raw("CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'first day of -6 month')))
                    ->where(DB::raw("CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'last day of -1 month')));
                $filterStartDate = date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'first day of -6 month'));
                $filterEndDate = date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'last day of -1 month'));
                break;
            case 'year':
                $invoices->where(DB::raw("YEAR(CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset'))"), '=',
                    date('Y', strtotime($orgTimeZoneDate)));
                $filterStartDate = date('Y-m-d 00:00:00', strtotime(date('Y-01-01')));
                $filterEndDate = date('Y-m-d 23:59:59', strtotime(date('Y-12-31')));
                break;
            case 'last_year':
                $invoices->where(DB::raw("YEAR(CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset'))"), '=',
                    date('Y', strtotime($orgTimeZoneDate.'last year')));
                $filterStartDate = date('Y-m-d 00:00:00', strtotime(date('Y-01-01').'last year'));
                $filterEndDate = date('Y-m-d 23:59:59', strtotime(date('Y-12-31').'last year'));
                break;
            case 'thirty_days':
                $last_thirty_days = $this->getLastThirtyDaysDate($orgTimeZoneDate);
                $invoices->where(DB::raw("CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($last_thirty_days['starting_date'])))
                    ->where(DB::raw("CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($last_thirty_days['ending_date'])));
                $filterStartDate = date('Y-m-d 00:00:00', strtotime($last_thirty_days['starting_date']));
                $filterEndDate = date('Y-m-d 23:59:59', strtotime($last_thirty_days['ending_date']));
                break;
                break;
            case 'total':
                $starting_date = request()->_current_organization->created_at;
                $ending_date = date('Y-m-d 23:59:59');
                $invoices->where(DB::raw("CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($starting_date)))
                    ->where(DB::raw("CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($ending_date)));
                $filterStartDate = date('Y-m-d 00:00:00', strtotime($starting_date));
                $filterEndDate = date('Y-m-d 23:59:59', strtotime($ending_date));
                break;
            case 'custom':
                if(empty($data['starting_date']) && empty($data['ending_date'])){
                    abort(422, 'Date range for parameter custom is not valid');
                }
                $invoices->where(DB::raw("CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($data['starting_date'])))
                    ->where(DB::raw("CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($data['ending_date'])));
                $filterStartDate = date('Y-m-d 00:00:00', strtotime($data['starting_date']));
                $filterEndDate = date('Y-m-d 23:59:59', strtotime($data['ending_date']));
                break;
            default:
                abort(422, 'Date range parameter not valid');
        }
        $invoices->whereNotIn("status", ["draft", "void", "paid"]);
        $invoices = $invoices->get();
        //dd(count($invoices));
        $receiveAbles = $dueAmount = $overDueAmount = $duePercent = $overDuePercent = $totalDue = $totalOverDue = 0;
        //$today = date('Y-m-d');
        $today = convertTimeToUserZone(date('Y-m-d H:i:s'), request()->get('_current_organization')->time_zone);
        if(count($invoices) > 0){
            foreach($invoices as $inv){
              if($inv->due_date < $today){
                $overDueAmount += $inv->payment_due;
                $totalOverDue++;
              }
              if($inv->due_date >= $today){
                $dueAmount += $inv->payment_due;
                $totalDue++;
              }
                /*switch ($inv->status){
                    case 'overdue':
                        if($inv->due_date <= $today){
                            $overDueAmount += $inv->payment_due;
                            $totalOverDue++;
                        }
                        break;
                    case 'partially paid':
                    case 'sent':
                        if($inv->due_date >= $today){
                            $dueAmount += $inv->payment_due;
                            $totalDue++;
                        }
                        break;
                    default:
                        break;
                }*/
            }
            $receiveAbles = $overDueAmount + $dueAmount;
            if($dueAmount > 0 && $receiveAbles > 0){
                $duePercent = ($dueAmount/$receiveAbles) * 100;
            }
            if($overDueAmount > 0 && $receiveAbles > 0){
                $overDuePercent = ($overDueAmount/$receiveAbles) * 100;
            }
        }

        return [
            'currency' => $currency_symbol,
            'receive_ables' => formatNumber($receiveAbles, 'price'),
            'due' => [
                'invoices' => formatNumber($totalDue, 'quantity'),
                'amount' => formatNumber($dueAmount, 'price'),
                'percent' => formatNumber($duePercent, 'dashboard_percent'),
                ],
            'over_due' => [
                'invoices' => formatNumber($totalOverDue, 'quantity'),
                'amount' => formatNumber($overDueAmount, 'price'),
                'percent' => formatNumber($overDuePercent, 'dashboard_percent'),
                ],
            'start_date'=> $filterStartDate,
            'end_date'=> $filterEndDate,
        ];
    }

    /**
     * Dashboard pay able bills information
     *
     * @param string $dateRange
     * @param string $data
     * @return array
     */
    public function payAbleBills($dateRange, $data)
    {
        $currency_symbol = Currency::where('id', request()->get('_current_organization')->base_currency_id)->first()['symbol'];
        $bills = Bill::where('organization_id', request()->_current_user->current_organization_id);

        $orgTimeZoneDate = convertTimeToUserZone(
            date('Y-m-d H:i:s'),
            request()->get('_current_organization')->time_zone,
            'Y-m-d 00:00:00'
        );
        //$timeZoneOffset = request()->get('_current_organization')->time_zone_offset;
        $timeZoneOffset = "+00:01";
        $filterStartDate = $filterEndDate = null;
        switch ($dateRange) {
            case 'today':
                $bills->where(DB::raw("DATE(CONVERT_TZ(bill_date, '+00:00', '$timeZoneOffset'))"), '=',
                    date('Y-m-d', strtotime($orgTimeZoneDate)));
                $filterStartDate = date('Y-m-d', strtotime($orgTimeZoneDate)) . ' 00:00:00';
                $filterEndDate = date('Y-m-d', strtotime($orgTimeZoneDate)) . ' 23:59:59';
                break;
            case 'week':
                $bills->where(DB::raw("CONVERT_TZ(bill_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'Monday this week')))
                    ->where(DB::raw("CONVERT_TZ(bill_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'Sunday this week')));
                $filterStartDate = date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'Monday this week'));
                $filterEndDate = date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'Sunday this week'));
                break;
            case 'month':
                $bills->where(DB::raw("CONVERT_TZ(bill_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'first day of this month')))
                    ->where(DB::raw("CONVERT_TZ(bill_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'last day of this month')));
                $filterStartDate = date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'first day of this month'));
                $filterEndDate = date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'last day of this month'));
                break;
            case 'six_months':
                $bills->where(DB::raw("CONVERT_TZ(bill_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'first day of -6 month')))
                    ->where(DB::raw("CONVERT_TZ(bill_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'last day of -1 month')));
                $filterStartDate = date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'first day of -6 month'));
                $filterEndDate = date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'last day of -1 month'));
                break;
            case 'year':
                $bills->where(DB::raw("YEAR(CONVERT_TZ(bill_date, '+00:00', '$timeZoneOffset'))"), '=',
                    date('Y', strtotime($orgTimeZoneDate)));
                $filterStartDate = date('Y-m-d 00:00:00', strtotime(date('Y-01-01')));
                $filterEndDate = date('Y-m-d 23:59:59', strtotime(date('Y-12-31')));
                break;
            case 'last_year':
                $bills->where(DB::raw("YEAR(CONVERT_TZ(bill_date, '+00:00', '$timeZoneOffset'))"), '=',
                    date('Y', strtotime($orgTimeZoneDate.'last year')));
                $filterStartDate = date('Y-m-d 00:00:00', strtotime(date('Y-01-01').'last year'));
                $filterEndDate = date('Y-m-d 23:59:59', strtotime(date('Y-12-31').'last year'));
                break;
            case 'thirty_days':
                $last_thirty_days = $this->getLastThirtyDaysDate($orgTimeZoneDate);
                $bills->where(DB::raw("CONVERT_TZ(bill_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($last_thirty_days['starting_date'])))
                    ->where(DB::raw("CONVERT_TZ(bill_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($last_thirty_days['ending_date'])));
                $filterStartDate = date('Y-m-d 00:00:00', strtotime($last_thirty_days['starting_date']));
                $filterEndDate = date('Y-m-d 23:59:59', strtotime($last_thirty_days['ending_date']));
                break;
            case 'total':
                $starting_date = request()->_current_organization->created_at;
                $ending_date = date('Y-m-d 23:59:59');
                $bills->where(DB::raw("CONVERT_TZ(bill_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($starting_date)))
                    ->where(DB::raw("CONVERT_TZ(bill_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($ending_date)));
                $filterStartDate = date('Y-m-d 00:00:00', strtotime($starting_date));
                $filterEndDate = date('Y-m-d 23:59:59', strtotime($ending_date));
                break;
            case 'custom':
                if(empty($data['starting_date']) && empty($data['ending_date'])){
                    abort(422, 'Date range for parameter custom is not valid');
                }
                $bills->where(DB::raw("CONVERT_TZ(bill_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($data['starting_date'])))
                    ->where(DB::raw("CONVERT_TZ(bill_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($data['ending_date'])));
                $filterStartDate = date('Y-m-d 00:00:00', strtotime($data['starting_date']));
                $filterEndDate = date('Y-m-d 23:59:59', strtotime($data['ending_date']));
                break;
            default:
                abort(422, 'Date range parameter not valid');
        }
        $bills->whereNotIn("status", ["draft", "void", "paid"]);
        $bills = $bills->get();
        $today = convertTimeToUserZone(date('Y-m-d H:i:s'), request()->get('_current_organization')->time_zone);
        $receiveAbles = $dueAmount = $overDueAmount = $duePercent = $overDuePercent = $totalDue = $totalOverDue = 0;
        if(count($bills) > 0){
            foreach($bills as $bill){
                //echo "bill order ". $bill->bill_no ." -------- bill status ". $bill->status. "\r\n\r\n";
                if($bill->due_date < $today){
                    $overDueAmount += $bill->balance_due;
                    $totalOverDue++;
                }
                if($bill->due_date >= $today){
                    $dueAmount += $bill->balance_due;
                    $totalDue++;
                }
                /*switch ($bill->status){
                    case 'overdue':
                        $overDueAmount += $bill->balance_due;
                        $totalOverDue++;
                        break;
                    case 'partially paid':
                    case 'open':
                        $dueAmount += $bill->balance_due;
                        $totalDue++;
                        break;
                    default:
                        break;
                }*/
            }
            $receiveAbles = $overDueAmount + $dueAmount;
            if($dueAmount > 0 && $receiveAbles > 0){
                $duePercent = ($dueAmount/$receiveAbles) * 100;
            }
            if($overDueAmount > 0 && $receiveAbles > 0){
                $overDuePercent = ($overDueAmount/$receiveAbles) * 100;
            }
        }

        return [
            'currency' => $currency_symbol,
            'pay_ables' => formatNumber($receiveAbles, 'price'),
            'due' => [
                'bills' => formatNumber($totalDue, 'quantity'),
                'amount' => formatNumber($dueAmount, 'price'),
                'percent' => formatNumber($duePercent, 'dashboard_percent'),
            ],
            'over_due' => [
                'bills' => formatNumber($totalOverDue, 'quantity'),
                'amount' => formatNumber($overDueAmount, 'price'),
                'percent' => formatNumber($overDuePercent, 'dashboard_percent'),
            ],
            'start_date'=> $filterStartDate,
            'end_date'=> $filterEndDate,
        ];
    }

    /**
     * Dashboard order details
     *
     * @param string $type
     * @return array
     */
    public function orderDetails($type){
        // latest 10 sales orders, purchase orders, invoices and bills
        $data = [];
        switch ($type){
            case 'bills':
                $data = Bill::with(['currency', 'vendor' => function ($query) {
                        $query->select(['id', 'display_name',]);
                }])
                    ->where('organization_id', request()->get('_current_user')->current_organization_id)
                    ->limit(10)
                    ->orderBy('created_at', 'desc')->get();
                break;
            case 'invoices':
                $data = Invoice::with(['currency'])
                    ->where('organization_id', request()->get('_current_user')->current_organization_id)
                    ->limit(10)
                    ->orderBy('created_at', 'desc')->get();
                break;
            case 'estimates':
                $data = Estimates::with(['currency', 'contact' => function ($query) {
                        $query->select(['id', 'display_name',]);
                }])
                    ->where('organization_id', request()->get('_current_user')->current_organization_id)
                    ->limit(10)
                    ->orderBy('created_at', 'desc')->get();
                break;    
            case 'purchase_orders':
                $data = PurchaseOrder::with(['currency', 'vendor' => function ($query) {
                        $query->select(['id', 'display_name', 'contact_type_id']);
                    }])
                    ->where('organization_id', request()->get('_current_user')->current_organization_id)
                    ->limit(10)
                    ->orderBy('created_at', 'desc')->get();
                break;
            case 'sales_orders':
                $salesPerson = CheckUserRole(request()->_current_user);
                $data = SalesOrder::where('sales_orders.organization_id', request()->get('_current_user')->current_organization_id)
                    ->with(['currency']);
                if($salesPerson){
                    $data = $data->where('sales_orders.sales_person_id', request()->_current_user->id);
                }
                $data = $data->limit(10)->orderBy('created_at', 'desc')->get();
                //dd($data);
                break;
            default:
                abort(422, 'Type parameter not valid');
        }
        return $data;
    }

    /**
     * Dashboard top selling customers
     *
     * @param string $dateRange
     * @param string $data
     * @return mixed
     */
    public function topSellingCustomers($dateRange, $data)
    {
        $currency_symbol = Currency::where('id', request()->get('_current_organization')->base_currency_id)->first()['symbol'];
        $items = Invoice::select(
            'invoices.customer_id',
            'contacts.display_name',
            'contacts.license_no',
            'contacts.company_name',
            'contacts.photo',
            DB::raw('customer_id, SUM(payment_due) as balance_due'),
            DB::raw('customer_id, SUM(total) as total_sale')
        )
            ->whereNotIn('invoices.status',['draft','void'])
            ->leftJoin('contacts', 'contacts.id', '=', 'invoices.customer_id');

        $orgTimeZoneDate = convertTimeToUserZone(
            date('Y-m-d H:i:s'),
            request()->get('_current_organization')->time_zone,
            'Y-m-d 00:00:00'
        );
        //$timeZoneOffset = request()->get('_current_organization')->time_zone_offset;
        $timeZoneOffset = "+00:01";

        switch ($dateRange) {
            case 'today':
                $items->where(DB::raw("DATE(CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset'))"), '=',
                    date('Y-m-d', strtotime($orgTimeZoneDate)));
                break;
            case 'week':
                $items->where(DB::raw("CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'Monday this week')))
                    ->where(DB::raw("CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'Sunday this week')));
                break;
            case 'month':
                $items->where(DB::raw("CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'first day of this month')))
                    ->where(DB::raw("CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'last day of this month')));
                break;
            case 'six_months':
                $items->where(DB::raw("CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'first day of -6 month')))
                    ->where(DB::raw("CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($orgTimeZoneDate . 'last day of -1 month')));
                break;
            case 'year':
                $items->where(DB::raw("YEAR(CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset'))"), '=',
                    date('Y', strtotime($orgTimeZoneDate)));
                break;
            case 'last_year':
                $items->where(DB::raw("YEAR(CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset'))"), '=',
                    date('Y',  strtotime($orgTimeZoneDate.'last year')));
                break;
            case 'thirty_days':
                $last_thirty_days = $this->getLastThirtyDaysDate($orgTimeZoneDate);
                $items->where(DB::raw("CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($last_thirty_days['starting_date'])))
                    ->where(DB::raw("CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($last_thirty_days['ending_date'])));
                break;
            case 'total':
                $starting_date = request()->_current_organization->created_at;
                $ending_date = date('Y-m-d 23:59:59');
                $items->where(DB::raw("CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($starting_date)))
                    ->where(DB::raw("CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($ending_date)));
                break;
            case 'custom':
                if(empty($data['starting_date']) && empty($data['ending_date'])){
                    abort(422, 'Date range for parameter custom is not valid');
                }
                $items->where(DB::raw("CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset')"), '>=',
                    date('Y-m-d 00:00:00', strtotime($data['starting_date'])))
                    ->where(DB::raw("CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset')"), '<=',
                        date('Y-m-d 23:59:59', strtotime($data['ending_date'])));
                break;
            default:
                abort(422, 'Date range parameter not valid');
        }


        $items = $items->where('invoices.organization_id', request()->_current_user->current_organization_id)
            ->where('contacts.organization_id', request()->_current_user->current_organization_id)
            ->where('contacts.deleted_at', null)
            ->groupBy('customer_id')
            ->limit(10)
            ->orderBy('total_sale','desc')
            ->get();

        return ['currency' =>$currency_symbol, 'customers' => $items];

    }

    /**
     * Dashboard sales purchase chart
     *
     * @param string $dateRange
     * @return mixed
     */
    public function salesPurchaseChart ($dateRange){
        $orgTimeZoneDate = convertTimeToUserZone(
            date('Y-m-d H:i:s'),
            request()->get('_current_organization')->time_zone,
            'Y-m-d 00:00:00'
        );
        //$timeZoneOffset = request()->get('_current_organization')->time_zone_offset;
        $timeZoneOffset = "+00:01";
        $chartData = [];
        switch ($dateRange) {
            case 'today':
                $today = convertTimeToUserZone(date('Y-m-d'), request()->get('_current_organization')->time_zone);
                $chart_days = date('d M', strtotime($today));
                    //$days = date('D', strtotime('+' . $i . ' day', strtotime($thisWeek)));
                /*$chartData[$chart_days]['sales_order'] = formatNumber(SalesOrder::where('organization_id', request()->_current_user->current_organization_id)
                        ->whereNotIn('status',['draft','void'])
                        ->where(DB::raw("DATE(CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset'))"), '=',
                            date('Y-m-d', strtotime($today)))
                        ->sum('total'), 'price');
                $chartData[$chart_days]['purchase_order'] = formatNumber(PurchaseOrder::where('organization_id', request()->_current_user->current_organization_id)
                        ->whereNotIn('status',['draft', 'cancelled'])
                        ->where(DB::raw("DATE(CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset'))"), '=',
                            date('Y-m-d', strtotime($today)))
                        ->sum('total'), 'price');*/
                $chartData[$chart_days]['invoices'] = formatNumber(Invoice::where('organization_id', request()->_current_user->current_organization_id)
                    ->whereNotIn('status',['draft', 'void'])
                    ->where(DB::raw("DATE(CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset'))"), '=',
                        date('Y-m-d', strtotime($today)))
                    ->sum('total'), 'price');
                $chartData[$chart_days]['bills'] = formatNumber(Bill::where('organization_id', request()->_current_user->current_organization_id)
                    ->whereNotIn('status',['draft', 'void'])
                    ->where(DB::raw("DATE(CONVERT_TZ(bill_date, '+00:00', '$timeZoneOffset'))"), '=',
                        date('Y-m-d', strtotime($today)))
                    ->sum('total'), 'price');

                break;
            case 'week':
                $thisWeek = date('Y-m-d', strtotime($orgTimeZoneDate . 'Monday this week'));
                for ($i = 0; $i <= 6; $i++) {
                    $days = date('D', strtotime('+' . $i . ' day', strtotime($thisWeek)));
                    /*$chartData[$days]['sales_order'] = formatNumber(SalesOrder::where('organization_id', request()->_current_user->current_organization_id)
                        ->whereNotIn('status',['draft','void'])
                        ->where(DB::raw("DATE(CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset'))"), '=',
                            date('Y-m-d', strtotime('+' . $i . ' day', strtotime($thisWeek))))
                        ->sum('total'), 'price');
                    $chartData[$days]['purchase_order'] = formatNumber(PurchaseOrder::where('organization_id', request()->_current_user->current_organization_id)
                        ->whereNotIn('status',['draft', 'cancelled'])
                        ->where(DB::raw("DATE(CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset'))"), '=',
                            date('Y-m-d', strtotime('+' . $i . ' day', strtotime($thisWeek))))
                        ->sum('total'), 'price');*/
                    $chartData[$days]['invoices'] = formatNumber(Invoice::where('organization_id', request()->_current_user->current_organization_id)
                        ->whereNotIn('status',['draft', 'void'])
                        ->where(DB::raw("DATE(CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset'))"), '=',
                            date('Y-m-d', strtotime('+' . $i . ' day', strtotime($thisWeek))))
                        ->sum('total'), 'price');
                    $chartData[$days]['bills'] = formatNumber(Bill::where('organization_id', request()->_current_user->current_organization_id)
                        ->whereNotIn('status',['draft', 'void'])
                        ->where(DB::raw("DATE(CONVERT_TZ(bill_date, '+00:00', '$timeZoneOffset'))"), '=',
                            date('Y-m-d', strtotime('+' . $i . ' day', strtotime($thisWeek))))
                        ->sum('total'), 'price');
                }
                break;
            case 'month':
                //$first = date('Y-m-d 00:00:00', strtotime($orgTimeZoneDate . 'first day of this month'));
                //$totalDays = (int)date('d', strtotime($orgTimeZoneDate . 'last day of this month'));
                //$totalWeeks = ceil($totalDays/7);
                $weeks = GetWeeks(date('Y'), date('m'));
                //var_dump("Weeks ---> ");
                //dd($weeks);
                for ($i = 0; $i < count($weeks); $i++) {
                    //$weekFirstDay = reset($weeks[$i+1]);
                    //$weekLastDay = end($weeks[$i+1]);
                    $first_day_week = date('Y-m-'.reset($weeks[$i+1]));
                    $last_day_week = date('Y-m-'.end($weeks[$i+1]));
                    $week = "Week ".($i+1);
                    /*$chartData[$week]['sales_order'] = formatNumber(SalesOrder::where('organization_id', request()->_current_user->current_organization_id)
                        ->whereNotIn('status',['draft','void'])
                        ->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '>=',
                            date('Y-m-d 00:00:00', strtotime($first_day_week)))
                        ->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '<=',
                            date('Y-m-d 23:59:59', strtotime($last_day_week)))
                        ->sum('total'), 'price');
                    $chartData[$week]['purchase_order'] = formatNumber(PurchaseOrder::where('organization_id', request()->_current_user->current_organization_id)
                        ->whereNotIn('status',['draft','cancelled'])
                        ->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '>=',
                            date('Y-m-d 00:00:00', strtotime($first_day_week)))
                        ->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '<=',
                            date('Y-m-d 23:59:59', strtotime($last_day_week)))
                        ->sum('total'), 'price');*/
                    $chartData[$week]['invoices'] = formatNumber(Invoice::where('organization_id', request()->_current_user->current_organization_id)
                        ->whereNotIn('status',['draft', 'void'])
                        ->where(DB::raw("CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset')"), '>=',
                            date('Y-m-d 00:00:00', strtotime($first_day_week)))
                        ->where(DB::raw("CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset')"), '<=',
                            date('Y-m-d 23:59:59', strtotime($last_day_week)))
                        ->sum('total'), 'price');
                    $chartData[$week]['bills'] = formatNumber(Bill::where('organization_id', request()->_current_user->current_organization_id)
                        ->whereNotIn('status',['draft', 'void'])
                        ->where(DB::raw("CONVERT_TZ(bill_date, '+00:00', '$timeZoneOffset')"), '>=',
                            date('Y-m-d 00:00:00', strtotime($first_day_week)))
                        ->where(DB::raw("CONVERT_TZ(bill_date, '+00:00', '$timeZoneOffset')"), '<=',
                            date('Y-m-d 23:59:59', strtotime($last_day_week)))
                        ->sum('total'), 'price');
                }
                break;
            case 'thirty_days':
                $weeks = 4;
                $last_thirty_days = $this->getLastThirtyDaysDate($orgTimeZoneDate);
                $currentWeek = date("W", strtotime($last_thirty_days['ending_date']));
                $currentWeek = $currentWeek-4;
                for ($i = 1; $i <= $weeks; $i++) {
                    $getWeekDates = $this->getStartAndEndDateOfGivenWeek($currentWeek+$i,date('Y'));
                    $week = "Week ". ($currentWeek+$i);
                    /*$chartData[$week]['sales_order'] = formatNumber(SalesOrder::where('organization_id', request()->_current_user->current_organization_id)
                        ->whereNotIn('status',['draft','void'])
                        ->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '>=',
                            date('Y-m-d 00:00:00', strtotime($first_day_week)))
                        ->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '<=',
                            date('Y-m-d 23:59:59', strtotime($last_day_week)))
                        ->sum('total'), 'price');
                    $chartData[$week]['purchase_order'] = formatNumber(PurchaseOrder::where('organization_id', request()->_current_user->current_organization_id)
                        ->whereNotIn('status',['draft','cancelled'])
                        ->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '>=',
                            date('Y-m-d 00:00:00', strtotime($first_day_week)))
                        ->where(DB::raw("CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset')"), '<=',
                            date('Y-m-d 23:59:59', strtotime($last_day_week)))
                        ->sum('total'), 'price');*/
                    $chartData[$week]['invoices'] = formatNumber(Invoice::where('organization_id', request()->_current_user->current_organization_id)
                        ->whereNotIn('status',['draft', 'void'])
                        ->where(DB::raw("CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset')"), '>=',
                            date('Y-m-d 00:00:00', strtotime($getWeekDates['week_start'])))
                        ->where(DB::raw("CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset')"), '<=',
                            date('Y-m-d 23:59:59', strtotime($getWeekDates['week_end'])))
                        ->sum('total'), 'price');
                    $chartData[$week]['bills'] = formatNumber(Bill::where('organization_id', request()->_current_user->current_organization_id)
                        ->whereNotIn('status',['draft', 'void'])
                        ->where(DB::raw("CONVERT_TZ(bill_date, '+00:00', '$timeZoneOffset')"), '>=',
                            date('Y-m-d 00:00:00', strtotime($getWeekDates['week_start'])))
                        ->where(DB::raw("CONVERT_TZ(bill_date, '+00:00', '$timeZoneOffset')"), '<=',
                            date('Y-m-d 23:59:59', strtotime($getWeekDates['week_end'])))
                        ->sum('total'), 'price');
                }
                array_reverse($chartData);
                break;
            case 'six_months':
                $first = date('Y-m-d', strtotime($orgTimeZoneDate . 'first day of -6 month'));
                for ($i = 0; $i <= 5; $i++) {
                    $days = date('M y', strtotime('+' . $i . ' month', strtotime($first)));
                    /*$chartData[$days]['sales_order'] = formatNumber(SalesOrder::where('organization_id', request()->_current_user->current_organization_id)
                        ->whereNotIn('status',['draft','void'])
                        ->where(DB::raw("MONTH(CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset'))"), '=',
                            date('m', strtotime('+' . $i . ' month', strtotime($first))))
                        ->sum('total'), 'price');
                    $chartData[$days]['purchase_order'] = formatNumber(PurchaseOrder::where('organization_id', request()->_current_user->current_organization_id)
                        ->whereNotIn('status',['draft','cancelled'])
                        ->where(DB::raw("MONTH(CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset'))"), '=',
                            date('m', strtotime('+' . $i . ' month', strtotime($first))))
                        ->sum('total'), 'price');*/
                    $chartData[$days]['invoices'] = formatNumber(Invoice::where('organization_id', request()->_current_user->current_organization_id)
                        ->whereNotIn('status',['draft', 'void'])
                        ->where(DB::raw("MONTH(CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset'))"), '=',
                            date('m', strtotime('+' . $i . ' month', strtotime($first))))
                        ->sum('total'), 'price');
                    $chartData[$days]['bills'] = formatNumber(Bill::where('organization_id', request()->_current_user->current_organization_id)
                        ->whereNotIn('status',['draft', 'void'])
                        ->where(DB::raw("MONTH(CONVERT_TZ(bill_date, '+00:00', '$timeZoneOffset'))"), '=',
                            date('m', strtotime('+' . $i . ' month', strtotime($first))))
                        ->sum('total'), 'price');
                }
                break;
            case 'year':
                $first = date('Y-01-d ', strtotime($orgTimeZoneDate));
                for ($i = 0; $i <= 11; $i++) {
                    $days = date('M y', strtotime('+' . $i . ' month', strtotime($first)));
                    /*$chartData[$days]['sales_order'] = formatNumber(SalesOrder::where('organization_id', request()->_current_user->current_organization_id)
                        ->whereNotIn('status',['draft','void'])
                        ->where(DB::raw("MONTH(CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset'))"), '=',
                            date('m', strtotime('+' . $i . ' month', strtotime($first))))
                        ->where(DB::raw("YEAR(CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset'))"), '=',
                            date('Y', strtotime('+' . $i . ' month', strtotime($first))))
                        ->sum('total'), 'price');
                    $chartData[$days]['purchase_order'] = formatNumber(PurchaseOrder::where('organization_id', request()->_current_user->current_organization_id)
                        ->whereNotIn('status',['draft','cancelled'])
                        ->where(DB::raw("MONTH(CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset'))"), '=',
                            date('m', strtotime('+' . $i . ' month', strtotime($first))))
                        ->where(DB::raw("YEAR(CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset'))"), '=',
                            date('Y', strtotime('+' . $i . ' month', strtotime($first))))
                        ->sum('total'), 'price');*/
                    $chartData[$days]['invoices'] = formatNumber(Invoice::where('organization_id', request()->_current_user->current_organization_id)
                        ->whereNotIn('status',['draft', 'void'])
                        ->where(DB::raw("MONTH(CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset'))"), '=',
                            date('m', strtotime('+' . $i . ' month', strtotime($first))))
                        ->where(DB::raw("YEAR(CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset'))"), '=',
                            date('Y', strtotime('+' . $i . ' month', strtotime($first))))
                        ->sum('total'), 'price');
                    $chartData[$days]['bills'] = formatNumber(Bill::where('organization_id', request()->_current_user->current_organization_id)
                        ->whereNotIn('status',['draft', 'void'])
                        ->where(DB::raw("MONTH(CONVERT_TZ(bill_date, '+00:00', '$timeZoneOffset'))"), '=',
                            date('m', strtotime('+' . $i . ' month', strtotime($first))))
                        ->where(DB::raw("YEAR(CONVERT_TZ(bill_date, '+00:00', '$timeZoneOffset'))"), '=',
                            date('Y', strtotime('+' . $i . ' month', strtotime($first))))
                        ->sum('total'), 'price');
                }
                break;
            case 'last_year':
                $first = date('Y-01-01 ', strtotime($orgTimeZoneDate.'last year'));
                for ($i = 0; $i <= 11; $i++) {
                    $days = date('M y', strtotime('+' . $i . ' month', strtotime($first)));
                    /*$chartData[$days]['sales_order'] = formatNumber(SalesOrder::where('organization_id', request()->_current_user->current_organization_id)
                        ->whereNotIn('status',['draft','void'])
                        ->where(DB::raw("MONTH(CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset'))"), '=',
                            date('m', strtotime('+' . $i . ' month', strtotime($first))))
                        ->where(DB::raw("YEAR(CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset'))"), '=',
                            date('Y', strtotime('+' . $i . ' month', strtotime($first))))
                        ->sum('total'), 'price');
                    $chartData[$days]['purchase_order'] = formatNumber(PurchaseOrder::where('organization_id', request()->_current_user->current_organization_id)
                        ->whereNotIn('status',['draft','cancelled'])
                        ->where(DB::raw("MONTH(CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset'))"), '=',
                            date('m', strtotime('+' . $i . ' month', strtotime($first))))
                        ->where(DB::raw("YEAR(CONVERT_TZ(order_date, '+00:00', '$timeZoneOffset'))"), '=',
                            date('Y', strtotime('+' . $i . ' month', strtotime($first))))
                        ->sum('total'), 'price');*/
                    $chartData[$days]['invoices'] = formatNumber(Invoice::where('organization_id', request()->_current_user->current_organization_id)
                        ->whereNotIn('status',['draft', 'void'])
                        ->where(DB::raw("MONTH(CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset'))"), '=',
                            date('m', strtotime('+' . $i . ' month', strtotime($first))))
                        ->where(DB::raw("YEAR(CONVERT_TZ(invoice_date, '+00:00', '$timeZoneOffset'))"), '=',
                            date('Y', strtotime('+' . $i . ' month', strtotime($first))))
                        ->sum('total'), 'price');
                    $chartData[$days]['bills'] = formatNumber(Bill::where('organization_id', request()->_current_user->current_organization_id)
                        ->whereNotIn('status',['draft', 'void'])
                        ->where(DB::raw("MONTH(CONVERT_TZ(bill_date, '+00:00', '$timeZoneOffset'))"), '=',
                            date('m', strtotime('+' . $i . ' month', strtotime($first))))
                        ->where(DB::raw("YEAR(CONVERT_TZ(bill_date, '+00:00', '$timeZoneOffset'))"), '=',
                            date('Y', strtotime('+' . $i . ' month', strtotime($first))))
                        ->sum('total'), 'price');
                }
                break;
        }
        return [
            'currency' => Currency::where('id', request()->get('_current_organization')->base_currency_id)->first()['symbol'],
            'chart_details' => $chartData
        ];
    }

    public function getLastThirtyDaysDate($date){
        $lastDate = date('Y-m-d', strtotime('-1 day', strtotime($date)));
        // due to include last day we are using -29 day for getting last 30th day for last 30 days filter
        $start_date = date("Y-m-d", strtotime('-29 day', strtotime($lastDate)));
        return ['starting_date' => $start_date, 'ending_date' => $lastDate];
    }

    public function getStartAndEndDateOfGivenWeek($week, $year) {
        $dto = new \DateTime();
        $dto->setISODate($year, $week);
        $week_start = $dto->format('Y-m-d');
        $dto->modify('+6 days');
        $week_end = $dto->format('Y-m-d');
        return ['week_start' => $week_start, 'week_end' => $week_end];
    }
}
