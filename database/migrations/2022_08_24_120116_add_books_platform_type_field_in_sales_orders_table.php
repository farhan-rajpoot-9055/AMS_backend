<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddBooksPlatformTypeFieldInSalesOrdersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('sales_orders', function (Blueprint $table) {
            $table->string('platform_type')->nullable()->after('sales_person_id');
        });

        Schema::table('sales_order_item_details', function (Blueprint $table) {
            $table->string('platform_type')->nullable()->after('sort_order');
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
            $table->dropColumn('platform_type');
        });

        Schema::table('sales_order_item_details', function (Blueprint $table) {
            $table->dropColumn('platform_type');
        });
    }
}
