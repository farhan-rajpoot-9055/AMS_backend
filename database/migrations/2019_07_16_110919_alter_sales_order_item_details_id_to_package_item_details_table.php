<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AlterSalesOrderItemDetailsIdToPackageItemDetailsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::disableForeignKeyConstraints();
        Schema::table('package_item_details', function (Blueprint $table) {
            $table->integer('sales_order_item_detail_id')->unsigned()->nullable(false)->change();
            $table->integer('sales_order_id')->unsigned()->nullable(false)->change();
        });
        Schema::enableForeignKeyConstraints();
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::disableForeignKeyConstraints();
        Schema::table('package_item_details', function (Blueprint $table) {
            $table->integer('sales_order_item_detail_id')->unsigned()->nullable()->change();
            $table->integer('sales_order_id')->unsigned()->nullable()->change();
        });
        Schema::enableForeignKeyConstraints();
    }
}
