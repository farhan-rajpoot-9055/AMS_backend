<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class PopulatePurchaseOrderItemDetailIdInBackorderDropshipTable extends Migration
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
            SET purchase_order_item_detail_id = (SELECT purchase_order_item_details.id FROM purchase_order_item_details
            WHERE purchase_order_item_details.item_id = backorder_dropship.item_id
            AND purchase_order_item_details.purchase_order_id = backorder_dropship.purchase_order_id Limit 1)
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
