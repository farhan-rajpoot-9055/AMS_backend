<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddPurchaseOrderItemDetailIdToReceiveItemDetailsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('receive_item_details', function (Blueprint $table) {
            // $table->integer('purchase_order_item_detail_id')->unsigned()->nullable()->after('purchase_order_id');
            // $table->foreign('purchase_order_item_detail_id')->references('id')->on('purchase_order_item_details');
            $table->integer('purchase_order_item_detail_id')->unsigned()->nullable(false)->after('purchase_order_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('receive_item_details', function (Blueprint $table) {
//            $table->dropForeign(['purchase_order_item_detail_id']);
            $table->dropColumn('purchase_order_item_detail_id');
        });
    }
}
