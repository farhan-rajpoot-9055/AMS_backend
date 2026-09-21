<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AlterAllItemDetailsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('purchase_order_item_details', function (Blueprint $table) {
            $table->string('extra_description')->nullable()->after('tax_amount');
        });

//        Schema::table('invoice_item_details', function (Blueprint $table) {
//            $table->string('extra_description')->nullable()->after('amount');
//        });
//
//        Schema::table('bill_item_details', function (Blueprint $table) {
//            $table->string('extra_description')->nullable()->after('tax_rate');
//        });

        Schema::table('sales_order_item_details', function (Blueprint $table) {
            $table->string('extra_description')->nullable()->after('direct_sale');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('purchase_order_item_details', function (Blueprint $table) {
            $table->dropColumn('extra_description');
        });

//        Schema::table('invoice_item_details', function (Blueprint $table) {
//            $table->dropColumn('extra_description');
//        });
//
//        Schema::table('bill_item_details', function (Blueprint $table) {
//            $table->dropColumn('extra_description');
//        });

        Schema::table('sales_order_item_details', function (Blueprint $table) {
            $table->dropColumn('extra_description');
        });
    }
}
