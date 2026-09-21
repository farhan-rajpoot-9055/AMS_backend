<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddEstimateIdToSalesOrdersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('sales_orders', function (Blueprint $table) {
            $table->integer('estimate_id')->unsigned()->nullable()->after('platform_type');
        });
        Schema::table('sales_order_item_details', function (Blueprint $table) {
            $table->integer('estimate_item_detail_id')->unsigned()->nullable()->after('platform_type');
        });
        Schema::table('invoices', function (Blueprint $table) {
            $table->integer('estimate_id')->unsigned()->nullable()->after('platform_type');
        });
        Schema::table('invoice_item_details', function (Blueprint $table) {
            $table->integer('estimate_item_detail_id')->unsigned()->nullable()->after('platform_type');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('sales_orders', function (Blueprint $table) {
            $table->dropColumn('estimate_id');
        });
        Schema::table('sales_order_item_details', function (Blueprint $table) {
            $table->dropColumn('estimate_item_detail_id');
        });
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn('estimate_id');
        });
        Schema::table('invoice_item_details', function (Blueprint $table) {
            $table->dropColumn('estimate_item_detail_id');
        });
    }
}
