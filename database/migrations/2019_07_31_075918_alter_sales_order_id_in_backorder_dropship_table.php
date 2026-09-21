<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AlterSalesOrderIdInBackorderDropshipTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('backorder_dropship', function (Blueprint $table) {
            $table->foreign('sales_order_id')->references('id')->on('sales_orders');
            DB::statement('ALTER TABLE backorder_dropship Modify sales_order_id INT UNSIGNED NOT NULL');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('backorder_dropship', function (Blueprint $table) {
            $table->dropForeign(['sales_order_id']);
            DB::statement('ALTER TABLE backorder_dropship Modify sales_order_id INT UNSIGNED DEFAULT NULL');
        });
    }
}
