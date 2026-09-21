<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddSortOrderColumn extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('sales_order_item_details', function (Blueprint $table) {
            $table->integer('sort_order')->default(0)->after('extra_description');
        });
//        Schema::table('invoice_item_details', function (Blueprint $table) {
//            $table->integer('sort_order')->default(0)->after('extra_description');
//        });
        Schema::table('purchase_order_item_details', function (Blueprint $table) {
            $table->integer('sort_order')->default(0)->after('extra_description');
        });
//        Schema::table('bill_item_details', function (Blueprint $table) {
//            $table->integer('sort_order')->default(0)->after('extra_description');
//        });

    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('sales_order_item_details', function (Blueprint $table) {
            $table->dropColumn('sort_order');
        });
//        Schema::table('invoice_item_details', function (Blueprint $table) {
//            $table->dropColumn('sort_order');
//        });
        Schema::table('purchase_order_item_details', function (Blueprint $table) {
            $table->dropColumn('sort_order');
        });
//        Schema::table('bill_item_details', function (Blueprint $table) {
//            $table->dropColumn('sort_order');
//        });
    }
}
