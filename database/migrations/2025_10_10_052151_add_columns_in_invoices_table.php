<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddColumnsInInvoicesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('invoices', function (Blueprint $table) {
            if(!Schema::hasColumn('invoices', 'base_currency_id')) {
                $table->unsignedInteger('base_currency_id')->nullable()->after('currency_id');
            }
            if(!Schema::hasColumn('invoices', 'exchange_rate')) {
                $table->double('exchange_rate')->nullable()->after('base_currency_id');
            }
            if(!Schema::hasColumn('invoices', 'exchanged_total')) {
                $table->double('exchanged_total')->nullable()->after('total');
            }
            if(!Schema::hasColumn('invoices', 'exchanged_payment_due')) {
                $table->double('exchanged_payment_due')->nullable()->after('payment_due');
            }
            if(!Schema::hasColumn('invoices', 'exchanged_discount_transaction_level')) {
                $table->double('exchanged_discount_transaction_level')->nullable()->after('discount_transaction_level');
            }
            if(!Schema::hasColumn('invoices', 'exchanged_shipping_charge')) {
                $table->double('exchanged_shipping_charge')->nullable()->after('shipping_charge');
            }
            if(!Schema::hasColumn('invoices', 'exchanged_adjustment')) {
                $table->double('exchanged_adjustment')->nullable()->after('adjustment');
            }
        });
        Schema::table('invoice_item_details', function (Blueprint $table) {
            if(!Schema::hasColumn('invoice_item_details', 'exchanged_rate')) {
                $table->double('exchanged_rate')->nullable()->after('rate');
            }
            if(!Schema::hasColumn('invoice_item_details', 'exchanged_amount')) {
                $table->double('exchanged_amount')->nullable()->after('amount');
            }
            if(!Schema::hasColumn('invoice_item_details', 'exchanged_discount_item_level')) {
                $table->double('exchanged_discount_item_level')->nullable()->after('discount_item_level');
            }
            if(!Schema::hasColumn('invoice_item_details', 'exchanged_tax_amount')) {
                $table->double('exchanged_tax_amount')->nullable()->after('tax_amount');
            }
        });


    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('invoices', function (Blueprint $table) {
            if(Schema::hasColumn('invoices', 'base_currency_id')) {
                $table->dropColumn('base_currency_id');
            }
            if(Schema::hasColumn('invoices', 'exchange_rate')) {
                $table->dropColumn('exchange_rate');
            }
            if(Schema::hasColumn('invoices', 'exchanged_total')) {
                $table->dropColumn('exchanged_total');
            }
            if(Schema::hasColumn('invoices', 'exchanged_payment_due')) {
                $table->dropColumn('exchanged_payment_due');
            }
            if(Schema::hasColumn('invoices', 'exchanged_discount_transaction_level')) {
                $table->dropColumn('exchanged_discount_transaction_level');
            }
            if(Schema::hasColumn('invoices', 'exchanged_shipping_charge')) {
                $table->dropColumn('exchanged_shipping_charge');
            }
            if(Schema::hasColumn('invoices', 'exchanged_adjustment')) {
                $table->dropColumn('exchanged_adjustment');
            }
        });
        Schema::table('invoice_item_details', function (Blueprint $table) {
            if(Schema::hasColumn('invoice_item_details', 'exchanged_rate')) {
                $table->dropColumn('exchanged_rate');
            }
            if(Schema::hasColumn('invoice_item_details', 'exchanged_amount')) {
                $table->dropColumn('exchanged_amount');
            }
            if(Schema::hasColumn('invoice_item_details', 'exchanged_discount_item_level')) {
                $table->dropColumn('exchanged_discount_item_level');
            }
            if(Schema::hasColumn('invoice_item_details', 'exchanged_tax_amount')) {
                $table->dropColumn('exchanged_tax_amount');
            }
        });
    }

}
