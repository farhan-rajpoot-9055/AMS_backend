<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class PopulatePurchaseOrderItemDetailIdInReceiveItemDetailsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        DB::statement("UPDATE receive_item_details
        SET purchase_order_item_detail_id = (SELECT purchase_order_item_details.id FROM purchase_order_item_details
        WHERE purchase_order_item_details.item_id = receive_item_details.item_id
        AND purchase_order_item_details.purchase_order_id = receive_item_details.purchase_order_id)
        WHERE 1 = 1");
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('receive_item_details', function (Blueprint $table) {
            //
        });
    }
}
