<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AlterPurchaseOrderItemDetailIdInReceiveItemDetailsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('receive_item_details', function (Blueprint $table) {
            // $table->integer('purchase_order_item_detail_id')->unsigned()->nullable(false)->change();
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
            $table->integer('purchase_order_item_detail_id')->unsigned()->nullable()->change();
        });
    }
}
