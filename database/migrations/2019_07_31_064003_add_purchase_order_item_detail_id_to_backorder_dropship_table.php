<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddPurchaseOrderItemDetailIdToBackorderDropshipTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('backorder_dropship', function (Blueprint $table) {
            $table->integer('purchase_order_item_detail_id')->unsigned()->nullable()->after('purchase_order_id');
            $table->foreign('purchase_order_item_detail_id')->references('id')->on('purchase_order_item_details');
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
            $table->dropForeign(['purchase_order_item_detail_id']);
            $table->dropColumn('purchase_order_item_detail_id');
        });
    }
}
