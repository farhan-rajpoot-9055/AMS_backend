<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class PopulateSalesOrderItemDetailIdInBackorderDropshipTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('backorder_dropship', function (Blueprint $table) {
            DB::statement("UPDATE backorder_dropship
            SET sales_order_item_detail_id = (SELECT sales_order_item_details.id FROM sales_order_item_details
            WHERE sales_order_item_details.item_id = backorder_dropship.item_id
            AND sales_order_item_details.sales_order_id = backorder_dropship.sales_order_id)
            WHERE 1 = 1");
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
            //
        });
    }
}
