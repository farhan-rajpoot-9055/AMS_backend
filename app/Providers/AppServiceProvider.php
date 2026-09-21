<?php

namespace App\Providers;

use App\Models\Account\Account;
use App\Models\Account\AccountGroup;
use App\Models\AdvancePayment\AdvancePayment;
use App\Models\Bill\Bill;
use App\Models\Estimates\Estimates;
use App\Models\Bill\BillItemDetail;
use App\Models\Bill\BillPaymentRecord;
use App\Models\Contact\Contact;
use App\Models\Currency\Currency;
use App\Models\Invoice\Invoice;
use App\Models\Invoice\InvoiceItemDetail;
use App\Models\Invoice\InvoicePaymentRecord;
use App\Models\Item\Item;
use App\Models\Receive\Receive;
use App\Models\Receive\ReceiveItemDetail;
use App\Models\Organization\Organization;
use App\Models\Organization\OrganizationUser;
use App\Models\Package\Package;
use App\Models\Package\PackageItemDetail;
use App\Models\PaymentMode;
use App\Models\PurchaseOrder\PurchaseOrder;
use App\Models\Role;
use App\Models\SalesOrder\SalesOrder;
use App\Models\SalesReturn\SaleReturn;
use App\Models\SalesReturn\SalesReturnDetails;
use App\Models\Tax;
use App\Models\User;
use App\Models\Warehouse;
use App\Observers\Account\AccountGroupObserver;
use App\Observers\Account\AccountObserver;
use App\Observers\Bill\BillItemDetailObserver;
use App\Observers\Bill\BillPaymentRecordObserver;
use App\Observers\Bill\BillObserver;
use App\Observers\Contact\ContactObserver;
use App\Observers\Currency\CurrencyObserver;
use App\Observers\Invoice\AdvancePaymentObserver;
use App\Observers\Invoice\InvoiceItemDetailObserver;
use App\Observers\Invoice\InvoiceObserver;
use App\Observers\Invoice\InvoicePaymentRecordObserver;
use App\Observers\Item\ItemObserver;
use App\Observers\Organization\OrganizationObserver;
use App\Observers\Organization\OrganizationUserObserver;
use App\Observers\Package\PackageItemDetailObserver;
use App\Observers\Package\PackageObserver;
use App\Observers\Receive\ReceiveItemDetailObserver;
use App\Observers\Receive\ReceiveObserver;
use App\Observers\Estimates\EstimatesObserver;
use App\Observers\PaymentMode\PaymentModeObserver;
use App\Observers\PurchaseOrder\PurchaseOrderObserver;
use App\Observers\Role\RoleObserver;
use App\Observers\SalesOrder\SalesOrderObserver;
use App\Observers\SalesReturn\SaleReturnObserver;
use App\Observers\SalesReturn\SalesReturnDetailsObserver;
use App\Observers\Tax\TaxObserver;
use App\Observers\User\UserObserver;
use App\Observers\WareHouse\WareHouseObserver;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;

use Illuminate\Pagination\Paginator;
use App\Models\Package\Shipment;
use App\Observers\Package\ShipmentObserver;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        /*DB::listen(function($query) {
            logger()->info($query->sql . print_r($query->bindings, true));
        });*/
        Account::observe(AccountObserver::class);
        AccountGroup::observe(AccountGroupObserver::class);
        AdvancePayment::observe(AdvancePaymentObserver::Class);
        Bill::observe(BillObserver::class);
        BillItemDetail::observe(BillItemDetailObserver::class);
        BillPaymentRecord::observe(BillPaymentRecordObserver::class);
        Contact::observe(ContactObserver::class);
        Currency::observe(CurrencyObserver::class);
        Invoice::observe(InvoiceObserver::class);
        InvoiceItemDetail::observe(InvoiceItemDetailObserver::class);
        InvoicePaymentRecord::observe(InvoicePaymentRecordObserver::class);
        Item::observe(ItemObserver::class);
        Organization::observe(OrganizationObserver::class);
        OrganizationUser::observe(OrganizationUserObserver::class);
        Package::observe(PackageObserver::class);
        PackageItemDetail::observe(PackageItemDetailObserver::class);
        Receive::observe(ReceiveObserver::class);
        ReceiveItemDetail::observe(ReceiveItemDetailObserver::class);
        PaymentMode::observe(PaymentModeObserver::class);
        PurchaseOrder::observe(PurchaseOrderObserver::class);
        Role::observe(RoleObserver::class);
        SalesOrder::observe(SalesOrderObserver::class);
        SaleReturn::observe(SaleReturnObserver::class);
        SalesReturnDetails::observe(SalesReturnDetailsObserver::class);
        Shipment::observe( ShipmentObserver::class);
        Tax::observe(TaxObserver::class);
        User::observe(UserObserver::class);
        Warehouse::observe(WareHouseObserver::class);
        Estimates::observe(EstimatesObserver::class);
//        Paginator::useBootstrap();
    }
}
